<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class UserDirectoryService
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function users(array $filters): LengthAwarePaginator
    {
        $search = is_string($filters['q'] ?? null) ? trim($filters['q']) : '';
        $role = is_string($filters['role'] ?? null) ? $filters['role'] : '';
        $status = is_string($filters['status'] ?? null) ? $filters['status'] : '';

        return User::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('rut', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->when($role !== '', fn ($query) => $query->whereHas('roleRecord', fn ($roles) => $roles->where('nombre', $role)))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')->paginate(10)->withQueryString();
    }

    /** @return array{activeUsers: int, inactiveUsers: int} */
    public function counts(): array
    {
        return [
            'activeUsers' => User::query()->where('is_active', true)->count(),
            'inactiveUsers' => User::query()->where('is_active', false)->count(),
        ];
    }

    public function history(User $user): LengthAwarePaginator
    {
        return AuditEvent::query()
            ->where(function ($query) use ($user): void {
                $query->where('subject_user_id', $user->getKey())
                    ->orWhere('actor_user_id', $user->getKey());
            })
            ->with(['actor', 'subject'])->latest()->paginate(15);
    }
}
