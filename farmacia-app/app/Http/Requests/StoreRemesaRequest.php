<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreRemesaRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'guia_despacho' => ['required', 'string', 'max:30', Rule::unique('remesas', 'guia_despacho')],
            'establecimiento_id' => ['required', 'integer', Rule::exists('establecimientos', 'id')],
            'fecha_recepcion' => ['required', 'date_format:Y-m-d'],
            'detalles' => ['required', 'array', 'min:1', 'max:100'],
            'detalles.*.producto_id' => ['required', 'integer', Rule::exists('productos', 'id')],
            'detalles.*.numero_lote' => ['required', 'string', 'max:100'],
            'detalles.*.fecha_vencimiento' => ['required', 'date_format:Y-m-d'],
            'detalles.*.cantidad_despachada' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'detalles.*.cantidad_recibida' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'detalles.*.observacion' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            $detalles = $this->input('detalles', []);
            if (! is_array($detalles)) {
                return;
            }
            foreach ($detalles as $index => $detalle) {
                if (! is_array($detalle) || $validator->errors()->has("detalles.$index.cantidad_despachada") || $validator->errors()->has("detalles.$index.cantidad_recibida")) {
                    continue;
                }
                $observacion = $detalle['observacion'] ?? null;
                if ((int) ($detalle['cantidad_despachada'] ?? 0) !== (int) ($detalle['cantidad_recibida'] ?? 0) && (! is_string($observacion) || trim($observacion) === '')) {
                    $validator->errors()->add("detalles.$index.observacion", 'Explica la diferencia entre la cantidad despachada y la recibida.');
                }
            }
        }];
    }
}
