<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\VinReportController;
use Illuminate\Support\Facades\Route;

// Public landing -> redirect based on auth state
Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});

// ----- Guest auth routes -----
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'store']);

    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// ----- Authenticated app -----
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // VIN scanner page (the main "scan or type a VIN" UI)
    Route::view('/scan', 'scan')->name('scan');

    // Reports
    Route::get('/reports',                  [VinReportController::class, 'index'])->name('reports.index');
    Route::post('/reports/generate',        [VinReportController::class, 'generate'])->name('reports.generate');
    Route::get('/reports/{report}',         [VinReportController::class, 'show'])->name('reports.show');
    Route::delete('/reports/{report}',      [VinReportController::class, 'destroy'])->name('reports.destroy');
});
