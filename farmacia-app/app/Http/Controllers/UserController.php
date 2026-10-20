<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\AuditEvent;
use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $users = User::query()
            ->when($request->filled('q'), function ($query) use ($request): void {
                $search = trim((string) $request->query('q'));
                $query->where(function ($query) use ($search): void {
                    $query->where('rut', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('role'), fn ($query) => $query->where('role', $request->query('role')))
            ->when($request->query('status') === 'active', fn ($query) => $query->where('is_active', true))
            ->when($request->query('status') === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'roles' => UserRole::cases(),
            'activeCount' => User::query()->where('is_active', true)->count(),
            'inactiveCount' => User::query()->where('is_active', false)->count(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('users.create', ['roles' => UserRole::cases()]);
    }

    public function store(StoreUserRequest $request, UserManagementService $userManagement): RedirectResponse
    {
        $userManagement->create($request->validated());

        return redirect()->route('users.index')->with('status', 'Usuario creado.');
    }

    public function show(User $user): View
    {
        $this->authorize('view', $user);

        return view('users.history', [
            'user' => $user,
            'events' => AuditEvent::query()
                ->where(function ($query) use ($user): void {
                    $query->where('subject_user_id', $user->getKey())
                        ->orWhere('actor_user_id', $user->getKey());
                })
                ->with(['actor', 'subject'])
                ->latest()
                ->paginate(15),
        ]);
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        return view('users.edit', ['user' => $user, 'roles' => UserRole::cases()]);
    }

    public function update(UpdateUserRequest $request, User $user, UserManagementService $userManagement): RedirectResponse
    {
        $userManagement->update($user, $request->validated());

        return redirect()->route('users.index')->with('status', 'Datos del usuario actualizados.');
    }

    public function toggleStatus(User $user, UserManagementService $userManagement): RedirectResponse
    {
        $this->authorize('update', $user);
        $userManagement->setActive($user, ! $user->is_active);

        return redirect()->route('users.index')->with('status', $user->is_active ? 'Usuario reactivado.' : 'Usuario desactivado.');
    }
}
