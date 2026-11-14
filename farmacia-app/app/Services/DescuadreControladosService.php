<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DescuadreControladosService
{
    /** Compara el último saldo registrado por producto con sus existencias globales. */
    public function consultar(): Collection
    {
        $ultimos = DB::table('libro_controlados')->select('producto_id')->selectRaw('MAX(id) as id')->groupBy('producto_id');

        return DB::table('libro_controlados as libro')->joinSub($ultimos, 'ultimo', fn ($join) => $join->on('ultimo.id', '=', 'libro.id'))
            ->join('productos', 'productos.id', '=', 'libro.producto_id')
            ->leftJoin('lotes', 'lotes.producto_id', '=', 'productos.id')
            ->leftJoin('existencias', 'existencias.lote_id', '=', 'lotes.id')
            ->select('productos.nombre as producto', 'libro.producto_id', 'libro.saldo_resultante as saldo_libro')
            ->selectRaw('COALESCE(SUM(existencias.cantidad), 0) as stock_actual')
            ->groupBy('productos.nombre', 'libro.producto_id', 'libro.saldo_resultante')
            ->get()->filter(fn ($item) => (int) $item->saldo_libro !== (int) $item->stock_actual)->values();
    }
}
