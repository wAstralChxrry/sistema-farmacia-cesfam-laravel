<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AutorizacionControladosService
{
    public function autenticar(User $qf, #[\SensitiveParameter] string $password): void
    {
        if (! $qf->is_active || $qf->role !== UserRole::QuimicoFarmaceutico || ! $qf->hasPermission('controlados.autorizar')) {
            abort(403);
        }
        $key = 'hu08:qf:'.$qf->id;
        if (RateLimiter::tooManyAttempts($key, 5) || ! Hash::check($password, $qf->password)) {
            if (! RateLimiter::tooManyAttempts($key, 5)) {
                RateLimiter::hit($key, 900);
            }
            app(AuditLogger::class)->record('controlados.autenticacion_rechazada', actor: $qf);
            throw ValidationException::withMessages(['password' => 'No fue posible validar la autorización. Revisa la contraseña o espera si la cuenta está temporalmente bloqueada.']);
        }
        RateLimiter::clear($key);
    }

    public function autorizar(int $dispensacionId, User $qf, #[\SensitiveParameter] string $password): void
    {
        $this->autenticar($qf, $password);
        try {
            DB::transaction(function () use ($dispensacionId, $qf): void {
                $actor = User::query()->whereKey($qf->id)->lockForUpdate()->first();
                if (! $actor || ! $actor->is_active || $actor->role !== UserRole::QuimicoFarmaceutico || ! $actor->hasPermission('controlados.autorizar') || ! hash_equals($qf->password, $actor->password)) {
                    abort(403);
                }
                $delivery = DB::table('dispensaciones')->where('id', $dispensacionId)->lockForUpdate()->first();
                if (! $delivery || $delivery->estado !== 'PENDIENTE_AUTORIZACION') {
                    throw ValidationException::withMessages(['dispensacion' => 'La dispensación ya no está pendiente de autorización.']);
                }
                if ((int) $delivery->usuario_id === (int) $actor->id) {
                    throw ValidationException::withMessages(['dispensacion' => 'No puedes autorizar una dispensación registrada por ti.']);
                }
                if (! $delivery->establecimiento_id || substr((string) $delivery->fecha_hora, 0, 7) !== now()->format('Y-m')) {
                    throw ValidationException::withMessages(['dispensacion' => 'La solicitud pertenece a otro período o no tiene establecimiento. Debe registrarse nuevamente.']);
                }
                $recipe = DB::table('recetas')->where('id', $delivery->receta_id)->where('paciente_id', $delivery->paciente_id)->lockForUpdate()->first();
                if (! $recipe || $recipe->fecha_emision > today()->toDateString() || $recipe->vigente_hasta < today()->toDateString()) {
                    throw ValidationException::withMessages(['receta' => 'La receta ya no está vigente o no corresponde al paciente.']);
                }
                $thirdParty = DB::table('terceros_retiro')->where('dispensacion_id', $delivery->id)->lockForUpdate()->first();
                if ($thirdParty && $recipe->tipo === 'RETENCION' && (! $thirdParty->documento_ruta || ! Storage::disk(RespaldoTerceroService::disco($thirdParty->documento_disco))->exists($thirdParty->documento_ruta))) {
                    throw ValidationException::withMessages(['tercero' => 'El retiro por tercero necesita el documento de respaldo para la receta de retención.']);
                }
                $oldDetails = DB::table('dispensacion_detalle')->join('lotes', 'lotes.id', '=', 'dispensacion_detalle.lote_id')
                    ->where('dispensacion_id', $delivery->id)->select('dispensacion_detalle.*', 'lotes.producto_id')->get();
                if ($oldDetails->isEmpty() || $oldDetails->contains(fn ($d) => ! $d->programa_id || $d->cantidad <= 0)) {
                    throw ValidationException::withMessages(['dispensacion' => 'La dispensación no tiene detalles válidos.']);
                }
                $lines = $oldDetails->groupBy(fn ($d) => $d->producto_id.':'.$d->programa_id)->map(fn ($g) => ['producto_id' => (int) $g->first()->producto_id, 'programa_id' => (int) $g->first()->programa_id, 'cantidad' => (int) $g->sum('cantidad')])->sortBy('producto_id')->values();
                $prescritos = DB::table('receta_productos')->where('receta_id', $recipe->id)->pluck('producto_id')->map(fn ($id) => (int) $id)->all();
                if (! $prescritos || array_diff($lines->pluck('producto_id')->all(), $prescritos)) {
                    throw ValidationException::withMessages(['receta' => 'La receta no incluye todos los medicamentos de la solicitud. Revisa su detalle antes de autorizar.']);
                }
                if ($lines->pluck('producto_id')->unique()->count() !== $lines->count()) {
                    throw ValidationException::withMessages(['dispensacion' => 'El mismo producto aparece en varios programas; registra de nuevo la solicitud.']);
                }
                $products = DB::table('productos')->whereIn('id', $lines->pluck('producto_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $allocations = [];
                $quotas = [];
                $globalBefore = [];
                foreach ($lines as $line) {
                    $product = $products->get($line['producto_id']);
                    if (! $product) {
                        throw ValidationException::withMessages(['dispensacion' => 'Un producto ya no existe.']);
                    }
                    if (! $product->activo) {
                        throw ValidationException::withMessages(['dispensacion' => 'Un producto de la solicitud está desactivado.']);
                    }
                    $programCode = DB::table('programas_salud')->where('id', $line['programa_id'])->value('codigo');
                    if (! in_array($programCode, config('dispensacion.programas_gratuidad', []), true)) {
                        throw ValidationException::withMessages(['cuota' => 'El programa no está habilitado para gratuidad.']);
                    }
                    $quota = DB::table('cuotas_paciente')->where('paciente_id', $delivery->paciente_id)->where('programa_id', $line['programa_id'])->where('producto_id', $line['producto_id'])->where('periodo', now()->format('Y-m'))->lockForUpdate()->first();
                    if (! $quota || $quota->cantidad_mensual < 0 || $quota->cantidad_usada < 0) {
                        throw ValidationException::withMessages(['cuota' => 'La cuota ya no está disponible.']);
                    }
                    if ($line['cantidad'] > $quota->cantidad_mensual - $quota->cantidad_usada && blank($delivery->justificacion_cuota)) {
                        throw ValidationException::withMessages(['cuota' => 'El exceso de cuota necesita justificación.']);
                    }
                    $quotas[] = ['id' => $quota->id, 'cantidad' => $line['cantidad']];
                    if ($product->controlado) {
                        $globalBefore[$product->id] = (int) DB::table('existencias')->join('lotes', 'lotes.id', '=', 'existencias.lote_id')->where('lotes.producto_id', $product->id)->orderBy('existencias.lote_id')->orderBy('existencias.establecimiento_id')->orderBy('existencias.ubicacion')->lockForUpdate()->get(['existencias.cantidad'])->sum('cantidad');
                    }
                    $stock = DB::table('existencias')->join('lotes', 'lotes.id', '=', 'existencias.lote_id')->where('lotes.producto_id', $product->id)->where('existencias.establecimiento_id', $delivery->establecimiento_id)->where('lotes.fecha_vencimiento', '>=', today()->toDateString())->where('existencias.cantidad', '>', 0)->orderBy('lotes.id')->orderBy('existencias.ubicacion')->lockForUpdate()->select('existencias.lote_id', 'existencias.ubicacion', 'existencias.cantidad', 'lotes.fecha_vencimiento')->get()->all();
                    usort($stock, fn ($a, $b) => [$a->fecha_vencimiento, $a->lote_id, $a->ubicacion === 'VITRINA' ? 0 : 1] <=> [$b->fecha_vencimiento, $b->lote_id, $b->ubicacion === 'VITRINA' ? 0 : 1]);
                    $remaining = $line['cantidad'];
                    foreach ($stock as $entry) {
                        $amount = min($remaining, (int) $entry->cantidad);
                        if ($amount > 0) {
                            $allocations[] = ['producto_id' => $product->id, 'controlado' => (bool) $product->controlado, 'lote_id' => $entry->lote_id, 'ubicacion' => $entry->ubicacion, 'cantidad' => $amount, 'programa_id' => $line['programa_id']];
                            $remaining -= $amount;
                        }
                        if ($remaining === 0) {
                            break;
                        }
                    }
                    if ($remaining !== 0) {
                        throw ValidationException::withMessages(['stock' => 'El stock vigente ya no alcanza para autorizar esta entrega.']);
                    }
                }
                if (DB::table('libro_controlados')->whereIn('dispensacion_detalle_id', $oldDetails->pluck('id'))->exists()) {
                    throw ValidationException::withMessages(['dispensacion' => 'La solicitud ya tiene registros en el libro.']);
                }
                foreach ($globalBefore as $productId => $physical) {
                    $previous = DB::table('libro_controlados')->where('producto_id', $productId)->orderByDesc('id')->lockForUpdate()->first();
                    $apertura = DB::table('controlados_aperturas')->where('producto_id', $productId)->value('saldo_inicial');
                    $saldoPrevio = $previous ? (int) $previous->saldo_resultante : ($apertura !== null ? (int) $apertura : $physical);
                    if ($saldoPrevio !== $physical) {
                        DB::table('alertas')->insert(['tipo' => 'DESCUADRE_LIBRO', 'producto_id' => $productId, 'mensaje' => 'El último saldo del libro difiere del stock global. Revisa las entradas y movimientos posteriores; la comparación no determina la causa.', 'estado' => 'ACTIVA', 'fecha_generacion' => now()]);
                    }
                    $globalBefore[$productId] = $saldoPrevio;
                    $salida = collect($allocations)->where('producto_id', $productId)->sum('cantidad');
                    if ($globalBefore[$productId] < $salida) {
                        throw ValidationException::withMessages(['stock' => 'El saldo del libro es insuficiente. Revisa y concilia el descuadre antes de autorizar.']);
                    }
                }
                DB::table('dispensacion_detalle')->where('dispensacion_id', $delivery->id)->delete();
                foreach ($allocations as $item) {
                    $detailId = DB::table('dispensacion_detalle')->insertGetId(['dispensacion_id' => $delivery->id, 'lote_id' => $item['lote_id'], 'programa_id' => $item['programa_id'], 'cantidad' => $item['cantidad'], 'valor_unitario' => 0]);
                    $key = ['lote_id' => $item['lote_id'], 'establecimiento_id' => $delivery->establecimiento_id];
                    if ($item['ubicacion'] === 'BODEGA') {
                        DB::table('existencias')->where($key)->where('ubicacion', 'BODEGA')->decrement('cantidad', $item['cantidad'], ['updated_at' => now()]);
                        if (! DB::table('existencias')->where($key)->where('ubicacion', 'VITRINA')->exists()) {
                            DB::table('existencias')->insert([...$key, 'ubicacion' => 'VITRINA', 'cantidad' => 0, 'created_at' => now(), 'updated_at' => now()]);
                        }
                        $this->movimiento($key, $actor, $delivery->id, 'BODEGA', 'traspaso_salida', $item['cantidad']);
                        $this->movimiento($key, $actor, $delivery->id, 'VITRINA', 'traspaso_entrada', $item['cantidad']);
                    } else {
                        DB::table('existencias')->where($key)->where('ubicacion', 'VITRINA')->decrement('cantidad', $item['cantidad'], ['updated_at' => now()]);
                    }
                    $this->movimiento($key, $actor, $delivery->id, 'VITRINA', 'dispensacion_salida', $item['cantidad']);
                    if ($item['controlado']) {
                        $globalBefore[$item['producto_id']] -= $item['cantidad'];
                        DB::table('libro_controlados')->insert(['tipo' => 'SALIDA', 'producto_id' => $item['producto_id'], 'lote_id' => $item['lote_id'], 'dispensacion_detalle_id' => $detailId, 'qf_usuario_id' => $actor->id, 'cantidad' => $item['cantidad'], 'saldo_resultante' => $globalBefore[$item['producto_id']], 'fecha_hora' => now()]);
                    }
                }
                foreach ($quotas as $quota) {
                    DB::table('cuotas_paciente')->where('id', $quota['id'])->increment('cantidad_usada', $quota['cantidad']);
                }
                DB::table('dispensaciones')->where('id', $delivery->id)->update(['estado' => 'CONFIRMADA', 'qf_autoriza_id' => $actor->id, 'fecha_autorizacion' => now()]);
                app(AuditLogger::class)->record('controlados.autorizado', details: ['registrador_id' => $delivery->usuario_id], actor: $actor, entity: 'dispensaciones', entityId: $delivery->id);
            }, 3);
        } catch (ValidationException $exception) {
            if (in_array('El saldo del libro es insuficiente. Revisa y concilia el descuadre antes de autorizar.', $exception->errors()['stock'] ?? [], true)) {
                $productos = DB::table('dispensacion_detalle')->join('lotes', 'lotes.id', '=', 'dispensacion_detalle.lote_id')->where('dispensacion_id', $dispensacionId)->pluck('lotes.producto_id')->unique();
                foreach ($productos as $producto) {
                    app(DescuadreControladosService::class)->revisar((int) $producto);
                }
            }
            throw $exception;
        }
    }

    private function movimiento(array $key, User $qf, int $id, string $ubicacion, string $tipo, int $cantidad): void
    {
        DB::table('movimientos_stock')->insert([...$key, 'user_id' => $qf->id, 'ubicacion' => $ubicacion, 'tipo' => $tipo, 'cantidad' => $cantidad, 'referencia_tipo' => 'dispensaciones', 'referencia_id' => $id, 'created_at' => now(), 'updated_at' => now()]);
    }
}
