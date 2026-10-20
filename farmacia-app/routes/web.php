<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login')->name('home');

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::middleware('role:administrador')->group(function (): void {
        Route::resource('users', UserController::class)->except(['destroy']);
        Route::patch('/users/{user}/status', [UserController::class, 'toggleStatus'])->name('users.status');
    });

    Route::get('/controlados', fn () => view('modules.not-ready', ['moduleName' => 'Libro de controlados']))
        ->middleware('role:administrador,quimico_farmaceutico')
        ->name('controlled-ledger.index');
});

require __DIR__.'/auth.php';
