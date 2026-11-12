<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Emite un comprobante local de práctica; no es una boleta electrónica tributaria. */
class ComprobanteSimuladoService
{
    public function emitir(int $dispensacionId, User $actor): string
    {
        if (! config('dispensacion.comprobante_simulado')) {
            throw ValidationException::withMessages(['comprobante' => 'La emisión de comprobantes simulados no está habilitada.']);
        }

        return DB::transaction(function () use ($dispensacionId, $actor): string {
            $actor = User::query()->whereKey($actor->id)->lockForUpdate()->first();
            if (! $actor || ! $actor->is_active || ! in_array($actor->role, [UserRole::Vendedor, UserRole::TecnicoFarmacia, UserRole::QuimicoFarmaceutico], true) || ! $actor->hasPermission('dispensacion.gestionar')) {
                abort(403);
            }

            $delivery = DB::table('dispensaciones')->where('id', $dispensacionId)->lockForUpdate()->first();
            if (! $delivery) {
                throw ValidationException::withMessages(['dispensacion' => 'La dispensación no existe.']);
            }
            if ($actor->role === UserRole::Vendedor) {
                $controlled = DB::table('dispensacion_detalle')->join('lotes', 'lotes.id', '=', 'dispensacion_detalle.lote_id')
                    ->join('productos', 'productos.id', '=', 'lotes.producto_id')
                    ->where('dispensacion_detalle.dispensacion_id', $dispensacionId)->where('productos.controlado', true)->exists();
                $retention = DB::table('recetas')->where('id', $delivery->receta_id)->where('tipo', 'RETENCION')->exists();
                abort_if($controlled || $retention, 403);
            }
            if ($delivery->estado !== 'CONFIRMADA') {
                throw ValidationException::withMessages(['dispensacion' => 'Solo se puede emitir el comprobante de una entrega confirmada.']);
            }
            if ($delivery->numero_comprobante !== null) {
                throw ValidationException::withMessages(['dispensacion' => 'La entrega ya tiene un comprobante electrónico registrado.']);
            }

            $folio = 'SIM-'.str_pad((string) $delivery->id, 12, '0', STR_PAD_LEFT);
            if ($delivery->folio_simulado !== null) {
                if ($delivery->folio_simulado !== $folio) {
                    throw ValidationException::withMessages(['dispensacion' => 'La entrega ya tiene otro comprobante registrado.']);
                }

                return $folio;
            }

            DB::table('dispensaciones')->where('id', $dispensacionId)->update(['folio_simulado' => $folio]);
            app(AuditLogger::class)->record('comprobante.simulado_emitido', actor: $actor, entity: 'dispensaciones', entityId: $dispensacionId);

            return $folio;
        }, 3);
    }
}
