<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePedidoRequest extends FormRequest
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
            'establecimiento_id' => ['required', 'integer', Rule::exists('establecimientos', 'id')],
            'detalles' => ['required', 'array', 'min:1', 'max:100'],
            'detalles.*.producto_id' => ['required', 'integer', 'distinct', Rule::exists('productos', 'id')],
            'detalles.*.cantidad' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'detalles.*.sugerencia_original' => ['required', 'integer', 'min:0', 'max:2147483647'],
        ];
    }
}
