<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Services\UserDirectoryService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, UserDirectoryService $directory): View
    {
        $user = $request->user();
        $counts = $user->role === UserRole::Administrador ? $directory->counts() : null;

        return view('dashboard', [
            'role' => $user->role,
            'userName' => $user->name,
            'modules' => $user->role->navigation(),
            'activeUsers' => $counts['activeUsers'] ?? null,
            'inactiveUsers' => $counts['inactiveUsers'] ?? null,
        ]);
    }
}
