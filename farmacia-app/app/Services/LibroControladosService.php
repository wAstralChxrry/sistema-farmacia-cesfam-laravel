<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LibroControladosService
{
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
