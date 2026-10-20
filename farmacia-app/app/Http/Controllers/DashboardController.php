<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $user = request()->user();

        return view('dashboard', [
            'role' => $user->role,
            'modules' => $user->role->navigation(),
            'activeUsers' => $user->role === UserRole::Administrador
                ? User::query()->where('is_active', true)->count()
                : null,
            'inactiveUsers' => $user->role === UserRole::Administrador
                ? User::query()->where('is_active', false)->count()
                : null,
        ]);
    }
}
