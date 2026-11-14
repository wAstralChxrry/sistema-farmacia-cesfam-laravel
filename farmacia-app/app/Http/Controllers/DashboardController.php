<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Services\DashboardIndicadoresService;
use App\Services\UserDirectoryService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, UserDirectoryService $directory, DashboardIndicadoresService $indicadores): View
    {
        $user = $request->user();
        $counts = $user->role === UserRole::Administrador ? $directory->counts() : null;

        return view('dashboard', [
            'role' => $user->role,
            'userName' => $user->name,
            'modules' => $user->role->navigation(),
            'activeUsers' => $counts['activeUsers'] ?? null,
            'inactiveUsers' => $counts['inactiveUsers'] ?? null,
            'indicadores' => $user->role === UserRole::Administrador ? $indicadores->obtener() : null,
        ]);
    }
}
