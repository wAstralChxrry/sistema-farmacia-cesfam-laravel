<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Rules\ChileanRut;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('user')) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $user = $this->route('user');

        return [
            'rut' => ['required', 'string', 'max:12', new ChileanRut, Rule::unique('users', 'rut')->ignore($user)],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'regex:/\A9 [0-9]{4} [0-9]{4}\z/'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'password' => ['nullable', 'confirmed', Password::defaults()],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'max.string' => 'El campo :attribute no puede superar :max caracteres.',
            'rut.unique' => 'Este RUT ya está registrado.',
            'phone.regex' => 'Ingresa el teléfono con el formato 9 1234 5678.',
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
