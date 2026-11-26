<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CarroParoService
{
    public function crear(array $data, User $usuario): int
    {
        $this->autorizar($usuario);
        $data = Validator::make($data, [
            'tipo_carro' => ['required', 'in:PARO,TRATAMIENTO'],
            'solicitud_id' => ['required', 'uuid'],
            'producto_id' => ['required', 'integer', 'min:1'],
            'establecimiento_id' => ['required', 'integer', 'min:1'],
            'ubicacion' => ['required', 'in:BODEGA,VITRINA'],
            'cantidad' => ['required', 'integer', 'between:1,2147483647'],
            'cantidad_minima' => ['required', 'integer', 'between:0,2147483647'],
        ])->validate();
        $huella = hash('sha256', json_encode([$data['tipo_carro'], (int) $data['producto_id'], (int) $data['establecimiento_id'], $data['ubicacion'], (int) $data['cantidad'], (int) $data['cantidad_minima']], JSON_THROW_ON_ERROR));
        try {
            return DB::transaction(function () use ($data, $usuario, $huella): int {
                $actor = User::query()->whereKey($usuario->id)->lockForUpdate()->first();
                if (! $actor) {
                    abort(403);
                }
                $this->autorizar($actor);
                $anterior = DB::table('traspasos_carro')->where('solicitud_id', $data['solicitud_id'])->first();
                if ($anterior) {
                    if ((int) $anterior->user_id !== (int) $actor->id || ! hash_equals($anterior->huella, $huella)) {
                        throw ValidationException::withMessages(['solicitud_id' => 'La solicitud ya se utilizó con otros datos.']);
                    }

                    return (int) $anterior->id;
                }
                $producto = DB::table('productos')->where('id', $data['producto_id'])->lockForUpdate()->first();
                if (! $producto || ! $producto->activo || $producto->controlado || ! DB::table('establecimientos')->where('id', $data['establecimiento_id'])->exists()) {
                    throw ValidationException::withMessages(['producto_id' => 'Selecciona un producto activo no controlado y un establecimiento válido. Los controlados requieren autorización y no pueden trasladarse por este flujo.']);
                }
                $stock = DB::table('existencias')->join('lotes', 'lotes.id', '=', 'existencias.lote_id')
                    ->where('lotes.producto_id', $producto->id)->where('existencias.establecimiento_id', $data['establecimiento_id'])
                    ->where('existencias.ubicacion', $data['ubicacion'])->where('existencias.cantidad', '>', 0)
                    ->where('lotes.fecha_vencimiento', '>=', today()->toDateString())
                    ->orderBy('lotes.id')->lockForUpdate()->get(['lotes.id', 'lotes.fecha_vencimiento', 'existencias.cantidad'])->all();
                usort($stock, fn ($a, $b) => [$a->fecha_vencimiento, $a->id] <=> [$b->fecha_vencimiento, $b->id]);
                $restante = (int) $data['cantidad'];
                $asignaciones = [];
                foreach ($stock as $lote) {
                    $cantidad = min($restante, (int) $lote->cantidad);
                    if ($cantidad > 0) {
                        $asignaciones[] = [$lote, $cantidad];
                        $restante -= $cantidad;
                    }
                    if ($restante === 0) {
                        break;
                    }
                }
                if ($restante > 0) {
                    throw ValidationException::withMessages(['cantidad' => 'No hay stock vigente suficiente en la ubicación seleccionada.']);
                }
                $id = DB::table('traspasos_carro')->insertGetId(['solicitud_id' => $data['solicitud_id'], 'huella' => $huella, 'user_id' => $actor->id, 'created_at' => now()]);
                $grupoKey = ['tipo_carro' => $data['tipo_carro'], 'producto_id' => $producto->id, 'establecimiento_id' => $data['establecimiento_id']];
                $grupo = DB::table('carro_grupos')->where($grupoKey)->lockForUpdate()->first();
                $grupoId = $grupo?->id ?? DB::table('carro_grupos')->insertGetId([...$grupoKey, 'cantidad_minima' => (int) $data['cantidad_minima']]);
                $insumosActualizados = [];
                foreach ($asignaciones as [$lote, $cantidad]) {
                    $identidad = ['tipo_carro' => $data['tipo_carro'], 'producto_id' => $producto->id, 'lote_id' => $lote->id, 'establecimiento_id' => $data['establecimiento_id']];
                    $insumo = DB::table('insumos_carro_paro')->where($identidad)->lockForUpdate()->first();
                    if ($insumo && (int) $insumo->cantidad_actual + $cantidad > 2147483647) {
                        throw ValidationException::withMessages(['cantidad' => 'La cantidad del lote en el carro supera el máximo permitido.']);
                    }
                    if ($insumo) {
                        $insumoId = $insumo->id;
                        DB::table('insumos_carro_paro')->where('id', $insumoId)->increment('cantidad_actual', $cantidad);
                    } else {
                        $insumoId = DB::table('insumos_carro_paro')->insertGetId([...$identidad, 'grupo_id' => $grupoId, 'nombre' => mb_substr($producto->nombre, 0, 120), 'cantidad_actual' => $cantidad, 'cantidad_minima' => 0, 'fecha_vencimiento' => $lote->fecha_vencimiento]);
                    }
                    $key = ['lote_id' => $lote->id, 'establecimiento_id' => $data['establecimiento_id'], 'ubicacion' => $data['ubicacion']];
                    DB::table('existencias')->where($key)->decrement('cantidad', $cantidad, ['updated_at' => now()]);
                    $movimiento = DB::table('movimientos_stock')->insertGetId([...$key, 'user_id' => $actor->id, 'tipo' => 'carro_salida', 'cantidad' => $cantidad, 'referencia_tipo' => 'insumos_carro_paro', 'referencia_id' => $insumoId, 'created_at' => now(), 'updated_at' => now()]);
                    app(AuditLogger::class)->record('carro.traspasado', details: ['traspaso_id' => $id, 'insumo_id' => $insumoId, 'cantidad' => $cantidad], actor: $actor, entity: 'movimientos_stock', entityId: $movimiento);
                    $insumosActualizados[] = $insumoId;
                }
                foreach ($insumosActualizados as $insumoId) {
                    $this->actualizarAlertas($insumoId);
                }

                return $id;
            }, 3);
        } catch (QueryException $exception) {
            if (DB::table('traspasos_carro')->where('solicitud_id', $data['solicitud_id'])->exists()) {
                throw ValidationException::withMessages(['solicitud_id' => 'La solicitud ya se procesó; actualiza la página.']);
            }
            throw $exception;
        }
    }

    public function reponer(int $id, int $cantidad, string $fechaVencimiento, User $usuario): void
    {
        $this->autorizar($usuario);
        throw ValidationException::withMessages(['insumo' => 'La reposición manual está deshabilitada. Traslada un producto desde inventario para mantener la trazabilidad por lote.']);
    }

    public function actualizar(int $id, string $nombre, int $minimo, User $usuario): void
    {
        $this->autorizar($usuario);
        $data = Validator::make(['nombre' => trim($nombre), 'cantidad_minima' => $minimo], [
            'nombre' => ['required', 'string', 'max:120'],
            'cantidad_minima' => ['required', 'integer', 'between:0,2147483647'],
        ])->validate();
        DB::transaction(function () use ($id, $data, $usuario): void {
            $insumo = $this->bloquearInsumo($id);
            if (! $insumo) {
                throw ValidationException::withMessages(['insumo' => 'El insumo no existe.']);
            }
            $anteriorMinimo = $insumo->grupo_id ? DB::table('carro_grupos')->where('id', $insumo->grupo_id)->lockForUpdate()->value('cantidad_minima') : $insumo->cantidad_minima;
            if ($insumo->grupo_id) {
                DB::table('carro_grupos')->where('id', $insumo->grupo_id)->update(['cantidad_minima' => $data['cantidad_minima']]);
                DB::table('insumos_carro_paro')->where('id', $id)->update(['nombre' => $data['nombre']]);
            } else {
                DB::table('insumos_carro_paro')->where('id', $id)->update($data);
            }
            app(AuditLogger::class)->record('carro.insumo_actualizado', details: ['anterior' => ['nombre' => $insumo->nombre, 'cantidad_minima' => $anteriorMinimo], 'nuevo' => $data], actor: $usuario, entity: 'insumos_carro_paro', entityId: $id);
            $this->actualizarAlertas($id);
        }, 3);
    }

    public function revisarAlertas(): void
    {
        DB::table('insumos_carro_paro')->orderBy('id')->pluck('id')->each(fn ($id) => $this->actualizarAlertas((int) $id));
    }

    public function ajustar(int $id, int $cantidadActual, string $motivo, User $usuario, int $cantidadAnterior): void
    {
        $this->autorizar($usuario);
        $motivo = trim($motivo);
        Validator::make(['cantidad_actual' => $cantidadActual, 'motivo' => $motivo], [
            'cantidad_actual' => ['required', 'integer', 'between:0,2147483647'],
            'motivo' => ['required', 'string', 'max:255'],
        ])->validate();
        DB::transaction(function () use ($id, $cantidadActual, $cantidadAnterior, $motivo, $usuario): void {
            $insumo = $this->bloquearInsumo($id);
            if (! $insumo) {
                throw ValidationException::withMessages(['insumo' => 'El insumo no existe.']);
            }
            if ((int) $insumo->cantidad_actual !== $cantidadAnterior) {
                throw ValidationException::withMessages(['cantidad_actual' => 'La cantidad cambió desde que abriste el formulario. Actualiza la página y revisa el stock.']);
            }
            if ($cantidadActual >= $insumo->cantidad_actual) {
                throw ValidationException::withMessages(['cantidad_actual' => 'La cantidad debe ser menor a la actual; usa reposición para ingresar unidades.']);
            }
            DB::table('insumos_carro_paro')->where('id', $id)->update(['cantidad_actual' => $cantidadActual]);
            app(AuditLogger::class)->record('carro.insumo_ajustado', details: ['cantidad_anterior' => $insumo->cantidad_actual, 'cantidad_actual' => $cantidadActual, 'motivo' => trim($motivo)], actor: $usuario, entity: 'insumos_carro_paro', entityId: $id);
            $this->actualizarAlertas($id);
        }, 3);
    }

    public function actualizarAlertas(int $id): void
    {
        DB::transaction(function () use ($id): void {
            $insumo = $this->bloquearInsumo($id);
            if (! $insumo) {
                return;
            }
            $mensajeVencimiento = $insumo->fecha_vencimiento < today()->toDateString()
                ? "Insumo vencido el {$insumo->fecha_vencimiento}; no usar."
                : "Insumo próximo a vencer el {$insumo->fecha_vencimiento}; verificar antes de usar.";
            $contexto = ['producto_id' => $insumo->producto_id, 'establecimiento_id' => $insumo->establecimiento_id];
            if ($insumo->grupo_id) {
                $grupo = DB::table('carro_grupos')->where('id', $insumo->grupo_id)->lockForUpdate()->first();
                $lotes = DB::table('insumos_carro_paro')->where('grupo_id', $insumo->grupo_id)->orderBy('id')->lockForUpdate()->get(['id', 'cantidad_actual', 'fecha_vencimiento']);
                $ancla = (int) $lotes->first()->id;
                $disponible = (int) $lotes->filter(fn ($lote) => $lote->fecha_vencimiento >= today()->toDateString())->sum('cantidad_actual');
                $this->actualizarCondicion($ancla, 'CARRO_STOCK', $disponible < $grupo->cantidad_minima, "Producto bajo el mínimo del carro: {$disponible} disponibles, mínimo {$grupo->cantidad_minima}.", $contexto);
            } else {
                $this->actualizarCondicion($id, 'CARRO_STOCK', $insumo->cantidad_actual < $insumo->cantidad_minima, "Insumo bajo el mínimo: {$insumo->cantidad_actual} disponibles, mínimo {$insumo->cantidad_minima}.", $contexto);
            }
            $this->actualizarCondicion($id, 'CARRO_VENCIMIENTO', $insumo->cantidad_actual > 0 && $insumo->fecha_vencimiento <= today()->addDays(30)->toDateString(), $mensajeVencimiento, [...$contexto, 'lote_id' => $insumo->lote_id]);
        }, 3);
    }

    private function actualizarCondicion(int $id, string $tipo, bool $vigente, string $mensaje, array $contexto): void
    {
        $condition = DB::table('carro_alerta_condiciones')->where('insumo_id', $id)->where('tipo', $tipo)->lockForUpdate()->first();
        if ($vigente && ! $condition?->vigente) {
            $alertId = DB::table('alertas')->insertGetId([...$contexto, 'tipo' => $tipo, 'insumo_id' => $id, 'mensaje' => $mensaje, 'estado' => 'ACTIVA', 'fecha_generacion' => now()]);
            DB::table('carro_alerta_condiciones')->updateOrInsert(['insumo_id' => $id, 'tipo' => $tipo], ['alerta_id' => $alertId, 'vigente' => true]);
        } elseif ($vigente && $condition?->vigente) {
            DB::table('alertas')->where('id', $condition->alerta_id)->where('estado', 'ACTIVA')->update(['mensaje' => $mensaje, ...$contexto]);
        } elseif (! $vigente && $condition?->vigente) {
            DB::table('alertas')->where('id', $condition->alerta_id)->where('estado', 'ACTIVA')->update(['estado' => 'SUPERADA']);
            DB::table('carro_alerta_condiciones')->where('id', $condition->id)->update(['vigente' => false]);
        }
    }

    private function bloquearInsumo(int $id): ?object
    {
        $referencia = DB::table('insumos_carro_paro')->where('id', $id)->first(['grupo_id']);
        if ($referencia?->grupo_id) {
            DB::table('carro_grupos')->where('id', $referencia->grupo_id)->lockForUpdate()->first();
        }

        return DB::table('insumos_carro_paro')->where('id', $id)->lockForUpdate()->first();
    }

    private function autorizar(User $usuario): void
    {
        if (! $usuario->is_active || $usuario->role !== UserRole::TecnicoFarmacia || ! $usuario->hasPermission('carro.gestionar')) {
            abort(403);
        }
    }
}
