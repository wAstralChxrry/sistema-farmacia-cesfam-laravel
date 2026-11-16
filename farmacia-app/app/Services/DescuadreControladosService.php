<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DescuadreControladosService
{
    /** Registra una alerta por cada descuadre vigente y evita duplicarla en revisiones posteriores. */
    public function revisar(?int $productoId = null): void
    {
        $productos = DB::table('libro_controlados')->pluck('producto_id')->merge(DB::table('controlados_aperturas')->pluck('producto_id'))->unique()
            ->when($productoId !== null, fn ($items) => $items->filter(fn ($id) => (int) $id === $productoId));

        foreach ($productos as $productoId) {
            DB::transaction(function () use ($productoId): void {
                DB::table('productos')->where('id', $productoId)->lockForUpdate()->first();
                $descuadre = $this->consultar((int) $productoId)->first();
                $alertas = DB::table('alertas')->where('tipo', 'DESCUADRE_LIBRO')
                    ->where('producto_id', $productoId)->where('estado', 'ACTIVA');
                if (! $descuadre) {
                    return;
                }

                $mensaje = 'El saldo del libro difiere del stock global. Revisa las entradas y movimientos posteriores; la comparación no determina la causa.';
                if ($alertas->exists()) {
                    $alertas->update(['mensaje' => $mensaje]);

                    return;
                }
                DB::table('alertas')->insert(['tipo' => 'DESCUADRE_LIBRO', 'producto_id' => $productoId,
                    'mensaje' => $mensaje, 'estado' => 'ACTIVA', 'fecha_generacion' => now()]);
            }, 3);
        }
    }

    /** Compara el último saldo registrado por producto con sus existencias globales. */
    public function consultar(?int $productoId = null): Collection
    {
        $ultimos = DB::table('libro_controlados')->select('producto_id')->selectRaw('MAX(id) as id')->groupBy('producto_id');

        $salidas = DB::table('libro_controlados as libro')->joinSub($ultimos, 'ultimo', fn ($join) => $join->on('ultimo.id', '=', 'libro.id'))
            ->join('productos', 'productos.id', '=', 'libro.producto_id')
            ->when($productoId !== null, fn ($query) => $query->where('libro.producto_id', $productoId))
            ->leftJoin('lotes', 'lotes.producto_id', '=', 'productos.id')
            ->leftJoin('existencias', 'existencias.lote_id', '=', 'lotes.id')
            ->select('productos.nombre as producto', 'libro.producto_id', 'libro.saldo_resultante as saldo_libro')
            ->selectRaw('COALESCE(SUM(existencias.cantidad), 0) as stock_actual')
            ->groupBy('productos.nombre', 'libro.producto_id', 'libro.saldo_resultante')
            ->get();
        $aperturas = DB::table('controlados_aperturas as apertura')->join('productos', 'productos.id', '=', 'apertura.producto_id')
            ->when($productoId !== null, fn ($query) => $query->where('apertura.producto_id', $productoId))
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('libro_controlados')->whereColumn('libro_controlados.producto_id', 'apertura.producto_id'))
            ->leftJoin('lotes', 'lotes.producto_id', '=', 'productos.id')->leftJoin('existencias', 'existencias.lote_id', '=', 'lotes.id')
            ->select('productos.nombre as producto', 'apertura.producto_id', 'apertura.saldo_inicial as saldo_libro')
            ->selectRaw('COALESCE(SUM(existencias.cantidad), 0) as stock_actual')
            ->groupBy('productos.nombre', 'apertura.producto_id', 'apertura.saldo_inicial')->get();

        return $salidas->concat($aperturas)->filter(fn ($item) => (int) $item->saldo_libro !== (int) $item->stock_actual)->values();
    }
}
