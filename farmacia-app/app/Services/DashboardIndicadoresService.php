<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class DashboardIndicadoresService
{
    public function __construct(private StockCriticoService $stockCritico) {}

    public function obtener(): array
    {
        $existencias = DB::table('existencias')
            ->join('lotes', 'lotes.id', '=', 'existencias.lote_id')
            ->whereDate('lotes.fecha_vencimiento', '>=', today())
            ->select('lotes.producto_id')
            ->selectRaw('SUM(existencias.cantidad) as cantidad')
            ->groupBy('lotes.producto_id');

        $productos = DB::table('productos')
            ->join('categorias', 'categorias.id', '=', 'productos.categoria_id')
            ->leftJoinSub($existencias, 'stock', 'stock.producto_id', '=', 'productos.id')
            ->where('productos.activo', true)
            ->select('productos.id', 'productos.nombre', 'productos.concentracion', 'categorias.nombre as categoria')
            ->selectRaw('COALESCE(stock.cantidad, 0) as cantidad')
            ->orderBy('categorias.nombre')->orderBy('productos.nombre')->get();

        $categorias = $productos->groupBy('categoria')->map(fn ($grupo, $nombre) => [
            'nombre' => $nombre,
            'cantidad' => $grupo->sum('cantidad'),
            'productos' => $grupo->count(),
        ])->values();

        $criticos = collect();
        foreach (DB::table('establecimientos')->orderBy('nombre')->get() as $establecimiento) {
            foreach ($this->stockCritico->evaluar($establecimiento->id) as $producto) {
                if ($producto['critico']) {
                    $criticos->push([...$producto, 'establecimiento' => $establecimiento->nombre]);
                }
            }
        }

        $stockPorEstablecimiento = DB::table('existencias')
            ->join('lotes', 'lotes.id', '=', 'existencias.lote_id')
            ->whereDate('lotes.fecha_vencimiento', '>=', today())
            ->select('lotes.producto_id', 'existencias.establecimiento_id')
            ->selectRaw('SUM(existencias.cantidad) as cantidad')
            ->groupBy('lotes.producto_id', 'existencias.establecimiento_id');

        $quiebres = DB::table('productos')
            ->crossJoin('establecimientos')
            ->leftJoinSub($stockPorEstablecimiento, 'stock', function ($join) {
                $join->on('stock.producto_id', '=', 'productos.id')
                    ->on('stock.establecimiento_id', '=', 'establecimientos.id');
            })
            ->where('productos.activo', true)
            ->whereRaw('COALESCE(stock.cantidad, 0) = 0')
            ->select('productos.id', 'productos.nombre', 'establecimientos.nombre as establecimiento')
            ->get();

        $masSolicitados = DB::table('dispensacion_detalle')
            ->join('dispensaciones', 'dispensaciones.id', '=', 'dispensacion_detalle.dispensacion_id')
            ->join('lotes', 'lotes.id', '=', 'dispensacion_detalle.lote_id')
            ->join('productos', 'productos.id', '=', 'lotes.producto_id')
            ->where('dispensaciones.estado', 'CONFIRMADA')
            ->select('productos.id', 'productos.nombre', 'productos.concentracion')
            ->selectRaw('SUM(dispensacion_detalle.cantidad) as cantidad')
            ->groupBy('productos.id', 'productos.nombre', 'productos.concentracion')
            ->orderByDesc('cantidad')->orderBy('productos.nombre')->limit(5)->get();

        return [
            'productos' => $productos,
            'categorias' => $categorias,
            'criticos' => $criticos,
            'quiebres' => $quiebres,
            'recetas' => DB::table('dispensaciones')->where('estado', 'CONFIRMADA')->distinct()->count('receta_id'),
            'masSolicitados' => $masSolicitados,
            'actualizado' => now(),
        ];
    }
}
