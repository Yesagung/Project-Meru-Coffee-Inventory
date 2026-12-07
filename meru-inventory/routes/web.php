<?php

use App\Http\Controllers\AdjustmentController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DailyEntryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\OpnameController;
use App\Http\Controllers\ParameterController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SpecialDayController;
use App\Http\Controllers\WeeklyEntryController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', [DashboardController::class, 'index'])
        ->middleware('role:owner,staf')
        ->name('dashboard');

    Route::middleware('role:staf')->group(function () {
        Route::get('/entri-harian', [DailyEntryController::class, 'index'])->name('daily.index');
        Route::post('/entri-harian', [DailyEntryController::class, 'store'])->name('daily.store');
        Route::put('/entri-harian/{dailyEntry}', [DailyEntryController::class, 'update'])->name('daily.update');

        Route::get('/entri-mingguan', [WeeklyEntryController::class, 'index'])->name('weekly.index');
        Route::post('/entri-mingguan', [WeeklyEntryController::class, 'store'])->name('weekly.store');

        Route::post('/opname/{opname}/laksanakan', [OpnameController::class, 'execute'])->name('opname.execute');
        Route::post('/penyesuaian', [AdjustmentController::class, 'store'])->name('adjustments.store');
    });

    Route::get('/master-bahan', [MaterialController::class, 'index'])
        ->middleware('role:owner,staf')
        ->name('materials.index');

    Route::middleware('role:owner')->group(function () {
        Route::get('/master-bahan/tambah', [MaterialController::class, 'create'])->name('materials.create');
        Route::post('/master-bahan', [MaterialController::class, 'store'])->name('materials.store');
        Route::get('/master-bahan/{material}/ubah', [MaterialController::class, 'edit'])->name('materials.edit');
        Route::put('/master-bahan/{material}', [MaterialController::class, 'update'])->name('materials.update');
        Route::delete('/master-bahan/{material}', [MaterialController::class, 'destroy'])->name('materials.destroy');

        Route::get('/hari-khusus', [SpecialDayController::class, 'index'])->name('special-days.index');
        Route::post('/hari-khusus', [SpecialDayController::class, 'store'])->name('special-days.store');
        Route::delete('/hari-khusus/{specialDay}', [SpecialDayController::class, 'destroy'])->name('special-days.destroy');

        Route::post('/opname', [OpnameController::class, 'store'])->name('opname.store');
        Route::delete('/opname/{opname}', [OpnameController::class, 'destroy'])->name('opname.destroy');

        Route::post('/penyesuaian/{adjustment}/putuskan', [AdjustmentController::class, 'decide'])->name('adjustments.decide');

        Route::get('/parameter-ss-rop', [ParameterController::class, 'index'])->name('parameter.index');
        Route::post('/parameter-ss-rop/versi', [ParameterController::class, 'updateVersion'])->name('parameter.version');

        Route::get('/audit', [AuditController::class, 'index'])->name('audit.index');

        Route::get('/impor', [ImportController::class, 'index'])->name('import.index');
        Route::post('/impor', [ImportController::class, 'store'])->name('import.store');
        Route::post('/impor/seed-oktober', [ImportController::class, 'seedOctober'])->name('import.seed');
    });

    Route::get('/opname', [OpnameController::class, 'index'])
        ->middleware('role:owner,staf')
        ->name('opname.index');
    Route::get('/opname/{opname}', [OpnameController::class, 'show'])
        ->middleware('role:owner,staf')
        ->name('opname.show');

    Route::get('/penyesuaian', [AdjustmentController::class, 'index'])
        ->middleware('role:owner,staf')
        ->name('adjustments.index');

    Route::get('/laporan', [ReportController::class, 'index'])
        ->middleware('role:owner,staf')
        ->name('reports.index');
    Route::get('/laporan/ekspor-csv', [ReportController::class, 'exportCsv'])
        ->middleware('role:owner,staf')
        ->name('reports.export');
});
