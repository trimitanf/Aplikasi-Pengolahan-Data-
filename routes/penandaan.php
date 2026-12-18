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
        Route::post('/dataset', [PenandaanDatasetController::class, 'store'])->name('dataset.store');
        Route::get('/dataset/{dataset}', [PenandaanDatasetController::class, 'show'])->name('dataset.show');
        Route::delete('/dataset/{dataset}', [PenandaanDatasetController::class, 'destroy'])->name('dataset.destroy');
        Route::get('/dataset/{dataset}/ekspor', [PenandaanDatasetController::class, 'export'])->name('dataset.export');
        Route::patch('/dataset/{dataset}/evaluasi/terapkan-semua', [PenandaanDatasetController::class, 'applyEvaluation'])
            ->name('dataset.evaluation.apply');
        Route::patch('/dataset/{dataset}/baris/{row}/evaluasi', [PenandaanDatasetController::class, 'updateEvaluation'])
            ->name('dataset.evaluation.update');
        Route::get('/standarisasi', [PenandaanStandardisasiController::class, 'index'])->name('standarisasi.index');
        Route::get('/rekap', [PenandaanRekapController::class, 'index'])->name('rekap.index');
        Route::get('/rekap/ekspor', [PenandaanRekapController::class, 'export'])->name('rekap.export');

        // Menu Khusus Administrator Pengawasan Penandaan
        Route::prefix('admin')->name('admin.')->middleware('admin.penandaan')->group(function () {
            Route::get('/report-evaluator', [PenandaanReportEvaluatorController::class, 'index'])->name('report-evaluator.index');
            Route::get('/report-evaluator/export', [PenandaanReportEvaluatorController::class, 'export'])->name('report-evaluator.export');
            Route::post('/kamus-kategori', [PenandaanKamusKategoriController::class, 'store'])->name('kamus-kategori.store');
            Route::delete('/kamus-kategori/{id}', [PenandaanKamusKategoriController::class, 'destroy'])->whereNumber('id')->name('kamus-kategori.destroy');
            Route::get('/kamus-kategori', [PenandaanKamusKategoriController::class, 'index'])->name('kamus-kategori.index');
            Route::get('/aturan-standarisasi', [PenandaanAturanStandarisasiController::class, 'index'])->name('aturan-standarisasi.index');
            Route::post('/target-iku', [PenandaanTargetIkuController::class, 'store'])->name('target-iku.store');
            Route::delete('/target-iku/{id}', [PenandaanTargetIkuController::class, 'destroy'])->whereNumber('id')->name('target-iku.destroy');
            Route::get('/target-iku', [PenandaanTargetIkuController::class, 'index'])->name('target-iku.index');
            Route::get('/pengguna', [PenandaanPenggunaController::class, 'index'])->name('pengguna.index');
        });
    });
});
