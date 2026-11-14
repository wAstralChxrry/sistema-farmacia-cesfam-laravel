<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\Services\UserDirectoryService;
use App\Services\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request, UserDirectoryService $directory): View
    {
        Gate::authorize('viewAny', User::class);

        $counts = $directory->counts();

        return view('users.index', [
            'users' => $directory->users($request->only(['q', 'role', 'status'])),
            'roles' => UserRole::cases(),
            'activeCount' => $counts['activeUsers'],
            'inactiveCount' => $counts['inactiveUsers'],
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('users.create', ['roles' => UserRole::cases()]);
    }

    public function store(StoreUserRequest $request, UserManagementService $userManagement): RedirectResponse
    {
        $userManagement->create($request->validated());

        return redirect()->route('users.index')->with('status', 'Usuario creado.');
    }

    public function show(User $user, UserDirectoryService $directory): View
    {
        Gate::authorize('view', $user);

        return view('users.history', [
            'user' => $user,
            'events' => $directory->history($user),
        ]);
    }

    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        return view('users.edit', ['user' => $user, 'roles' => UserRole::cases()]);
    }

    public function update(UpdateUserRequest $request, User $user, UserManagementService $userManagement): RedirectResponse
    {
        $userManagement->update($user, $request->validated());

        return redirect()->route('users.index')->with('status', 'Datos del usuario actualizados.');
    }

    public function toggleStatus(User $user, UserManagementService $userManagement): RedirectResponse
    {
        Gate::authorize('update', $user);
        $active = ! $user->is_active;
        $userManagement->setActive($user, $active);

        return redirect()->route('users.index')->with('status', $active ? 'Usuario reactivado.' : 'Usuario desactivado.');
    }
}
