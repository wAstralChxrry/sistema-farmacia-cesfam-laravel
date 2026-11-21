<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventarioService
{
    /** Devuelve el lote vigente con stock que vence primero en la ubicación indicada. */
    public function proponerLote(int $producto, int $establecimiento, string $ubicacion): ?object
    {
        if (! in_array($ubicacion, ['BODEGA', 'VITRINA'], true)) {
            throw ValidationException::withMessages(['ubicacion' => 'Selecciona una ubicación válida.']);
        }

        return DB::table('lotes')->join('existencias', 'existencias.lote_id', '=', 'lotes.id')
            ->join('productos', 'productos.id', '=', 'lotes.producto_id')->where('productos.activo', true)
            ->where('lotes.producto_id', $producto)->where('existencias.establecimiento_id', $establecimiento)
            ->where('existencias.ubicacion', $ubicacion)->where('existencias.cantidad', '>', 0)
            ->whereDate('lotes.fecha_vencimiento', '>=', today()->toDateString())
            ->orderBy('lotes.fecha_vencimiento')->orderBy('lotes.id')
            ->select('lotes.id', 'lotes.numero_lote', 'lotes.fecha_vencimiento', 'existencias.cantidad')->first();
    }

    /** Mueve stock entre ubicaciones y guarda ambos movimientos en una sola transacción. */
    public function traspasar(int $lote, int $establecimiento, int $cantidad, User $usuario): void
    {
        if ($cantidad < 1 || $cantidad > 4294967295) {
            throw ValidationException::withMessages(['cantidad' => 'Ingresa una cantidad entera mayor que cero.']);
        }

        DB::transaction(function () use ($lote, $establecimiento, $cantidad, $usuario): void {
            $productoId = DB::table('lotes')->where('id', $lote)->value('producto_id');
            if ($productoId === null) {
                throw ValidationException::withMessages(['lote' => 'El lote no existe.']);
            }
            // Registrar, corregir y traspasar bloquean primero el producto para evitar cambios simultáneos.
            $producto = DB::table('productos')->where('id', $productoId)->lockForUpdate()->first();
            if (! $producto || ! $producto->activo) {
                throw ValidationException::withMessages(['lote' => 'El producto está inactivo y no admite traspasos nuevos.']);
            }
            $batch = DB::table('lotes')->where('id', $lote)->first();
            if ($batch->fecha_vencimiento < today()->toDateString()) {
                throw ValidationException::withMessages(['lote' => 'No se puede traspasar un lote vencido.']);
            }
            $key = ['lote_id' => $lote, 'establecimiento_id' => $establecimiento];
            $source = DB::table('existencias')->where($key)->where('ubicacion', 'BODEGA')->lockForUpdate()->first();
            $destination = DB::table('existencias')->where($key)->where('ubicacion', 'VITRINA')->lockForUpdate()->first();
            if (! $source || $source->cantidad < $cantidad) {
                throw ValidationException::withMessages(['cantidad' => 'No hay stock suficiente en bodega.']);
            }
            if (($destination->cantidad ?? 0) + $cantidad > 4294967295) {
                throw ValidationException::withMessages(['cantidad' => 'La cantidad excede la capacidad de la vitrina.']);
            }
            DB::table('existencias')->where($key)->where('ubicacion', 'BODEGA')->update(['cantidad' => $source->cantidad - $cantidad, 'updated_at' => now()]);
            if ($destination) {
                DB::table('existencias')->where($key)->where('ubicacion', 'VITRINA')->update(['cantidad' => $destination->cantidad + $cantidad, 'updated_at' => now()]);
            } else {
                DB::table('existencias')->insert([...$key, 'ubicacion' => 'VITRINA', 'cantidad' => $cantidad, 'created_at' => now(), 'updated_at' => now()]);
            }
            $salida = DB::table('movimientos_stock')->insertGetId([...$key, 'user_id' => $usuario->id, 'ubicacion' => 'BODEGA', 'tipo' => 'traspaso_salida', 'cantidad' => $cantidad, 'created_at' => now(), 'updated_at' => now()]);
            $entrada = DB::table('movimientos_stock')->insertGetId([...$key, 'user_id' => $usuario->id, 'ubicacion' => 'VITRINA', 'tipo' => 'traspaso_entrada', 'cantidad' => $cantidad, 'referencia_tipo' => 'movimientos_stock', 'referencia_id' => $salida, 'created_at' => now(), 'updated_at' => now()]);
            app(AuditLogger::class)->record('stock.transferred', details: ['salida_id' => $salida, 'entrada_id' => $entrada, 'cantidad' => $cantidad], actor: $usuario, entity: 'movimientos_stock', entityId: $salida);
        });
    }
}
