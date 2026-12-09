<?php

use App\Http\Controllers\Penandaan\Admin\PenandaanAturanStandarisasiController;
use App\Http\Controllers\Penandaan\Admin\PenandaanKamusKategoriController;
use App\Http\Controllers\Penandaan\Admin\PenandaanPenggunaController;
use App\Http\Controllers\Penandaan\Admin\PenandaanReportEvaluatorController;
use App\Http\Controllers\Penandaan\Admin\PenandaanTargetIkuController;
use App\Http\Controllers\Penandaan\PenandaanDashboardController;
use App\Http\Controllers\Penandaan\PenandaanDatasetController;
use App\Http\Controllers\Penandaan\PenandaanRekapController;
use App\Http\Controllers\Penandaan\PenandaanStandardisasiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rute Modul Pengawasan Penandaan OTSK
|--------------------------------------------------------------------------
*/

Route::middleware(['web', 'auth', 'active'])->group(function () {
    Route::prefix('penandaan')->name('penandaan.')->middleware('access.penandaan')->group(function () {
        Route::get('/dashboard', [PenandaanDashboardController::class, 'index'])->name('dashboard');
        Route::get('/dataset', [PenandaanDatasetController::class, 'index'])->name('dataset.index');
        Route::get('/standarisasi', [PenandaanStandardisasiController::class, 'index'])->name('standarisasi.index');
        Route::get('/rekap', [PenandaanRekapController::class, 'index'])->name('rekap.index');

        // Menu Khusus Administrator Pengawasan Penandaan
        Route::prefix('admin')->name('admin.')->middleware('admin.penandaan')->group(function () {
            Route::get('/report-evaluator', [PenandaanReportEvaluatorController::class, 'index'])->name('report-evaluator.index');
            Route::get('/kamus-kategori', [PenandaanKamusKategoriController::class, 'index'])->name('kamus-kategori.index');
            Route::get('/aturan-standarisasi', [PenandaanAturanStandarisasiController::class, 'index'])->name('aturan-standarisasi.index');
            Route::get('/target-iku', [PenandaanTargetIkuController::class, 'index'])->name('target-iku.index');
            Route::get('/pengguna', [PenandaanPenggunaController::class, 'index'])->name('pengguna.index');
        });
    });
});
