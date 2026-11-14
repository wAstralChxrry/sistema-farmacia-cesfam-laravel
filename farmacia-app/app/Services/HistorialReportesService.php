<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class HistorialReportesService
{
    public function consultar(array $filtros): Builder
    {
        $entregas = DB::table('dispensacion_detalle as detalle')
            ->join('dispensaciones as movimiento', 'movimiento.id', '=', 'detalle.dispensacion_id')
            ->join('lotes', 'lotes.id', '=', 'detalle.lote_id')
            ->join('productos', 'productos.id', '=', 'lotes.producto_id')
            ->join('users', 'users.id', '=', 'movimiento.usuario_id')
            ->leftJoin('establecimientos', 'establecimientos.id', '=', 'movimiento.establecimiento_id')
            ->selectRaw('? as tipo', ['entrega'])
            ->addSelect('detalle.id', 'movimiento.fecha_hora as fecha', 'movimiento.id as referencia', 'movimiento.estado', 'establecimientos.nombre as establecimiento', 'users.name as usuario', 'productos.nombre as producto', 'productos.concentracion', 'detalle.cantidad', 'lotes.numero_lote as lote');
        $this->filtrar($entregas, $filtros, 'movimiento.fecha_hora', 'productos.id', 'movimiento.usuario_id');

        $remesas = DB::table('remesa_detalle as detalle')
            ->join('remesas as movimiento', 'movimiento.id', '=', 'detalle.remesa_id')
            ->join('lotes', 'lotes.id', '=', 'detalle.lote_id')
            ->join('productos', 'productos.id', '=', 'lotes.producto_id')
            ->join('users', 'users.id', '=', 'movimiento.usuario_id')
            ->join('establecimientos', 'establecimientos.id', '=', 'movimiento.establecimiento_id')
            ->selectRaw('? as tipo', ['remesa'])
            ->addSelect('detalle.id', 'movimiento.fecha_recepcion as fecha', 'movimiento.guia_despacho as referencia', 'movimiento.estado', 'establecimientos.nombre as establecimiento', 'users.name as usuario', 'productos.nombre as producto', 'productos.concentracion', 'detalle.cantidad_recibida as cantidad', 'lotes.numero_lote as lote');
        $this->filtrar($remesas, $filtros, 'movimiento.fecha_recepcion', 'productos.id', 'movimiento.usuario_id');

        $pedidos = DB::table('pedido_detalle as detalle')
            ->join('pedidos as movimiento', 'movimiento.id', '=', 'detalle.pedido_id')
            ->join('productos', 'productos.id', '=', 'detalle.producto_id')
            ->join('users', 'users.id', '=', 'movimiento.usuario_id')
            ->join('establecimientos', 'establecimientos.id', '=', 'movimiento.establecimiento_id')
            ->selectRaw('? as tipo', ['pedido'])
            ->addSelect('detalle.id', 'movimiento.fecha_emision as fecha', 'movimiento.numero_orden as referencia', 'movimiento.estado', 'establecimientos.nombre as establecimiento', 'users.name as usuario', 'productos.nombre as producto', 'productos.concentracion', 'detalle.cantidad_pedida as cantidad')
            ->selectRaw('NULL as lote');
        $this->filtrar($pedidos, $filtros, 'movimiento.fecha_emision', 'productos.id', 'movimiento.usuario_id');

        $query = match ($filtros['tipo'] ?? null) {
            'entrega' => $entregas,
            'remesa' => $remesas,
            'pedido' => $pedidos,
            default => $entregas->unionAll($remesas)->unionAll($pedidos),
        };

        return DB::query()->fromSub($query, 'historial')->orderByDesc('fecha')->orderByDesc('id')->orderBy('tipo');
    }

    private function filtrar(Builder $query, array $filtros, string $fecha, string $producto, string $usuario): void
    {
        if (! empty($filtros['desde'])) {
            $query->whereDate($fecha, '>=', $filtros['desde']);
        }
        if (! empty($filtros['hasta'])) {
            $query->whereDate($fecha, '<=', $filtros['hasta']);
        }
        if (! empty($filtros['producto'])) {
            $query->where($producto, $filtros['producto']);
        }
        if (! empty($filtros['usuario'])) {
            $query->where($usuario, $filtros['usuario']);
        }
    }
}
