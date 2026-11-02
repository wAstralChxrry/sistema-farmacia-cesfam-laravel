<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login')->name('home');

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->middleware('permission:dashboard.acceder')->name('dashboard');
    Route::post('/session/keep-alive', fn () => response()->noContent())->name('session.keep-alive');

    Route::middleware(['role:administrador', 'permission:usuarios.gestionar'])->group(function (): void {
        Route::resource('users', UserController::class)->except(['destroy']);
        Route::patch('/users/{user}/status', [UserController::class, 'toggleStatus'])->name('users.status');
    });

    Route::get('/controlados', fn () => view('modules.not-ready', ['moduleName' => 'Libro de controlados']))
        ->middleware(['role:administrador,quimico_farmaceutico', 'permission:controlados.consultar'])
        ->name('controlled-ledger.index');
});

require __DIR__.'/auth.php';
