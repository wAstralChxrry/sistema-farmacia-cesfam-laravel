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
        $porcentaje = DB::table('configuracion_pedidos')->where('establecimiento_id', $establecimiento)->value('porcentaje_critico');
        if ($porcentaje === null) {
            return [];
        }

        $disponible = DB::table('existencias')->join('lotes', 'lotes.id', '=', 'existencias.lote_id')
            ->where('existencias.establecimiento_id', $establecimiento)
            ->whereDate('lotes.fecha_vencimiento', '>', today()->addDays(30)->toDateString())
            ->select('lotes.producto_id')->selectRaw('SUM(existencias.cantidad) as cantidad')
            ->groupBy('lotes.producto_id')->pluck('cantidad', 'producto_id');
        $pendientes = DB::table('pedido_detalle')->join('pedidos', 'pedidos.id', '=', 'pedido_detalle.pedido_id')
            ->where('pedidos.establecimiento_id', $establecimiento)->where('pedidos.estado', 'EMITIDO')
            ->select('pedido_detalle.producto_id')->selectRaw('SUM(pedido_detalle.cantidad_pedida) as cantidad')
            ->groupBy('pedido_detalle.producto_id')->pluck('cantidad', 'producto_id');
        $productos = DB::table('stock_objetivos')->join('productos', 'productos.id', '=', 'stock_objetivos.producto_id')
            ->where('stock_objetivos.establecimiento_id', $establecimiento)
            ->select('productos.id', 'productos.nombre', 'productos.concentracion', 'productos.unidades_por_lote', 'stock_objetivos.stock_maximo')
            ->orderBy('productos.nombre')->get();

        $result = [];
        foreach ($productos as $producto) {
            $stock = (int) ($disponible[$producto->id] ?? 0);
            $pendiente = (int) ($pendientes[$producto->id] ?? 0);
            $maximo = (int) $producto->stock_maximo;
            $faltante = max(0, $maximo - $stock - $pendiente);
            if ($stock * 100 <= $maximo * (int) $porcentaje && $faltante > 0) {
                $result[] = ['producto_id' => $producto->id, 'nombre' => trim($producto->nombre.' '.($producto->concentracion ?? '')),
                    'concentracion' => $producto->concentracion, 'stock' => $stock, 'pendiente' => $pendiente,
                    'maximo' => $maximo, 'sugerido' => $faltante, 'unidades_por_lote' => $producto->unidades_por_lote];
            }
        }

        return $result;
    }

    /** @param array{establecimiento_id: int, detalles: array<int, array{producto_id: int, cantidad: int, sugerencia_original: int}>} $data */
    public function emitir(array $data, User $usuario): int
    {
        return DB::transaction(function () use ($data, $usuario): int {
            DB::table('establecimientos')->where('id', $data['establecimiento_id'])->lockForUpdate()->first();
            $productIds = collect($data['detalles'])->pluck('producto_id')->unique()->sort()->values();
            DB::table('productos')->whereIn('id', $productIds)->orderBy('id')->lockForUpdate()->get();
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
