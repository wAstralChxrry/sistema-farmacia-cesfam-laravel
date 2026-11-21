<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecepcionRemesaService
{
    /**
     * Confirma la remesa y sus movimientos de inventario como una sola operación.
     *
     * @param  array{guia_despacho: string, establecimiento_id: int, fecha_recepcion: string, detalles: array<int, array{producto_id: int, numero_lote: string, fecha_vencimiento: string, cantidad_despachada: int, cantidad_recibida: int, observacion?: ?string}>}  $data
     */
    public function confirmar(array $data, User $usuario): int
    {
        return DB::transaction(function () use ($data, $usuario): int {
            $productIds = collect($data['detalles'])->pluck('producto_id')->unique()->sort()->values();
            $productos = DB::table('productos')->whereIn('id', $productIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            foreach ($data['detalles'] as $index => $detalle) {
                $producto = $productos->get($detalle['producto_id']);
                if (! $producto || ! $producto->activo) {
                    throw ValidationException::withMessages(["detalles.$index.producto_id" => 'El producto está inactivo o ya no existe.']);
                }
            }

            $remesaId = DB::table('remesas')->insertGetId([
                'guia_despacho' => $data['guia_despacho'],
                'establecimiento_id' => $data['establecimiento_id'],
                'usuario_id' => $usuario->id,
                'fecha_recepcion' => $data['fecha_recepcion'],
                'estado' => 'CONFIRMADA',
            ]);

            foreach ($data['detalles'] as $index => $detalle) {
                $lote = DB::table('lotes')->where('producto_id', $detalle['producto_id'])
                    ->where('numero_lote', $detalle['numero_lote'])->first();
                if ($lote && $lote->fecha_vencimiento !== $detalle['fecha_vencimiento']) {
                    throw ValidationException::withMessages(["detalles.$index.fecha_vencimiento" => 'El lote ya existe con otra fecha de vencimiento.']);
                }
                $loteId = $lote?->id ?? DB::table('lotes')->insertGetId([
                    'producto_id' => $detalle['producto_id'], 'numero_lote' => $detalle['numero_lote'],
                    'fecha_vencimiento' => $detalle['fecha_vencimiento'], 'created_at' => now(), 'updated_at' => now(),
                ]);
                if (DB::table('remesa_detalle')->where('remesa_id', $remesaId)->where('lote_id', $loteId)->exists()) {
                    throw ValidationException::withMessages(["detalles.$index.numero_lote" => 'El lote está repetido en esta remesa.']);
                }
                $detalleId = DB::table('remesa_detalle')->insertGetId([
                    'remesa_id' => $remesaId, 'lote_id' => $loteId,
                    'cantidad_despachada' => $detalle['cantidad_despachada'],
                    'cantidad_recibida' => $detalle['cantidad_recibida'], 'observacion' => $detalle['observacion'] ?? null,
                ]);
                $cantidad = (int) $detalle['cantidad_recibida'];
                if ($cantidad === 0) {
                    continue;
                }
                $key = ['lote_id' => $loteId, 'establecimiento_id' => $data['establecimiento_id'], 'ubicacion' => 'BODEGA'];
                $stock = DB::table('existencias')->where($key)->lockForUpdate()->first();
                if (($stock->cantidad ?? 0) + $cantidad > 4294967295) {
                    throw ValidationException::withMessages(["detalles.$index.cantidad_recibida" => 'La cantidad excede la capacidad del stock.']);
                }
                if ($stock) {
                    DB::table('existencias')->where($key)->update(['cantidad' => $stock->cantidad + $cantidad, 'updated_at' => now()]);
                } else {
                    DB::table('existencias')->insert([...$key, 'cantidad' => $cantidad, 'created_at' => now(), 'updated_at' => now()]);
                }
                DB::table('movimientos_stock')->insert([...$key, 'user_id' => $usuario->id, 'tipo' => 'recepcion_remesa',
                    'cantidad' => $cantidad, 'referencia_tipo' => 'remesa_detalle', 'referencia_id' => $detalleId,
                    'created_at' => now(), 'updated_at' => now()]);
            }
            app(AuditLogger::class)->record('shipment.received', details: ['guia_despacho' => $data['guia_despacho']], actor: $usuario, entity: 'remesas', entityId: $remesaId);

            return $remesaId;
        });
    }
}
