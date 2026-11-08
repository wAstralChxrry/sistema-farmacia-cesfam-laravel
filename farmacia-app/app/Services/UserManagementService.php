<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UserManagementService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::query()->create($data);
            $this->auditLogger->record('user.created', $user, ['role' => $user->role->value]);

            return $user;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $user, array $data): array
    {
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        return DB::transaction(function () use ($user, $data): array {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->getKey());
            $changedFields = array_keys(array_filter(
                $data,
                fn ($value, string $field): bool => $value !== ($field === 'role' ? $lockedUser->role->value : $lockedUser->getRawOriginal($field)),
                ARRAY_FILTER_USE_BOTH,
            ));

            if (
                $lockedUser->is_active
                && $lockedUser->role === UserRole::Administrador
                && ($data['role'] ?? UserRole::Administrador) !== UserRole::Administrador->value
                && User::query()->whereHas('roleRecord', fn ($roles) => $roles->where('nombre', UserRole::Administrador->value))->where('is_active', true)->lockForUpdate()->count() <= 1
            ) {
                throw ValidationException::withMessages(['role' => 'Debe quedar al menos un Administrador activo.']);
            }

            $lockedUser->update($data);
            $this->auditLogger->record('user.updated', $lockedUser, ['changed_fields' => $changedFields]);

            return $changedFields;
        });
    }

    /** Conserva el historial y evita dejar el sistema sin un administrador activo. */
    public function setActive(User $user, bool $isActive): void
    {
        if (! $isActive && Auth::id() === $user->getKey()) {
            throw ValidationException::withMessages(['status' => 'No puedes desactivar tu propia cuenta.']);
        }

        DB::transaction(function () use ($user, $isActive): void {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->getKey());

            if (! $isActive && $lockedUser->role === UserRole::Administrador && $lockedUser->is_active) {
                $activeAdministrators = User::query()
                    ->whereHas('roleRecord', fn ($roles) => $roles->where('nombre', UserRole::Administrador->value))
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->count();

                if ($activeAdministrators <= 1) {
                    throw ValidationException::withMessages(['status' => 'Debe quedar al menos un Administrador activo.']);
                }
            }

            $lockedUser->forceFill(['is_active' => $isActive])->save();
            $this->auditLogger->record($isActive ? 'user.activated' : 'user.deactivated', $lockedUser);
        });
    }
}
