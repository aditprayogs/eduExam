<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ExamController;
use App\Http\Controllers\Admin\MonitorController;
use App\Http\Controllers\Admin\PasscodeController;
use App\Http\Controllers\Admin\QuestionController;
use App\Http\Controllers\Admin\ResultController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin Routes
|--------------------------------------------------------------------------
| Prefix  : /admin
| Nama    : admin.*
| Guard   : auth + admin middleware
*/

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'admin'])
    ->group(function () {

        // ── Dashboard ─────────────────────────────────────────────────────
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        // ── Ujian ─────────────────────────────────────────────────────────
        Route::prefix('exams')->name('exams.')->group(function () {
            Route::get('/',                      [ExamController::class, 'index'])->name('index');
            Route::get('/create',                [ExamController::class, 'create'])->name('create');
            Route::post('/',                     [ExamController::class, 'store'])->name('store');
            Route::get('/{exam}',                [ExamController::class, 'show'])->name('show');
            Route::get('/{exam}/edit',           [ExamController::class, 'edit'])->name('edit');
            Route::put('/{exam}',                [ExamController::class, 'update'])->name('update');
            Route::delete('/{exam}',             [ExamController::class, 'destroy'])->name('destroy');
            Route::patch('/{exam}/status',       [ExamController::class, 'changeStatus'])->name('change-status');
        });

        // ── Soal ──────────────────────────────────────────────────────────
        Route::prefix('exams/{exam}/questions')->name('questions.')->group(function () {
            Route::get('/',              [QuestionController::class, 'index'])->name('index');
            Route::get('/create',        [QuestionController::class, 'create'])->name('create');
            Route::post('/',             [QuestionController::class, 'store'])->name('store');
            Route::get('/{question}/edit',  [QuestionController::class, 'edit'])->name('edit');
            Route::put('/{question}',       [QuestionController::class, 'update'])->name('update');
            Route::delete('/{question}',    [QuestionController::class, 'destroy'])->name('destroy');
            Route::post('/import',       [QuestionController::class, 'import'])->name('import');
            Route::get('/template',      [QuestionController::class, 'downloadTemplate'])->name('template');
            Route::post('/reorder',      [QuestionController::class, 'reorder'])->name('reorder');
        });

        // ── Passcode (1 per ujian) ────────────────────────────────────────
        Route::prefix('exams/{exam}/passcodes')->name('passcodes.')->group(function () {
            Route::get('/',                [PasscodeController::class, 'index'])->name('index');
            Route::post('/regenerate',     [PasscodeController::class, 'regenerate'])->name('regenerate');
            Route::patch('/toggle-active', [PasscodeController::class, 'toggleActive'])->name('toggle-active');
            Route::patch('/expiry',        [PasscodeController::class, 'updateExpiry'])->name('update-expiry');
        });

        // ── Monitoring ────────────────────────────────────────────────────
        Route::prefix('exams/{exam}/monitor')->name('monitor.')->group(function () {
            Route::get('/',                          [MonitorController::class, 'index'])->name('index');
            Route::get('/data',                      [MonitorController::class, 'data'])->name('data');         // JSON polling
            Route::get('/participant/{participant}', [MonitorController::class, 'detail'])->name('detail');
            Route::post('/participant/{participant}/unblock', [MonitorController::class, 'unblock'])->name('unblock');
        });

        // ── Hasil ─────────────────────────────────────────────────────────
        Route::prefix('exams/{exam}/results')->name('results.')->group(function () {
            Route::get('/',                          [ResultController::class, 'index'])->name('index');
            Route::get('/participant/{participant}', [ResultController::class, 'show'])->name('show');
            Route::get('/export',                    [ResultController::class, 'export'])->name('export');
            Route::post('/participant/{participant}/score-essay', [ResultController::class, 'scoreEssay'])->name('score-essay');
        });
    });