<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventarioFisicoService
{
    public function crear(int $producto, int $establecimiento, string $ubicacion, User $actor): int
    {
        return DB::transaction(function () use ($producto, $establecimiento, $ubicacion, $actor): int {
            $lotes = DB::table('existencias as e')->join('lotes as l', 'l.id', '=', 'e.lote_id')
                ->where('l.producto_id', $producto)->where('e.establecimiento_id', $establecimiento)->where('e.ubicacion', $ubicacion)
                ->select('e.lote_id', 'e.cantidad')
                ->selectSub(DB::table('movimientos_stock as m')->whereColumn('m.lote_id', 'e.lote_id')->whereColumn('m.establecimiento_id', 'e.establecimiento_id')->whereColumn('m.ubicacion', 'e.ubicacion')->selectRaw('MAX(m.id)'), 'ultimo_movimiento_id')
                ->orderBy('e.lote_id')->limit(201)->get();
            if ($lotes->isEmpty() || $lotes->count() > 200) {
                throw ValidationException::withMessages(['producto_id' => 'Se requieren entre 1 y 200 lotes registrados para este producto, establecimiento y ubicación.']);
            }
            $id = DB::table('inventarios_fisicos')->insertGetId(['producto_id' => $producto, 'establecimiento_id' => $establecimiento, 'ubicacion' => $ubicacion, 'creado_por' => $actor->id, 'estado' => 'BORRADOR', 'revision' => 0, 'created_at' => now(), 'updated_at' => now()]);
            foreach ($lotes as $lote) {
                DB::table('inventario_fisico_detalles')->insert(['inventario_fisico_id' => $id, 'lote_id' => $lote->lote_id, 'cantidad_sistema' => $lote->cantidad, 'ultimo_movimiento_id' => $lote->ultimo_movimiento_id]);
            }
            app(AuditLogger::class)->record('inventario_fisico.created', actor: $actor, entity: 'inventarios_fisicos', entityId: $id);

            return $id;
        });
    }

    public function guardar(int $id, int $revision, array $lineas, User $actor): void
    {
        DB::transaction(function () use ($id, $revision, $lineas, $actor): void {
            $sesion = $this->bloquearBorrador($id, $revision);
            $detalles = DB::table('inventario_fisico_detalles')->where('inventario_fisico_id', $id)->lockForUpdate()->get()->keyBy('id');
            foreach ($lineas as $linea) {
                $detalle = $detalles->get((int) $linea['id']);
                if (! $detalle) {
                    throw ValidationException::withMessages(['lineas' => 'Una línea no corresponde a este inventario.']);
                }
                $cantidad = $linea['cantidad'] === null ? null : (int) $linea['cantidad'];
                $motivo = trim($linea['motivo'] ?? '');
                $perdida = (bool) ($linea['es_perdida'] ?? false);
                if ($cantidad !== null && $cantidad !== (int) $detalle->cantidad_sistema && $motivo === '') {
                    throw ValidationException::withMessages(['lineas' => 'Cada diferencia necesita un motivo.']);
                }
                if ($perdida && ($cantidad === null || $cantidad >= (int) $detalle->cantidad_sistema)) {
                    throw ValidationException::withMessages(['lineas' => 'Solo una disminución contada puede registrarse como pérdida.']);
                }
                DB::table('inventario_fisico_detalles')->where('id', $detalle->id)->update(['cantidad_contada' => $cantidad, 'motivo' => $motivo !== '' ? $motivo : null, 'es_perdida' => $perdida]);
            }
            DB::table('inventarios_fisicos')->where('id', $id)->update(['revision' => $sesion->revision + 1, 'updated_at' => now()]);
            app(AuditLogger::class)->record('inventario_fisico.draft_updated', actor: $actor, entity: 'inventarios_fisicos', entityId: $id);
        });
    }

    public function confirmar(int $id, int $revision, User $actor): void
    {
        DB::transaction(function () use ($id, $revision, $actor): void {
            $sesion = $this->bloquearBorrador($id, $revision);
            $producto = DB::table('productos')->where('id', $sesion->producto_id)->lockForUpdate()->first();
            abort_unless($producto, 404);
            $detalles = DB::table('inventario_fisico_detalles')->where('inventario_fisico_id', $id)->whereNotNull('cantidad_contada')->orderBy('lote_id')->lockForUpdate()->get();
            if ($detalles->isEmpty()) {
                throw ValidationException::withMessages(['lineas' => 'Guarda al menos un conteo antes de confirmar.']);
            }
            foreach ($detalles as $detalle) {
                $key = ['lote_id' => $detalle->lote_id, 'establecimiento_id' => $sesion->establecimiento_id, 'ubicacion' => $sesion->ubicacion];
                $stock = DB::table('existencias')->where($key)->lockForUpdate()->first();
                $ultimo = DB::table('movimientos_stock')->where($key)->orderByDesc('id')->lockForUpdate()->value('id');
                if (! $stock || (int) $stock->cantidad !== (int) $detalle->cantidad_sistema || (int) $ultimo !== (int) $detalle->ultimo_movimiento_id) {
                    throw ValidationException::withMessages(['lineas' => 'El stock o sus movimientos cambiaron desde el inicio. Crea una nueva toma y vuelve a contar.']);
                }
                if ((int) $detalle->cantidad_contada !== (int) $detalle->cantidad_sistema && blank($detalle->motivo)) {
                    throw ValidationException::withMessages(['lineas' => 'Cada diferencia necesita un motivo.']);
                }
                if ($detalle->es_perdida && (int) $detalle->cantidad_contada >= (int) $detalle->cantidad_sistema) {
                    throw ValidationException::withMessages(['lineas' => 'Solo una disminución contada puede registrarse como pérdida.']);
                }
            }
            foreach ($detalles as $detalle) {
                $diferencia = (int) $detalle->cantidad_contada - (int) $detalle->cantidad_sistema;
                $resultado = $diferencia === 0 ? 'SIN_DIFERENCIA' : (($producto->controlado || ! $producto->activo) ? 'REQUIERE_REVISION' : 'AJUSTADO');
                DB::table('inventario_fisico_detalles')->where('id', $detalle->id)->update(['resultado' => $resultado]);
                if ($resultado !== 'AJUSTADO') {
                    continue;
                }
                $key = ['lote_id' => $detalle->lote_id, 'establecimiento_id' => $sesion->establecimiento_id, 'ubicacion' => $sesion->ubicacion];
                DB::table('existencias')->where($key)->update(['cantidad' => $detalle->cantidad_contada, 'updated_at' => now()]);
                $tipo = $detalle->es_perdida ? 'perdida_salida' : ($diferencia > 0 ? 'correccion_entrada' : 'correccion_salida');
                $movimiento = DB::table('movimientos_stock')->insertGetId([...$key, 'user_id' => $actor->id, 'tipo' => $tipo, 'cantidad' => abs($diferencia), 'referencia_tipo' => 'inventario_fisico_detalle', 'referencia_id' => $detalle->id, 'created_at' => now(), 'updated_at' => now()]);
                app(AuditLogger::class)->record('stock.corrected', details: ['cantidad_anterior' => (int) $detalle->cantidad_sistema, 'cantidad_corregida' => (int) $detalle->cantidad_contada, 'motivo' => $detalle->motivo, 'clasificacion' => $detalle->es_perdida ? 'perdida' : 'correccion', 'inventario_fisico_id' => $id], actor: $actor, entity: 'movimientos_stock', entityId: $movimiento);
            }
            DB::table('inventarios_fisicos')->where('id', $id)->update(['estado' => 'CONFIRMADO', 'confirmado_por' => $actor->id, 'confirmado_at' => now(), 'revision' => $sesion->revision + 1, 'updated_at' => now()]);
            app(AuditLogger::class)->record('inventario_fisico.confirmed', details: ['lineas_contadas' => $detalles->count()], actor: $actor, entity: 'inventarios_fisicos', entityId: $id);
        }, 3);
    }

    private function bloquearBorrador(int $id, int $revision): object
    {
        $sesion = DB::table('inventarios_fisicos')->where('id', $id)->lockForUpdate()->first();
        abort_unless($sesion, 404);
        if ($sesion->estado !== 'BORRADOR' || (int) $sesion->revision !== $revision) {
            throw ValidationException::withMessages(['revision' => 'La toma cambió o ya fue confirmada. Actualiza la página.']);
        }

        return $sesion;
    }
}
