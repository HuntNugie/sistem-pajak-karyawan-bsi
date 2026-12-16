<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JabatanController;
use App\Http\Controllers\KaryawanController;
use App\Http\Controllers\ParameterPajakController;
use App\Http\Controllers\PenghasilanController;
use App\Http\Controllers\Pph21Controller;
use App\Http\Controllers\RekapitulasiController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect()->route('dashboard') : redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Akses Admin & Pimpinan
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::prefix('rekapitulasi')->name('rekapitulasi.')->group(function () {
        Route::get('/', [RekapitulasiController::class, 'index'])->name('index');
        Route::get('/print', [RekapitulasiController::class, 'print'])->name('print');
        Route::get('/export-pdf', [RekapitulasiController::class, 'exportPdf'])->name('export-pdf');
        Route::get('/export-excel', [RekapitulasiController::class, 'exportExcel'])->name('export-excel');
        Route::get('/{pph21}', [RekapitulasiController::class, 'show'])->name('show');
    });

    // Akses Khusus Admin
    Route::middleware('role:admin')->group(function () {
        Route::resource('karyawan', KaryawanController::class);
        Route::resource('jabatan', JabatanController::class)->except(['show']);
        Route::resource('penghasilan', PenghasilanController::class)->except(['show']);

        Route::prefix('parameter-pajak')->name('parameter-pajak.')->group(function () {
            Route::get('/', [ParameterPajakController::class, 'index'])->name('index');
            Route::post('/ptkp', [ParameterPajakController::class, 'storePtkp'])->name('ptkp.store');
            Route::put('/ptkp/{statusPtkp}', [ParameterPajakController::class, 'updatePtkp'])
                ->where('statusPtkp', '.*')
                ->name('ptkp.update');
            Route::delete('/ptkp/{statusPtkp}', [ParameterPajakController::class, 'destroyPtkp'])
                ->where('statusPtkp', '.*')
                ->name('ptkp.destroy');

            Route::post('/tarif-ter', [ParameterPajakController::class, 'storeTarifTer'])->name('tarif-ter.store');
            Route::put('/tarif-ter/{tarifTer}', [ParameterPajakController::class, 'updateTarifTer'])->name('tarif-ter.update');
            Route::delete('/tarif-ter/{tarifTer}', [ParameterPajakController::class, 'destroyTarifTer'])->name('tarif-ter.destroy');

            Route::post('/tarif-pasal17', [ParameterPajakController::class, 'storeTarifPasal17'])->name('tarif-pasal17.store');
            Route::put('/tarif-pasal17/{tarifPasal17}', [ParameterPajakController::class, 'updateTarifPasal17'])->name('tarif-pasal17.update');
            Route::delete('/tarif-pasal17/{tarifPasal17}', [ParameterPajakController::class, 'destroyTarifPasal17'])->name('tarif-pasal17.destroy');

            Route::put('/biaya-jabatan', [ParameterPajakController::class, 'updateBiayaJabatan'])->name('biaya-jabatan.update');
        });

        Route::prefix('pph21')->name('pph21.')->group(function () {
            Route::get('/', [Pph21Controller::class, 'index'])->name('index');
            Route::post('/hitung-periode', [Pph21Controller::class, 'calculatePeriod'])->name('calculate-period');
            Route::post('/hitung/{penghasilan}', [Pph21Controller::class, 'calculateSingle'])->name('calculate-single');
        });
    });
});
