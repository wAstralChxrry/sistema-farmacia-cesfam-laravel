<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class StockCriticoService
{
    public function evaluar(int $establecimiento): array
    {
        $porcentaje = DB::table('configuracion_pedidos')->where('establecimiento_id', $establecimiento)->value('porcentaje_critico');
        if ($porcentaje === null) {
            return [];
        }
        $disponibles = DB::table('existencias')->join('lotes', 'lotes.id', '=', 'existencias.lote_id')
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
        $resultados = [];
        foreach ($productos as $producto) {
            $stock = (int) ($disponibles[$producto->id] ?? 0);
            $pendiente = (int) ($pendientes[$producto->id] ?? 0);
            $maximo = (int) $producto->stock_maximo;
            $resultados[] = [
                'producto_id' => $producto->id, 'nombre' => trim($producto->nombre.' '.($producto->concentracion ?? '')),
                'concentracion' => $producto->concentracion, 'stock' => $stock, 'pendiente' => $pendiente,
                'maximo' => $maximo, 'porcentaje' => (int) $porcentaje,
                'critico' => $stock * 100 <= $maximo * (int) $porcentaje,
                'sugerido' => max(0, $maximo - $stock - $pendiente), 'unidades_por_lote' => $producto->unidades_por_lote,
            ];
        }

        return $resultados;
    }
}
