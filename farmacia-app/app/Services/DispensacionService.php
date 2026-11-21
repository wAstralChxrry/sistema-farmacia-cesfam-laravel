<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use App\Rules\ChileanRut;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class DispensacionService
{
    /** Registra una solicitud sin repetir descuentos si se vuelve a enviar el mismo identificador. */
    public function registrar(array $datos, User $actor): int
    {
        if (! $actor->is_active || ! in_array($actor->role, [UserRole::Vendedor, UserRole::TecnicoFarmacia, UserRole::QuimicoFarmaceutico], true) || ! $actor->hasPermission('dispensacion.gestionar')) {
            abort(403);
        }

        if (isset($datos['tercero']) && is_array($datos['tercero'])) {
            foreach (['rut', 'nombre', 'relacion'] as $campo) {
                if (isset($datos['tercero'][$campo]) && is_string($datos['tercero'][$campo])) {
                    $datos['tercero'][$campo] = trim($datos['tercero'][$campo]);
                }
            }
        }

        $data = Validator::make($datos, [
            'solicitud_id' => ['required', 'uuid'],
            'paciente_id' => ['required', 'integer', 'min:1'],
            'receta_id' => ['required', 'integer', 'min:1'],
            'establecimiento_id' => ['required', 'integer', 'min:1'],
            'lineas' => ['required', 'array', 'min:1', 'max:50'],
            'lineas.*.producto_id' => ['required', 'integer', 'min:1', 'distinct'],
            'lineas.*.programa_id' => ['required', 'integer', 'min:1'],
            'lineas.*.cantidad' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'justificacion_cuota' => ['nullable', 'string', 'max:255'],
            'tercero' => ['nullable', 'array'],
            'tercero.rut' => ['required_with:tercero', 'string', 'max:12', new ChileanRut],
            'tercero.nombre' => ['required_with:tercero', 'string', 'max:100'],
            'tercero.relacion' => ['required_with:tercero', 'string', 'max:40'],
            'tercero.documento' => ['nullable', 'file', 'mimes:pdf,png', 'extensions:pdf,png', 'max:5120'],
        ])->validate();

        $thirdParty = $data['tercero'] ?? null;
        if ($thirdParty && $actor->role !== UserRole::TecnicoFarmacia) {
            abort(403);
        }
        $document = $thirdParty['documento'] ?? null;

        $data['lineas'] = array_map(fn ($linea) => [
            'producto_id' => (int) $linea['producto_id'],
            'programa_id' => (int) $linea['programa_id'],
            'cantidad' => (int) $linea['cantidad'],
        ], $data['lineas']);
        usort($data['lineas'], fn ($a, $b) => $a['producto_id'] <=> $b['producto_id']);
        $fingerprintData = [
            'paciente_id' => (int) $data['paciente_id'],
            'receta_id' => (int) $data['receta_id'],
            'establecimiento_id' => (int) $data['establecimiento_id'],
            'lineas' => $data['lineas'],
            'justificacion_cuota' => trim($data['justificacion_cuota'] ?? ''),
        ];
        if ($thirdParty) {
            $fingerprintData['tercero'] = [ChileanRut::normalize($thirdParty['rut']), trim($thirdParty['nombre']), trim($thirdParty['relacion']), $document ? hash_file('sha256', $document->getRealPath()) : null];
        }
        $fingerprint = hash('sha256', json_encode($fingerprintData, JSON_THROW_ON_ERROR));

        $documentPath = null;
        $documentDisk = RespaldoTerceroService::disco();
        try {
            if ($document) {
                $documentPath = $document->store('terceros-respaldos', $documentDisk);
                if (! $documentPath) {
                    throw ValidationException::withMessages(['tercero.documento' => 'No se pudo guardar el documento. Inténtalo nuevamente.']);
                }
            }
            $id = DB::transaction(function () use ($data, $actor, $fingerprint, $thirdParty, $documentPath, $documentDisk): int {
                // Orden común: usuario, productos, cuotas y existencias.
                $actor = User::query()->whereKey($actor->id)->lockForUpdate()->first();
                if (! $actor || ! $actor->is_active || ! in_array($actor->role, [UserRole::Vendedor, UserRole::TecnicoFarmacia, UserRole::QuimicoFarmaceutico], true) || ! $actor->hasPermission('dispensacion.gestionar')) {
                    abort(403);
                }
                if ($thirdParty && $actor->role !== UserRole::TecnicoFarmacia) {
                    abort(403);
                }
                $existing = DB::table('dispensaciones')->where('solicitud_id', $data['solicitud_id'])->first();
                if ($existing) {
                    return $this->repeticion($existing, $actor, $fingerprint);
                }

                if (! DB::table('establecimientos')->where('id', $data['establecimiento_id'])->exists() || ! DB::table('pacientes')->where('id', $data['paciente_id'])->exists()) {
                    throw ValidationException::withMessages(['paciente_id' => 'Selecciona un paciente y establecimiento válidos.']);
                }
                $recipe = DB::table('recetas')->where('id', $data['receta_id'])->where('paciente_id', $data['paciente_id'])->lockForUpdate()->first();
                if (! $recipe || $recipe->fecha_emision > today()->toDateString() || $recipe->vigente_hasta < today()->toDateString()) {
                    throw ValidationException::withMessages(['receta_id' => 'Selecciona una receta vigente del paciente.']);
                }
                if ($thirdParty && $recipe->tipo === 'RETENCION' && ! $documentPath) {
                    throw ValidationException::withMessages(['tercero.documento' => 'Adjunta el respaldo para una receta de retención.']);
                }
                $productIds = array_column($data['lineas'], 'producto_id');
                $prescritos = DB::table('receta_productos')->where('receta_id', $recipe->id)->pluck('producto_id')->map(fn ($id) => (int) $id)->all();
                if (! $prescritos || array_diff($productIds, $prescritos)) {
                    throw ValidationException::withMessages(['receta_id' => 'La receta no incluye todos los medicamentos seleccionados. Solicita a un técnico o químico registrar su detalle.']);
                }
                $products = DB::table('productos')->whereIn('id', $productIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                if ($products->count() !== count($productIds)) {
                    throw ValidationException::withMessages(['lineas' => 'Selecciona productos válidos.']);
                }

                $pending = $recipe->tipo === 'RETENCION';
                $allocations = [];
                $quotas = [];
                foreach ($data['lineas'] as $line) {
                    $product = $products[$line['producto_id']];
                    if (! $product->activo) {
                        throw ValidationException::withMessages(['lineas' => 'El producto seleccionado está desactivado.']);
                    }
                    if ($actor->role === UserRole::Vendedor && ($product->controlado || $recipe->tipo === 'RETENCION')) {
                        throw ValidationException::withMessages(['lineas' => 'Este tipo de dispensación requiere un técnico o químico farmacéutico.']);
                    }
                    $pending = $pending || (bool) $product->controlado;
                    $programCode = DB::table('programas_salud')->where('id', $line['programa_id'])->value('codigo');
                    if (! is_string($programCode) || ! in_array($programCode, config('dispensacion.programas_gratuidad', []), true)) {
                        throw ValidationException::withMessages(['lineas' => 'El programa no está configurado para dispensación gratuita.']);
                    }
                    $quota = DB::table('cuotas_paciente')->where('paciente_id', $data['paciente_id'])->where('programa_id', $line['programa_id'])
                        ->where('producto_id', $line['producto_id'])->where('periodo', now()->format('Y-m'))->lockForUpdate()->first();
                    if (! $quota || $quota->cantidad_mensual < 0 || $quota->cantidad_usada < 0) {
                        throw ValidationException::withMessages(['lineas' => 'No existe una cuota válida para el producto y programa en el período actual.']);
                    }
                    if ($line['cantidad'] > $quota->cantidad_mensual - $quota->cantidad_usada) {
                        if (trim($data['justificacion_cuota'] ?? '') === '') {
                            throw ValidationException::withMessages(['justificacion_cuota' => 'Debes justificar la cantidad que supera la cuota.']);
                        }
                        $pending = true;
                    }
                    $quotas[] = ['id' => $quota->id, 'cantidad' => $line['cantidad']];
                    $stock = DB::table('existencias')->join('lotes', 'lotes.id', '=', 'existencias.lote_id')
                        ->where('lotes.producto_id', $line['producto_id'])->where('existencias.establecimiento_id', $data['establecimiento_id'])
                        ->where('lotes.fecha_vencimiento', '>=', today()->toDateString())->where('existencias.cantidad', '>', 0)
                        ->orderBy('lotes.id')->orderBy('existencias.ubicacion')->lockForUpdate()
                        ->select('existencias.lote_id', 'existencias.ubicacion', 'existencias.cantidad', 'lotes.fecha_vencimiento')->get()->all();
                    usort($stock, fn ($a, $b) => [$a->fecha_vencimiento, $a->lote_id, $a->ubicacion === 'VITRINA' ? 0 : 1] <=> [$b->fecha_vencimiento, $b->lote_id, $b->ubicacion === 'VITRINA' ? 0 : 1]);
                    $remaining = $line['cantidad'];
                    foreach ($stock as $entry) {
                        $amount = min($remaining, (int) $entry->cantidad);
                        if ($amount > 0) {
                            $allocations[] = ['lote_id' => $entry->lote_id, 'ubicacion' => $entry->ubicacion, 'cantidad' => $amount, 'programa_id' => $line['programa_id']];
                            $remaining -= $amount;
                        }
                        if ($remaining === 0) {
                            break;
                        }
                    }
                    if ($remaining !== 0) {
                        throw ValidationException::withMessages(['lineas' => 'No hay suficiente stock vigente para completar la dispensación.']);
                    }
                }

                $id = DB::table('dispensaciones')->insertGetId([
                    'paciente_id' => $data['paciente_id'], 'receta_id' => $data['receta_id'], 'establecimiento_id' => $data['establecimiento_id'],
                    'usuario_id' => $actor->id, 'solicitud_id' => $data['solicitud_id'], 'solicitud_huella' => $fingerprint,
                    'estado' => $pending ? 'PENDIENTE_AUTORIZACION' : 'CONFIRMADA',
                    'numero_comprobante' => null,
                    'justificacion_cuota' => trim($data['justificacion_cuota'] ?? '') ?: null, 'total' => 0, 'fecha_hora' => now(),
                ]);

                if ($thirdParty) {
                    DB::table('terceros_retiro')->insert(['dispensacion_id' => $id, 'rut' => ChileanRut::normalize($thirdParty['rut']), 'nombre' => trim($thirdParty['nombre']), 'relacion' => trim($thirdParty['relacion']), 'documento_ruta' => $documentPath, 'documento_disco' => $documentDisk]);
                    app(AuditLogger::class)->record('tercero.registrado', actor: $actor, entity: 'dispensaciones', entityId: $id);
                }

                foreach ($allocations as $item) {
                    DB::table('dispensacion_detalle')->insert(['dispensacion_id' => $id, 'lote_id' => $item['lote_id'], 'programa_id' => $item['programa_id'], 'cantidad' => $item['cantidad'], 'valor_unitario' => 0]);
                    if (! $pending) {
                        $this->descontar($item, (int) $data['establecimiento_id'], $actor, $id);
                    }
                }
                if (! $pending) {
                    foreach ($quotas as $quota) {
                        DB::table('cuotas_paciente')->where('id', $quota['id'])->increment('cantidad_usada', $quota['cantidad']);
                    }
                }
                app(AuditLogger::class)->record('dispensacion.registrada', details: ['estado' => $pending ? 'PENDIENTE_AUTORIZACION' : 'CONFIRMADA'], actor: $actor, entity: 'dispensaciones', entityId: $id);

                return $id;
            }, 3);
            if ($documentPath && DB::table('terceros_retiro')->where('dispensacion_id', $id)->value('documento_ruta') !== $documentPath) {
                Storage::disk($documentDisk)->delete($documentPath);
            }

            return $id;
        } catch (QueryException $e) {
            if ($documentPath) {
                Storage::disk($documentDisk)->delete($documentPath);
            }
            $existing = DB::table('dispensaciones')->where('solicitud_id', $data['solicitud_id'])->first();
            if ($existing) {
                return $this->repeticion($existing, $actor, $fingerprint);
            }
            throw $e;
        } catch (\Throwable $e) {
            if ($documentPath) {
                Storage::disk($documentDisk)->delete($documentPath);
            }
            throw $e;
        }
    }

    private function repeticion(object $existing, User $actor, string $fingerprint): int
    {
        if ((int) $existing->usuario_id !== (int) $actor->id || ! hash_equals((string) $existing->solicitud_huella, $fingerprint)) {
            throw ValidationException::withMessages(['solicitud_id' => 'Esta solicitud ya fue utilizada con otros datos.']);
        }

        return (int) $existing->id;
    }

    private function descontar(array $item, int $site, User $actor, int $id): void
    {
        $key = ['lote_id' => $item['lote_id'], 'establecimiento_id' => $site];
        $amount = $item['cantidad'];
        if ($item['ubicacion'] === 'BODEGA') {
            DB::table('existencias')->where($key)->where('ubicacion', 'BODEGA')->decrement('cantidad', $amount, ['updated_at' => now()]);
            $vitrina = DB::table('existencias')->where($key)->where('ubicacion', 'VITRINA')->first();
            if (! $vitrina) {
                DB::table('existencias')->insert([...$key, 'ubicacion' => 'VITRINA', 'cantidad' => 0, 'created_at' => now(), 'updated_at' => now()]);
            }
            $this->movimiento($key, $actor, $id, 'BODEGA', 'traspaso_salida', $amount);
            $this->movimiento($key, $actor, $id, 'VITRINA', 'traspaso_entrada', $amount);
        } else {
            DB::table('existencias')->where($key)->where('ubicacion', 'VITRINA')->decrement('cantidad', $amount, ['updated_at' => now()]);
        }
        $this->movimiento($key, $actor, $id, 'VITRINA', 'dispensacion_salida', $amount);
    }

    private function movimiento(array $key, User $actor, int $id, string $ubicacion, string $tipo, int $cantidad): void
    {
        DB::table('movimientos_stock')->insert([...$key, 'user_id' => $actor->id, 'ubicacion' => $ubicacion, 'tipo' => $tipo, 'cantidad' => $cantidad, 'referencia_tipo' => 'dispensaciones', 'referencia_id' => $id, 'created_at' => now(), 'updated_at' => now()]);
    }
}
