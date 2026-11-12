<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class AlertaService
{
    public function revisar(): void
    {
        foreach (DB::table('establecimientos')->pluck('id') as $siteId) {
            DB::transaction(function () use ($siteId): void {
                $site = DB::table('establecimientos')->where('id', $siteId)->lockForUpdate()->first();
                if (! $site) {
                    return;
                }
                $keys = [];
                $stocks = DB::table('existencias')->join('lotes', 'lotes.id', '=', 'existencias.lote_id')
                    ->join('productos', 'productos.id', '=', 'lotes.producto_id')->where('existencias.establecimiento_id', $siteId)
                    ->select('productos.id', 'productos.stock_minimo')
                    ->selectRaw('SUM(CASE WHEN lotes.fecha_vencimiento > ? THEN existencias.cantidad ELSE 0 END) as disponible', [today()->addDays(30)->toDateString()])
                    ->groupBy('productos.id', 'productos.stock_minimo')->get();
                foreach ($stocks as $stock) {
                    if ($stock->disponible <= $stock->stock_minimo) {
                        $key = "stock:$siteId:$stock->id";
                        $keys[] = $key;
                        $this->registrar($key, (int) $siteId, (int) $stock->id, null, 'STOCK', "Stock disponible: $stock->disponible; mínimo: $stock->stock_minimo.");
                    }
                }
                $lots = DB::table('existencias')->join('lotes', 'lotes.id', '=', 'existencias.lote_id')
                    ->where('existencias.establecimiento_id', $siteId)
                    ->where('lotes.fecha_vencimiento', '<=', today()->addDays($site->dias_alerta_vencimiento)->toDateString())
                    ->select('lotes.id', 'lotes.producto_id', 'lotes.numero_lote', 'lotes.fecha_vencimiento')
                    ->selectRaw('SUM(existencias.cantidad) as cantidad')->groupBy('lotes.id', 'lotes.producto_id', 'lotes.numero_lote', 'lotes.fecha_vencimiento')
                    ->havingRaw('SUM(existencias.cantidad) > 0')->get();
                foreach ($lots as $lot) {
                    $key = "vencimiento:$siteId:$lot->id";
                    $keys[] = $key;
                    $this->registrar($key, (int) $siteId, (int) $lot->producto_id, (int) $lot->id, 'VENCIMIENTO', "Lote $lot->numero_lote: $lot->cantidad unidades; vencimiento $lot->fecha_vencimiento.");
                }
                $ended = DB::table('alerta_condiciones')->where('establecimiento_id', $siteId)->where('vigente', true)
                    ->when($keys !== [], fn ($query) => $query->whereNotIn('clave', $keys))->get();
                foreach ($ended as $condition) {
                    DB::table('alertas')->where('id', $condition->alerta_id)->where('estado', 'ACTIVA')->update(['estado' => 'SUPERADA']);
                    DB::table('alerta_condiciones')->where('id', $condition->id)->update(['vigente' => false]);
                }
            });
        }
    }

    private function registrar(string $key, int $siteId, int $productId, ?int $lotId, string $type, string $message): void
    {
        $condition = DB::table('alerta_condiciones')->where('clave', $key)->first();
        if ($condition?->vigente) {
            DB::table('alertas')->where('id', $condition->alerta_id)->where('estado', 'ACTIVA')->update(['mensaje' => $message]);

            return;
        }
        $alertId = DB::table('alertas')->insertGetId(['tipo' => $type, 'establecimiento_id' => $siteId, 'producto_id' => $productId, 'lote_id' => $lotId, 'mensaje' => $message, 'estado' => 'ACTIVA', 'fecha_generacion' => now()]);
        DB::table('alerta_condiciones')->updateOrInsert(['clave' => $key], ['establecimiento_id' => $siteId, 'alerta_id' => $alertId, 'vigente' => true]);
    }
}
