<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CarroParoService
{
    public function crear(array $data, User $usuario): int
    {
        $this->autorizar($usuario);
        $data['tipo_carro'] ??= 'PARO';
        $data = Validator::make($data, [
            'tipo_carro' => ['required', 'in:PARO,TRATAMIENTO'],
            'nombre' => ['required', 'string', 'max:120'],
            'cantidad_actual' => ['required', 'integer', 'between:0,2147483647'],
            'cantidad_minima' => ['required', 'integer', 'between:0,2147483647'],
            'fecha_vencimiento' => ['required', 'date_format:Y-m-d'],
        ])->validate();

        return DB::transaction(function () use ($data, $usuario): int {
            $id = DB::table('insumos_carro_paro')->insertGetId($data);
            app(AuditLogger::class)->record('carro.insumo_creado', details: $data, actor: $usuario, entity: 'insumos_carro_paro', entityId: $id);
            $this->actualizarAlertas($id);

            return $id;
        }, 3);
    }

    public function reponer(int $id, int $cantidad, string $fechaVencimiento, User $usuario): void
    {
        $this->autorizar($usuario);
        Validator::make(['cantidad' => $cantidad, 'fecha_vencimiento' => $fechaVencimiento], [
            'cantidad' => ['required', 'integer', 'between:1,2147483647'],
            'fecha_vencimiento' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
        ])->validate();

        DB::transaction(function () use ($id, $cantidad, $fechaVencimiento, $usuario): void {
            $insumo = DB::table('insumos_carro_paro')->where('id', $id)->lockForUpdate()->first();
            if (! $insumo) {
                throw ValidationException::withMessages(['insumo' => 'El insumo no existe.']);
            }
            if ((int) $insumo->cantidad_actual > 0 && $insumo->fecha_vencimiento !== $fechaVencimiento) {
                throw ValidationException::withMessages(['fecha_vencimiento' => 'No se pueden mezclar vencimientos en el mismo registro mientras queden unidades.']);
            }
            if ((int) $insumo->cantidad_actual + $cantidad > 2147483647) {
                throw ValidationException::withMessages(['cantidad' => 'La cantidad supera el máximo permitido.']);
            }
            DB::table('insumos_carro_paro')->where('id', $id)->update(['cantidad_actual' => $insumo->cantidad_actual + $cantidad, 'fecha_vencimiento' => $fechaVencimiento]);
            app(AuditLogger::class)->record('carro.repuesto', details: ['cantidad' => $cantidad, 'cantidad_anterior' => $insumo->cantidad_actual, 'fecha_vencimiento' => $fechaVencimiento], actor: $usuario, entity: 'insumos_carro_paro', entityId: $id);
            $this->actualizarAlertas($id);
        }, 3);
    }

    public function actualizar(int $id, string $nombre, int $minimo, User $usuario): void
    {
        $this->autorizar($usuario);
        $data = Validator::make(['nombre' => trim($nombre), 'cantidad_minima' => $minimo], [
            'nombre' => ['required', 'string', 'max:120'],
            'cantidad_minima' => ['required', 'integer', 'between:0,2147483647'],
        ])->validate();
        DB::transaction(function () use ($id, $data, $usuario): void {
            $insumo = DB::table('insumos_carro_paro')->where('id', $id)->lockForUpdate()->first();
            if (! $insumo) {
                throw ValidationException::withMessages(['insumo' => 'El insumo no existe.']);
            }
            DB::table('insumos_carro_paro')->where('id', $id)->update($data);
            app(AuditLogger::class)->record('carro.insumo_actualizado', details: ['anterior' => ['nombre' => $insumo->nombre, 'cantidad_minima' => $insumo->cantidad_minima], 'nuevo' => $data], actor: $usuario, entity: 'insumos_carro_paro', entityId: $id);
            $this->actualizarAlertas($id);
        }, 3);
    }

    public function revisarAlertas(): void
    {
        DB::table('insumos_carro_paro')->orderBy('id')->pluck('id')->each(fn ($id) => $this->actualizarAlertas((int) $id));
    }

    public function ajustar(int $id, int $cantidadActual, string $motivo, User $usuario): void
    {
        $this->autorizar($usuario);
        $motivo = trim($motivo);
        Validator::make(['cantidad_actual' => $cantidadActual, 'motivo' => $motivo], [
            'cantidad_actual' => ['required', 'integer', 'between:0,2147483647'],
            'motivo' => ['required', 'string', 'max:255'],
        ])->validate();
        DB::transaction(function () use ($id, $cantidadActual, $motivo, $usuario): void {
            $insumo = DB::table('insumos_carro_paro')->where('id', $id)->lockForUpdate()->first();
            if (! $insumo) {
                throw ValidationException::withMessages(['insumo' => 'El insumo no existe.']);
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
            $insumo = DB::table('insumos_carro_paro')->where('id', $id)->lockForUpdate()->first();
            if (! $insumo) {
                return;
            }
            $mensajeVencimiento = $insumo->fecha_vencimiento < today()->toDateString()
                ? "Insumo vencido el {$insumo->fecha_vencimiento}; no usar."
                : "Insumo próximo a vencer el {$insumo->fecha_vencimiento}; verificar antes de usar.";
            $conditions = [
                'CARRO_STOCK' => [$insumo->cantidad_actual < $insumo->cantidad_minima, "Insumo bajo el mínimo: {$insumo->cantidad_actual} disponibles, mínimo {$insumo->cantidad_minima}."],
                'CARRO_VENCIMIENTO' => [$insumo->cantidad_actual > 0 && $insumo->fecha_vencimiento <= today()->addDays(30)->toDateString(), $mensajeVencimiento],
            ];
            foreach ($conditions as $tipo => [$vigente, $mensaje]) {
                $condition = DB::table('carro_alerta_condiciones')->where('insumo_id', $id)->where('tipo', $tipo)->first();
                if ($vigente && ! $condition?->vigente) {
                    $alertId = DB::table('alertas')->insertGetId(['tipo' => $tipo, 'insumo_id' => $id, 'mensaje' => $mensaje, 'estado' => 'ACTIVA', 'fecha_generacion' => now()]);
                    DB::table('carro_alerta_condiciones')->updateOrInsert(['insumo_id' => $id, 'tipo' => $tipo], ['alerta_id' => $alertId, 'vigente' => true]);
                } elseif ($vigente && $condition?->vigente) {
                    DB::table('alertas')->where('id', $condition->alerta_id)->where('estado', 'ACTIVA')->update(['mensaje' => $mensaje]);
                } elseif (! $vigente && $condition?->vigente) {
                    DB::table('alertas')->where('id', $condition->alerta_id)->where('estado', 'ACTIVA')->update(['estado' => 'SUPERADA']);
                    DB::table('carro_alerta_condiciones')->where('id', $condition->id)->update(['vigente' => false]);
                }
            }
        }, 3);
    }

    private function autorizar(User $usuario): void
    {
        if (! $usuario->is_active || $usuario->role !== UserRole::TecnicoFarmacia || ! $usuario->hasPermission('carro.gestionar')) {
            abort(403);
        }
    }
}
