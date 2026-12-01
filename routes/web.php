<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Iklan\AuditLogController;
use App\Http\Controllers\Iklan\PenggunaController;
use Illuminate\Support\Facades\Route;

// Guest Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])
        ->middleware('throttle:20,1')
        ->name('login.post');
});

// Authenticated Routes
Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::get('/', function () {
        if (auth()->check() && (auth()->user()->isEvaluatorPenandaan() || auth()->user()->isAdminPenandaan())) {
            return redirect()->route('penandaan.dashboard');
        }

        return redirect()->route('dashboard');
    });

    // Rute Modul Pengawasan Penandaan
    require __DIR__.'/penandaan.php';

    // Menu Administrator Sistem Global (Kelola Pengguna lintas modul & Audit Trail)
    Route::middleware('admin')->group(function () {
        Route::get('/pengguna', [PenggunaController::class, 'index'])->name('pengguna.index');
        Route::post('/pengguna', [PenggunaController::class, 'store'])->name('pengguna.store');
        Route::put('/pengguna', [PenggunaController::class, 'updateFallback'])->name('pengguna.update.fallback');
        Route::put('/pengguna/{pengguna}', [PenggunaController::class, 'update'])->name('pengguna.update');
        Route::delete('/pengguna', [PenggunaController::class, 'destroyFallback'])->name('pengguna.destroy.fallback');
        Route::delete('/pengguna/{pengguna}', [PenggunaController::class, 'destroy'])->name('pengguna.destroy');

        Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit-log.index');
    });
});
