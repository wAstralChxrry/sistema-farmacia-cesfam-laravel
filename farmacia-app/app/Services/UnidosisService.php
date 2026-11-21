<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UnidosisService
{
    /** @return list<int> Identificadores de los rótulos preparados, uno por lote. */
    public function preparar(array $data, User $usuario): array
    {
        if (! $usuario->is_active || $usuario->role !== UserRole::TecnicoFarmacia || ! $usuario->hasPermission('carro.gestionar')) {
            abort(403);
        }
        $data = Validator::make($data, [
            'solicitud_id' => ['required', 'uuid'],
            'producto_id' => ['required', 'integer', 'min:1'],
            'establecimiento_id' => ['required', 'integer', 'min:1'],
            'ubicacion' => ['required', 'in:BODEGA,VITRINA'],
            'cantidad' => ['required', 'integer', 'between:1,2147483647'],
            'fecha_vencimiento' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
        ])->validate();

        return $this->procesar($data, $usuario);
    }

    /** @return list<int> */
    public function autorizarControlada(int $id, User $qf, #[\SensitiveParameter] string $password): array
    {
        app(AutorizacionControladosService::class)->autenticar($qf, $password);

        try {
            return DB::transaction(function () use ($id, $qf): array {
                $actor = User::query()->whereKey($qf->id)->lockForUpdate()->first();
                if (! $actor || ! $actor->is_active || $actor->role !== UserRole::QuimicoFarmaceutico || ! $actor->hasPermission('controlados.autorizar') || ! hash_equals($qf->password, $actor->password)) {
                    abort(403);
                }
                $solicitud = DB::table('unidosis_controladas_solicitudes')->where('id', $id)->lockForUpdate()->first();
                if (! $solicitud || $solicitud->estado !== 'PENDIENTE') {
                    throw ValidationException::withMessages(['solicitud' => 'La solicitud ya no está pendiente.']);
                }
                if ((int) $solicitud->usuario_id === (int) $actor->id || $solicitud->fecha_vencimiento < today()->toDateString()) {
                    throw ValidationException::withMessages(['solicitud' => 'La solicitud venció o fue registrada por quien intenta autorizarla.']);
                }
                $tecnico = User::query()->findOrFail($solicitud->usuario_id);
                $data = (array) $solicitud;
                $ids = $this->procesar($data, $tecnico, $actor);
                DB::table('unidosis_controladas_solicitudes')->where('id', $id)->update(['estado' => 'AUTORIZADA', 'qf_usuario_id' => $actor->id, 'fecha_autorizacion' => now()]);
                app(AuditLogger::class)->record('unidosis.autorizada', details: ['solicitud_id' => $id], actor: $actor, entity: 'unidosis_controladas_solicitudes', entityId: $id);

                return $ids;
            }, 3);
        } catch (ValidationException $exception) {
            if (in_array('El saldo del libro es insuficiente. Revisa y concilia el descuadre antes de autorizar.', $exception->errors()['stock'] ?? [], true)) {
                $producto = DB::table('unidosis_controladas_solicitudes')->where('id', $id)->value('producto_id');
                if ($producto !== null) {
                    app(DescuadreControladosService::class)->revisar((int) $producto);
                }
            }
            throw $exception;
        }
    }

    private function procesar(array $data, User $usuario, ?User $qf = null): array
    {
        return DB::transaction(function () use ($data, $usuario, $qf): array {
            $actor = User::query()->whereKey($usuario->id)->lockForUpdate()->first();
            if (! $actor || ! $actor->is_active || $actor->role !== UserRole::TecnicoFarmacia || ! $actor->hasPermission('carro.gestionar')) {
                abort(403);
            }
            $huella = hash('sha256', json_encode([(int) $data['producto_id'], (int) $data['establecimiento_id'], $data['ubicacion'], (int) $data['cantidad'], $data['fecha_vencimiento']], JSON_THROW_ON_ERROR));
            $anterior = DB::table('unidosis_preparaciones')->where('solicitud_id', $data['solicitud_id'])->lockForUpdate()->first();
            if ($anterior) {
                if ((int) $anterior->usuario_id !== (int) $actor->id || ! hash_equals($anterior->huella, $huella)) {
                    throw ValidationException::withMessages(['solicitud_id' => 'La solicitud ya se utilizó con otros datos. Actualiza la página.']);
                }

                return DB::table('unidosis')->where('preparacion_id', $anterior->id)->orderBy('id')->pluck('id')->map(fn ($id) => (int) $id)->all();
            }
            $producto = DB::table('productos')->where('id', $data['producto_id'])->lockForUpdate()->first();
            if (! $producto || ! DB::table('establecimientos')->where('id', $data['establecimiento_id'])->exists()) {
                throw ValidationException::withMessages(['producto_id' => 'Selecciona un producto y un establecimiento válidos.']);
            }
            if (! $producto->activo) {
                throw ValidationException::withMessages(['producto_id' => 'El producto está inactivo y no se puede preparar.']);
            }
            if (blank($producto->concentracion)) {
                throw ValidationException::withMessages(['producto_id' => 'El producto necesita una concentración para generar el rótulo.']);
            }
            $stock = DB::table('existencias')->join('lotes', 'lotes.id', '=', 'existencias.lote_id')
                ->where('lotes.producto_id', $producto->id)->where('existencias.establecimiento_id', $data['establecimiento_id'])
                ->where('existencias.ubicacion', $data['ubicacion'])->where('existencias.cantidad', '>', 0)
                ->where('lotes.fecha_vencimiento', '>=', today()->toDateString())
                ->orderBy('lotes.id')->lockForUpdate()
                ->get(['lotes.id', 'lotes.numero_lote', 'lotes.fecha_vencimiento', 'existencias.cantidad'])->all();
            usort($stock, fn ($a, $b) => [$a->fecha_vencimiento, $a->id] <=> [$b->fecha_vencimiento, $b->id]);
            $remaining = (int) $data['cantidad'];
            $allocations = [];
            foreach ($stock as $lot) {
                $amount = min($remaining, (int) $lot->cantidad);
                if ($amount > 0) {
                    if ($data['fecha_vencimiento'] > $lot->fecha_vencimiento) {
                        throw ValidationException::withMessages(['fecha_vencimiento' => 'El vencimiento de la unidosis no puede superar el vencimiento del lote FEFO.']);
                    }
                    $allocations[] = [$lot, $amount];
                    $remaining -= $amount;
                }
                if ($remaining === 0) {
                    break;
                }
            }
            if ($remaining > 0) {
                throw ValidationException::withMessages(['cantidad' => 'No hay stock vigente suficiente en la ubicación seleccionada.']);
            }
            if ($producto->controlado && $qf === null) {
                $pending = DB::table('unidosis_controladas_solicitudes')->where('solicitud_id', $data['solicitud_id'])->lockForUpdate()->first();
                if ($pending) {
                    if ((int) $pending->usuario_id !== (int) $actor->id || ! hash_equals($pending->huella, $huella)) {
                        throw ValidationException::withMessages(['solicitud_id' => 'La solicitud ya se utilizó con otros datos. Actualiza la página.']);
                    }
                    if ($pending->estado !== 'PENDIENTE') {
                        throw ValidationException::withMessages(['solicitud_id' => 'La solicitud ya no está pendiente. Actualiza la página.']);
                    }

                    return [];
                }
                $pendingId = DB::table('unidosis_controladas_solicitudes')->insertGetId(['solicitud_id' => $data['solicitud_id'], 'huella' => $huella, 'usuario_id' => $actor->id, 'producto_id' => $producto->id, 'establecimiento_id' => $data['establecimiento_id'], 'ubicacion' => $data['ubicacion'], 'cantidad' => $data['cantidad'], 'fecha_vencimiento' => $data['fecha_vencimiento'], 'estado' => 'PENDIENTE', 'created_at' => now()]);
                app(AuditLogger::class)->record('unidosis.solicitada', actor: $actor, entity: 'unidosis_controladas_solicitudes', entityId: $pendingId);

                return [];
            }
            if (! $producto->controlado && $qf !== null) {
                throw ValidationException::withMessages(['producto_id' => 'La clasificación del producto cambió; registra una nueva preparación.']);
            }
            $saldo = null;
            if ($producto->controlado) {
                $saldo = (int) DB::table('existencias')->join('lotes', 'lotes.id', '=', 'existencias.lote_id')->where('lotes.producto_id', $producto->id)->orderBy('existencias.lote_id')->orderBy('existencias.establecimiento_id')->orderBy('existencias.ubicacion')->lockForUpdate()->get(['existencias.cantidad'])->sum('cantidad');
                $anteriorLibro = DB::table('libro_controlados')->where('producto_id', $producto->id)->orderByDesc('id')->lockForUpdate()->first();
                $apertura = DB::table('controlados_aperturas')->where('producto_id', $producto->id)->value('saldo_inicial');
                $saldoLibro = $anteriorLibro ? (int) $anteriorLibro->saldo_resultante : ($apertura !== null ? (int) $apertura : $saldo);
                if ($saldoLibro !== $saldo) {
                    DB::table('alertas')->insert(['tipo' => 'DESCUADRE_LIBRO', 'producto_id' => $producto->id, 'mensaje' => 'El saldo del libro difiere del stock global. Revisa las entradas y movimientos posteriores; la comparación no determina la causa.', 'estado' => 'ACTIVA', 'fecha_generacion' => now()]);
                }
                $saldo = $saldoLibro;
                if ($saldo < (int) $data['cantidad']) {
                    throw ValidationException::withMessages(['stock' => 'El saldo del libro es insuficiente. Revisa y concilia el descuadre antes de autorizar.']);
                }
            }
            $preparacionId = DB::table('unidosis_preparaciones')->insertGetId(['solicitud_id' => $data['solicitud_id'], 'usuario_id' => $actor->id, 'huella' => $huella, 'created_at' => now()]);
            $ids = [];
            foreach ($allocations as [$lot, $amount]) {
                $id = DB::table('unidosis')->insertGetId([
                    'preparacion_id' => $preparacionId, 'producto_id' => $producto->id, 'lote_id' => $lot->id, 'usuario_id' => $usuario->id,
                    'establecimiento_id' => $data['establecimiento_id'], 'cantidad' => $amount,
                    'fecha_preparacion' => today()->toDateString(), 'fecha_vencimiento' => $data['fecha_vencimiento'],
                    'rotulo_codigo' => 'UND-'.Str::upper(Str::random(32)),
                    'producto_nombre' => $producto->nombre, 'producto_concentracion' => $producto->concentracion,
                    'lote_numero' => $lot->numero_lote,
                ]);
                $key = ['lote_id' => $lot->id, 'establecimiento_id' => $data['establecimiento_id'], 'ubicacion' => $data['ubicacion']];
                DB::table('existencias')->where($key)->decrement('cantidad', $amount, ['updated_at' => now()]);
                DB::table('movimientos_stock')->insert([...$key, 'user_id' => $usuario->id, 'tipo' => 'unidosis_salida', 'cantidad' => $amount, 'referencia_tipo' => 'unidosis', 'referencia_id' => $id, 'created_at' => now(), 'updated_at' => now()]);
                if ($qf !== null) {
                    $saldo -= $amount;
                    $libroId = DB::table('libro_controlados')->insertGetId(['tipo' => 'SALIDA', 'producto_id' => $producto->id, 'lote_id' => $lot->id, 'qf_usuario_id' => $qf->id, 'cantidad' => $amount, 'saldo_resultante' => $saldo, 'fecha_hora' => now()]);
                    DB::table('unidosis_libro_controlados')->insert(['unidosis_id' => $id, 'libro_id' => $libroId]);
                }
                app(AuditLogger::class)->record('unidosis.preparada', details: ['cantidad' => $amount, 'lote_id' => $lot->id], actor: $usuario, entity: 'unidosis', entityId: $id);
                $ids[] = $id;
            }

            return $ids;
        }, 3);
    }

    public function cancelarControlada(int $id, User $usuario): void
    {
        if (! $usuario->is_active || $usuario->role !== UserRole::TecnicoFarmacia || ! $usuario->hasPermission('carro.gestionar')) {
            abort(403);
        }
        DB::transaction(function () use ($id, $usuario): void {
            $solicitud = DB::table('unidosis_controladas_solicitudes')->where('id', $id)->lockForUpdate()->first();
            if (! $solicitud || $solicitud->estado !== 'PENDIENTE' || (int) $solicitud->usuario_id !== (int) $usuario->id) {
                throw ValidationException::withMessages(['solicitud' => 'No puedes cancelar esta solicitud o ya no está pendiente.']);
            }
            DB::table('unidosis_controladas_solicitudes')->where('id', $id)->update(['estado' => 'CANCELADA']);
            app(AuditLogger::class)->record('unidosis.solicitud_cancelada', actor: $usuario, entity: 'unidosis_controladas_solicitudes', entityId: $id);
        }, 3);
    }
}
