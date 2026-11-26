<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class KardexService
{
    public const ENTRADAS = ['registro_inicial', 'recepcion_remesa', 'traspaso_entrada', 'correccion_entrada'];

    public const SALIDAS = ['traspaso_salida', 'correccion_salida', 'dispensacion_salida', 'unidosis_salida', 'perdida_salida', 'carro_salida'];

    public function movimientos(array $filtros): Builder
    {
        return $this->base()
            ->when(! empty($filtros['desde']), fn ($q) => $q->whereDate('m.created_at', '>=', $filtros['desde']))
            ->when(! empty($filtros['hasta']), fn ($q) => $q->whereDate('m.created_at', '<=', $filtros['hasta']))
            ->when(! empty($filtros['producto']), fn ($q) => $q->where('p.id', $filtros['producto']))
            ->when(! empty($filtros['establecimiento']), fn ($q) => $q->where('e.id', $filtros['establecimiento']))
            ->when(! empty($filtros['lote']), fn ($q) => $q->where('l.numero_lote', $filtros['lote']))
            ->when(! empty($filtros['usuario']), fn ($q) => $q->where('m.user_id', $filtros['usuario']))
            ->when(($filtros['sentido'] ?? '') === 'entrada', fn ($q) => $q->whereIn('m.tipo', self::ENTRADAS))
            ->when(($filtros['sentido'] ?? '') === 'salida', fn ($q) => $q->whereIn('m.tipo', self::SALIDAS))
            ->when(($filtros['sentido'] ?? '') === 'perdida', fn ($q) => $q->where('m.tipo', 'perdida_salida'))
            ->select('m.id', 'm.created_at', 'm.tipo', 'm.cantidad', 'm.ubicacion', 'm.referencia_tipo', 'm.referencia_id', 'p.nombre as producto', 'p.concentracion', 'l.numero_lote', 'l.fecha_vencimiento', 'e.nombre as establecimiento', 'u.name as usuario')
            ->selectSub(DB::table('audit_events as a')->where('a.entidad', 'movimientos_stock')->whereColumn('a.entidad_id', 'm.id')->where('a.event_key', 'stock.corrected')->orderByDesc('a.id')->limit(1)->select('a.details'), 'correccion_detalle')
            ->orderByDesc('m.created_at')->orderByDesc('m.id');
    }

    /** Reconstructs the balance from recorded movements, including unknown types as a warning. */
    public function historico(array $filtros): Builder
    {
        $entradas = "'".implode("','", self::ENTRADAS)."'";
        $salidas = "'".implode("','", self::SALIDAS)."'";

        return $this->base()
            ->whereDate('m.created_at', '<=', $filtros['corte'])
            ->when(! empty($filtros['producto']), fn ($q) => $q->where('p.id', $filtros['producto']))
            ->when(! empty($filtros['establecimiento']), fn ($q) => $q->where('e.id', $filtros['establecimiento']))
            ->when(! empty($filtros['lote']), fn ($q) => $q->where('l.numero_lote', $filtros['lote']))
            ->select('p.nombre as producto', 'p.concentracion', 'l.numero_lote', 'l.fecha_vencimiento', 'e.nombre as establecimiento', 'm.ubicacion')
            ->selectRaw("SUM(CASE WHEN m.tipo IN ($entradas) THEN CAST(m.cantidad AS SIGNED) WHEN m.tipo IN ($salidas) THEN -CAST(m.cantidad AS SIGNED) ELSE 0 END) as saldo")
            ->selectRaw("SUM(CASE WHEN m.tipo NOT IN ($entradas, $salidas) THEN 1 ELSE 0 END) as desconocidos")
            ->groupBy('p.id', 'p.nombre', 'p.concentracion', 'l.id', 'l.numero_lote', 'l.fecha_vencimiento', 'e.id', 'e.nombre', 'm.ubicacion')
            ->orderBy('p.nombre')->orderBy('l.fecha_vencimiento')->orderBy('l.id')->orderBy('e.nombre')->orderBy('m.ubicacion');
    }

    /** A current mismatch proves that the ledger cannot establish a reliable historical balance. */
    public function hayDescuadresActuales(): bool
    {
        $entradas = "'".implode("','", self::ENTRADAS)."'";
        $salidas = "'".implode("','", self::SALIDAS)."'";
        $saldos = DB::table('movimientos_stock')
            ->select('lote_id', 'establecimiento_id', 'ubicacion')
            ->selectRaw("SUM(CASE WHEN tipo IN ($entradas) THEN CAST(cantidad AS SIGNED) WHEN tipo IN ($salidas) THEN -CAST(cantidad AS SIGNED) ELSE 0 END) as saldo")
            ->selectRaw("SUM(CASE WHEN tipo NOT IN ($entradas, $salidas) THEN 1 ELSE 0 END) as desconocidos")
            ->groupBy('lote_id', 'establecimiento_id', 'ubicacion');
        $descuadre = DB::table('existencias as x')->leftJoinSub($saldos, 's', function ($join): void {
            $join->on('s.lote_id', '=', 'x.lote_id')->on('s.establecimiento_id', '=', 'x.establecimiento_id')->on('s.ubicacion', '=', 'x.ubicacion');
        })->where(fn ($q) => $q->whereRaw('COALESCE(s.saldo, 0) <> x.cantidad')->orWhereRaw('COALESCE(s.desconocidos, 0) > 0'))->exists();

        return $descuadre || DB::query()->fromSub($saldos, 's')->whereNotExists(function ($query): void {
            $query->selectRaw('1')->from('existencias as x')->whereColumn('x.lote_id', 's.lote_id')
                ->whereColumn('x.establecimiento_id', 's.establecimiento_id')->whereColumn('x.ubicacion', 's.ubicacion');
        })->where(fn ($q) => $q->where('s.saldo', '<>', 0)->orWhere('s.desconocidos', '>', 0))->exists();
    }

    private function base(): Builder
    {
        return DB::table('movimientos_stock as m')
            ->join('lotes as l', 'l.id', '=', 'm.lote_id')
            ->join('productos as p', 'p.id', '=', 'l.producto_id')
            ->join('establecimientos as e', 'e.id', '=', 'm.establecimiento_id')
            ->leftJoin('users as u', 'u.id', '=', 'm.user_id');
    }
}
