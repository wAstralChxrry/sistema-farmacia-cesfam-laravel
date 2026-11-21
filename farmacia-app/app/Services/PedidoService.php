<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PedidoService
{
    /** @return array<int, array<string, int|string|null>> */
    public function propuesta(int $establecimiento): array
    {
        return array_values(array_filter(
            app(StockCriticoService::class)->evaluar($establecimiento),
            fn (array $producto): bool => $producto['critico'] && $producto['sugerido'] > 0,
        ));
    }

    /** @param array{establecimiento_id: int, detalles: array<int, array{producto_id: int, cantidad: int, sugerencia_original: int}>} $data */
    public function emitir(array $data, User $usuario): int
    {
        return DB::transaction(function () use ($data, $usuario): int {
            DB::table('establecimientos')->where('id', $data['establecimiento_id'])->lockForUpdate()->first();
            $productIds = collect($data['detalles'])->pluck('producto_id')->unique()->sort()->values();
            $productos = DB::table('productos')->whereIn('id', $productIds)->orderBy('id')->lockForUpdate()->get();
            if ($productos->count() !== $productIds->count() || $productos->contains(fn ($producto) => ! $producto->activo)) {
                throw ValidationException::withMessages(['detalles' => 'Hay productos inactivos o inexistentes. Actualiza el pedido.']);
            }
            $propuesta = collect($this->propuesta((int) $data['establecimiento_id']))->keyBy('producto_id');
            foreach ($data['detalles'] as $detalle) {
                $anterior = (int) $detalle['sugerencia_original'];
                $actual = (int) ($propuesta[$detalle['producto_id']]['sugerido'] ?? 0);
                if ($anterior > 0 && $anterior !== $actual) {
                    throw ValidationException::withMessages(['detalles' => 'La propuesta cambió porque se actualizó el stock o un pedido pendiente. Vuelve a generar la propuesta antes de confirmar.']);
                }
            }
            $pedidoId = DB::table('pedidos')->insertGetId([
                'numero_orden' => 'PED-'.Str::upper(Str::random(20)), 'establecimiento_id' => $data['establecimiento_id'],
                'usuario_id' => $usuario->id, 'fecha_emision' => today()->toDateString(), 'estado' => 'EMITIDO',
            ]);
            foreach ($data['detalles'] as $detalle) {
                DB::table('pedido_detalle')->insert([
                    'pedido_id' => $pedidoId, 'producto_id' => $detalle['producto_id'],
                    'cantidad_sugerida' => $propuesta[$detalle['producto_id']]['sugerido'] ?? 0,
                    'cantidad_pedida' => $detalle['cantidad'],
                ]);
            }
            app(AuditLogger::class)->record('order.issued', actor: $usuario, entity: 'pedidos', entityId: $pedidoId);

            return $pedidoId;
        });
    }

    public function cambiarEstado(int $id, string $estado, User $usuario): void
    {
        DB::transaction(function () use ($id, $estado, $usuario): void {
            $establecimiento = DB::table('pedidos')->where('id', $id)->value('establecimiento_id');
            abort_if($establecimiento === null, 404);
            DB::table('establecimientos')->where('id', $establecimiento)->lockForUpdate()->first();
            $pedido = DB::table('pedidos')->where('id', $id)->lockForUpdate()->first();
            abort_unless($pedido, 404);
            if ($pedido->estado !== 'EMITIDO' || ! in_array($estado, ['RECIBIDO', 'CANCELADO'], true)) {
                throw ValidationException::withMessages(['estado' => 'Este pedido ya no está pendiente.']);
            }
            DB::table('pedidos')->where('id', $id)->update(['estado' => $estado]);
            app(AuditLogger::class)->record('order.status_changed', details: ['estado' => $estado], actor: $usuario, entity: 'pedidos', entityId: $id);
        });
    }
}
