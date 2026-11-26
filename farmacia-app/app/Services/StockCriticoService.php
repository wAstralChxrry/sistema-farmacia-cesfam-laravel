<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class StockCriticoService
{
    public function evaluar(int $establecimiento): array
    {
        $porcentaje = DB::table('configuracion_pedidos')->where('establecimiento_id', $establecimiento)->value('porcentaje_critico');
        $disponibles = DB::table('existencias')->join('lotes', 'lotes.id', '=', 'existencias.lote_id')
            ->where('existencias.establecimiento_id', $establecimiento)
            ->whereDate('lotes.fecha_vencimiento', '>=', today()->toDateString())
            ->select('lotes.producto_id')->selectRaw('SUM(existencias.cantidad) as cantidad')
            ->groupBy('lotes.producto_id')->pluck('cantidad', 'producto_id');
        $pendientes = DB::table('pedido_detalle')->join('pedidos', 'pedidos.id', '=', 'pedido_detalle.pedido_id')
            ->where('pedidos.establecimiento_id', $establecimiento)->where('pedidos.estado', 'EMITIDO')
            ->select('pedido_detalle.producto_id')->selectRaw('SUM(pedido_detalle.cantidad_pedida) as cantidad')
            ->groupBy('pedido_detalle.producto_id')->pluck('cantidad', 'producto_id');
        $consumos = DB::table('movimientos_stock')->join('lotes', 'lotes.id', '=', 'movimientos_stock.lote_id')
            ->where('movimientos_stock.establecimiento_id', $establecimiento)
            ->whereIn('movimientos_stock.tipo', ['dispensacion_salida', 'unidosis_salida', 'carro_salida'])
            ->where('movimientos_stock.created_at', '>=', now()->subDays(30))
            ->where('movimientos_stock.created_at', '<=', now())
            ->select('lotes.producto_id')->selectRaw('SUM(movimientos_stock.cantidad) as cantidad')
            ->groupBy('lotes.producto_id')->pluck('cantidad', 'producto_id');
        $productos = DB::table('productos')->leftJoin('stock_objetivos', function ($join) use ($establecimiento): void {
            $join->on('stock_objetivos.producto_id', '=', 'productos.id')->where('stock_objetivos.establecimiento_id', '=', $establecimiento);
        })
            ->where('productos.activo', true)
            ->select('productos.id', 'productos.nombre', 'productos.concentracion', 'productos.unidades_por_lote', 'productos.stock_minimo', 'stock_objetivos.stock_maximo')
            ->orderBy('productos.nombre')->get();
        $resultados = [];
        foreach ($productos as $producto) {
            $stock = (int) ($disponibles[$producto->id] ?? 0);
            $pendiente = (int) ($pendientes[$producto->id] ?? 0);
            $minimo = (int) $producto->stock_minimo;
            $consumo = (int) ($consumos[$producto->id] ?? 0);
            $maximo = $producto->stock_maximo !== null ? (int) $producto->stock_maximo : null;
            $objetivo = max($minimo, $consumo, $maximo ?? 0);
            $resultados[] = [
                'producto_id' => $producto->id, 'nombre' => trim($producto->nombre.' '.($producto->concentracion ?? '')),
                'concentracion' => $producto->concentracion, 'stock' => $stock, 'pendiente' => $pendiente,
                'minimo' => $minimo, 'consumo' => $consumo, 'maximo' => $maximo, 'objetivo' => $objetivo, 'porcentaje' => $porcentaje === null ? null : (int) $porcentaje,
                'critico' => $stock <= $minimo || ($maximo !== null && $porcentaje !== null && $stock * 100 <= $maximo * (int) $porcentaje),
                'sugerido' => max(0, $objetivo - $stock - $pendiente), 'unidades_por_lote' => $producto->unidades_por_lote,
            ];
        }

        return $resultados;
    }
}
