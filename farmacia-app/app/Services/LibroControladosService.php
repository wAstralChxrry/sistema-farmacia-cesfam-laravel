<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LibroControladosService
{
    /** Registra la conciliación explícita del QF sin modificar el stock ni asientos anteriores. */
    public function conciliar(int $productoId, int $loteId, int $saldoEsperado, int $stockEsperado, string $motivo, ?int $remesaDetalleId, User $qf, #[\SensitiveParameter] string $password): int
    {
        if (! $qf->is_active || $qf->role !== UserRole::QuimicoFarmaceutico || ! $qf->hasPermission('controlados.corregir')) {
            abort(403);
        }
        $motivo = trim($motivo);
        if ($motivo === '' || mb_strlen($motivo) > 255 || $saldoEsperado < 0 || $stockEsperado < 0 || $stockEsperado > 2147483647) {
            throw ValidationException::withMessages(['conciliacion' => 'Revisa el motivo y los saldos indicados.']);
        }
        app(AutorizacionControladosService::class)->autenticar($qf, $password);

        return DB::transaction(function () use ($productoId, $loteId, $saldoEsperado, $stockEsperado, $motivo, $remesaDetalleId, $qf): int {
            $actor = User::query()->whereKey($qf->id)->lockForUpdate()->first();
            if (! $actor || ! $actor->is_active || $actor->role !== UserRole::QuimicoFarmaceutico || ! $actor->hasPermission('controlados.corregir') || ! hash_equals($qf->password, $actor->password)) {
                abort(403);
            }
            $producto = DB::table('productos')->where('id', $productoId)->lockForUpdate()->first();
            if (! $producto || ! $producto->controlado) {
                throw ValidationException::withMessages(['producto' => 'El producto controlado no existe.']);
            }
            $ultimo = DB::table('libro_controlados')->where('producto_id', $productoId)->orderByDesc('id')->lockForUpdate()->first();
            $apertura = DB::table('controlados_aperturas')->where('producto_id', $productoId)->first();
            if (! $ultimo && ! $apertura) {
                throw ValidationException::withMessages(['conciliacion' => 'Registra una apertura antes de conciliar.']);
            }
            $saldo = (int) ($ultimo->saldo_resultante ?? $apertura->saldo_inicial);
            $stock = (int) DB::table('existencias')->join('lotes', 'lotes.id', '=', 'existencias.lote_id')->where('lotes.producto_id', $productoId)->orderBy('existencias.lote_id')->orderBy('existencias.establecimiento_id')->orderBy('existencias.ubicacion')->lockForUpdate()->get(['existencias.cantidad'])->sum('cantidad');
            if ($saldo !== $saldoEsperado || $stock !== $stockEsperado || $saldo === $stock || $stock > 2147483647) {
                throw ValidationException::withMessages(['conciliacion' => 'Los saldos cambiaron o ya coinciden. Actualiza la página antes de conciliar.']);
            }
            if (! DB::table('lotes')->where('id', $loteId)->where('producto_id', $productoId)->exists()) {
                throw ValidationException::withMessages(['lote_id' => 'Selecciona un lote del producto como referencia.']);
            }
            if ($remesaDetalleId !== null) {
                $detalle = DB::table('remesa_detalle')->join('remesas', 'remesas.id', '=', 'remesa_detalle.remesa_id')->join('lotes', 'lotes.id', '=', 'remesa_detalle.lote_id')->where('remesa_detalle.id', $remesaDetalleId)->where('remesas.estado', 'CONFIRMADA')->where('lotes.producto_id', $productoId)->select('remesa_detalle.lote_id')->first();
                if (! $detalle || (int) $detalle->lote_id !== $loteId) {
                    throw ValidationException::withMessages(['remesa_detalle_id' => 'La remesa debe estar confirmada y corresponder al lote seleccionado.']);
                }
            }
            $id = DB::table('libro_controlados')->insertGetId(['tipo' => 'CORRECCION', 'producto_id' => $productoId, 'lote_id' => $loteId, 'corrige_id' => $ultimo?->id, 'qf_usuario_id' => $actor->id, 'cantidad' => $stock - $saldo, 'saldo_resultante' => $stock, 'fecha_hora' => now()]);
            DB::table('controlados_conciliaciones')->insert(['libro_id' => $id, 'remesa_detalle_id' => $remesaDetalleId, 'saldo_anterior' => $saldo, 'stock_observado' => $stock, 'motivo' => $motivo]);
            app(AuditLogger::class)->record('controlados.conciliado', details: ['saldo_anterior' => $saldo, 'stock_observado' => $stock, 'remesa_detalle_id' => $remesaDetalleId, 'motivo' => $motivo], actor: $actor, entity: 'libro_controlados', entityId: $id);

            return $id;
        }, 3);
    }

    public function abrir(int $productoId, int $saldo, string $observacion, User $qf, #[\SensitiveParameter] string $password): void
    {
        if (! $qf->is_active || $qf->role !== UserRole::QuimicoFarmaceutico || ! $qf->hasPermission('controlados.corregir')) {
            abort(403);
        }
        if ($saldo < 0 || $saldo > 2147483647 || trim($observacion) === '' || mb_strlen(trim($observacion)) > 255) {
            throw ValidationException::withMessages(['apertura' => 'Ingresa un saldo válido y una observación.']);
        }
        app(AutorizacionControladosService::class)->autenticar($qf, $password);
        DB::transaction(function () use ($productoId, $saldo, $observacion, $qf): void {
            $actor = User::query()->whereKey($qf->id)->lockForUpdate()->first();
            if (! $actor || ! $actor->is_active || $actor->role !== UserRole::QuimicoFarmaceutico || ! $actor->hasPermission('controlados.corregir') || ! hash_equals($qf->password, $actor->password)) {
                abort(403);
            }
            $producto = DB::table('productos')->where('id', $productoId)->lockForUpdate()->first();
            if (! $producto || ! $producto->controlado || DB::table('libro_controlados')->where('producto_id', $productoId)->exists() || DB::table('controlados_aperturas')->where('producto_id', $productoId)->exists()) {
                throw ValidationException::withMessages(['apertura' => 'El producto no admite una nueva apertura.']);
            }
            $stock = (int) DB::table('existencias')->join('lotes', 'lotes.id', '=', 'existencias.lote_id')->where('lotes.producto_id', $productoId)->lockForUpdate()->get(['existencias.cantidad'])->sum('cantidad');
            if ($saldo !== $stock) {
                throw ValidationException::withMessages(['saldo' => 'El saldo declarado debe coincidir con el stock registrado; revisa las existencias antes de abrir.']);
            }
            $id = DB::table('controlados_aperturas')->insertGetId(['producto_id' => $productoId, 'qf_usuario_id' => $actor->id, 'saldo_inicial' => $saldo, 'observacion' => trim($observacion), 'fecha_hora' => now()]);
            app(AuditLogger::class)->record('controlados.apertura', details: ['saldo_inicial' => $saldo, 'observacion' => trim($observacion)], actor: $actor, entity: 'controlados_aperturas', entityId: $id);
        }, 3);
    }

    /** Agrega una corrección; no cambia los registros anteriores ni el stock. */
    public function corregir(int $registroId, int $ajuste, string $motivo, User $qf, #[\SensitiveParameter] string $password): int
    {
        if (! $qf->hasPermission('controlados.corregir')) {
            abort(403);
        }
        if ($ajuste === 0 || abs($ajuste) > 2147483647 || trim($motivo) === '' || mb_strlen(trim($motivo)) > 255) {
            throw ValidationException::withMessages(['correccion' => 'Ingresa un ajuste distinto de cero y un motivo de hasta 255 caracteres.']);
        }
        app(AutorizacionControladosService::class)->autenticar($qf, $password);

        return DB::transaction(function () use ($registroId, $ajuste, $motivo, $qf): int {
            $actor = User::query()->whereKey($qf->id)->lockForUpdate()->first();
            if (! $actor || ! $actor->is_active || $actor->role !== UserRole::QuimicoFarmaceutico || ! $actor->hasPermission('controlados.corregir') || ! hash_equals($qf->password, $actor->password)) {
                abort(403);
            }
            $original = DB::table('libro_controlados')->where('id', $registroId)->first();
            if (! $original) {
                throw ValidationException::withMessages(['registro' => 'El registro que deseas corregir no existe.']);
            }
            // El bloqueo del producto serializa correcciones y salidas de este medicamento.
            DB::table('productos')->where('id', $original->producto_id)->lockForUpdate()->first();
            $last = DB::table('libro_controlados')->where('producto_id', $original->producto_id)->orderByDesc('id')->lockForUpdate()->first();
            $saldo = (int) $last->saldo_resultante + $ajuste;
            if ($saldo < 0 || $saldo > 2147483647) {
                throw ValidationException::withMessages(['correccion' => 'El ajuste dejaría un saldo fuera del rango permitido.']);
            }
            $id = DB::table('libro_controlados')->insertGetId(['tipo' => 'CORRECCION', 'producto_id' => $original->producto_id, 'lote_id' => $original->lote_id, 'corrige_id' => $original->id, 'qf_usuario_id' => $actor->id, 'cantidad' => $ajuste, 'saldo_resultante' => $saldo, 'fecha_hora' => now()]);
            app(AuditLogger::class)->record('controlados.corregido', details: ['motivo' => trim($motivo), 'ajuste' => $ajuste, 'registro_original' => $original->id], actor: $actor, entity: 'libro_controlados', entityId: $id);
            $physical = (int) DB::table('existencias')->join('lotes', 'lotes.id', '=', 'existencias.lote_id')->where('lotes.producto_id', $original->producto_id)->orderBy('existencias.lote_id')->orderBy('existencias.establecimiento_id')->orderBy('existencias.ubicacion')->lockForUpdate()->get(['existencias.cantidad'])->sum('cantidad');
            if ($physical !== $saldo) {
                DB::table('alertas')->insert(['tipo' => 'DESCUADRE_LIBRO', 'producto_id' => $original->producto_id, 'mensaje' => 'El saldo del libro difiere del stock global. Revisa las entradas y movimientos posteriores; la comparación no determina la causa.', 'estado' => 'ACTIVA', 'fecha_generacion' => now()]);
            }

            return $id;
        }, 3);
    }
}
