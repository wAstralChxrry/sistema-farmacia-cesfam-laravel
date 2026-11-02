<?php

namespace App\Http\Requests\Auth;

use App\Rules\ChileanRut;
use App\Services\AuditLogger;
use App\Services\LoginAttemptService;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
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
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'rut' => ['required', 'string', 'max:12', new ChileanRut],
            'password' => ['required', 'string'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('rut')) {
            $this->merge(['rut' => ChileanRut::normalize((string) $this->input('rut'))]);
        }
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $result = app(LoginAttemptService::class)->attempt(
            $this->string('rut')->toString(),
            $this->string('password')->toString(),
        );

        if ($result['status'] === 'blocked') {
            event(new Lockout($this));
            app(AuditLogger::class)->record('login.blocked', details: ['rut' => $this->string('rut')->toString()]);
            throw ValidationException::withMessages([
                'rut' => 'Credenciales no válidas o acceso temporalmente bloqueado.',
            ]);
        }

        if ($result['status'] !== 'success') {
            RateLimiter::hit($this->throttleKey(), 900);
            app(AuditLogger::class)->record('login.failed', details: ['rut' => $this->string('rut')->toString()]);

            if ($result['status'] === 'locked' || RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
                event(new Lockout($this));
                app(AuditLogger::class)->record('login.blocked', details: ['rut' => $this->string('rut')->toString()]);
            }

            throw ValidationException::withMessages([
                'rut' => 'Credenciales no válidas o acceso temporalmente bloqueado.',
            ]);
        }

        Auth::login($result['user']);
        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));
        app(AuditLogger::class)->record('login.blocked', details: ['rut' => $this->string('rut')->toString()]);

        throw ValidationException::withMessages([
            'rut' => 'Credenciales no válidas o acceso temporalmente bloqueado.',
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return 'login:'.Str::transliterate(Str::lower($this->string('rut')));
    }
}
