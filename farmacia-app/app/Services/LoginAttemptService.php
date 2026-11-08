<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Timebox;

class LoginAttemptService
{
    /**
     * Comprueba la clave y actualiza el bloqueo de la cuenta sin perder intentos simultáneos.
     *
     * @return array{status: string, user: ?User}
     */
    public function attempt(string $rut, #[\SensitiveParameter] string $password): array
    {
        return (new Timebox)->call(function (Timebox $timebox) use ($rut, $password): array {
            $result = DB::transaction(function () use ($rut, $password): array {
                $user = User::query()->where('rut', $rut)->lockForUpdate()->first();
                if ($user === null) {
                    return ['status' => 'missing', 'user' => null];
                }
                if ($user->locked_until !== null && $user->locked_until->isFuture()) {
                    return ['status' => 'blocked', 'user' => $user];
                }
                if ($user->locked_until !== null) {
                    $user->failed_attempts = 0;
                    $user->locked_until = null;
                }
                if ($user->is_active && Hash::check($password, $user->password)) {
                    $user->failed_attempts = 0;
                    $user->locked_until = null;
                    $user->save();

                    return ['status' => 'success', 'user' => $user];
                }

                $user->failed_attempts++;
                if ($user->failed_attempts >= 5) {
                    $user->locked_until = now()->addMinutes(15);
                }
                $user->save();

                return ['status' => $user->locked_until !== null ? 'locked' : 'failed', 'user' => $user];
            }, 3);

            if ($result['status'] === 'success') {
                $timebox->returnEarly();
            }

            return $result;
        }, 200_000);
    }
}
