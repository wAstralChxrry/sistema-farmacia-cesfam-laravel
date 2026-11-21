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
                $stocks = app(StockCriticoService::class)->evaluar((int) $siteId);
                foreach ($stocks as $stock) {
                    if ($stock['critico']) {
                        $key = "stock:$siteId:{$stock['producto_id']}";
                        $keys[] = $key;
                        $message = "Stock vigente: {$stock['stock']}; mínimo: {$stock['minimo']}; pedido pendiente: {$stock['pendiente']}.";
                        $this->registrar($key, (int) $siteId, (int) $stock['producto_id'], null, 'STOCK', $message);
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
                    if (str_starts_with($condition->clave, 'stock:')) {
                        $productId = (int) substr($condition->clave, strrpos($condition->clave, ':') + 1);
                        if (! in_array($productId, array_map('intval', array_column($stocks, 'producto_id')), true)
                            && ! DB::table('productos')->where('id', $productId)->where('activo', false)->exists()) {
                            continue;
                        }
                    }
                    DB::table('alertas')->where('id', $condition->alerta_id)->where('estado', 'ACTIVA')->update(['estado' => 'SUPERADA']);
                    DB::table('alerta_condiciones')->where('id', $condition->id)->update(['vigente' => false]);
                }
            });
        }
        app(CarroParoService::class)->revisarAlertas();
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
