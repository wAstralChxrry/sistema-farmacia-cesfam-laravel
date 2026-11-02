<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\User;
use App\Rules\ChileanRut;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', User::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'rut' => ['required', 'string', 'max:12', new ChileanRut, Rule::unique('users', 'rut')],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30', 'regex:/\A(?=.*[0-9])[+0-9().\s-]+\z/'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'max.string' => 'El campo :attribute no puede superar :max caracteres.',
            'rut.unique' => 'Este RUT ya está registrado.',
            'phone.regex' => 'Ingresa un teléfono válido con números y separadores habituales.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
            'password.min' => 'La contraseña debe tener al menos :min caracteres.',
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nombre', 'phone' => 'teléfono', 'role' => 'rol', 'password' => 'contraseña'];
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('rut')) {
            $this->merge(['rut' => ChileanRut::normalize((string) $this->input('rut'))]);
        }
    }
}
