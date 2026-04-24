<?php

use App\Http\Controllers\SuperAdmin\AdminController;
use App\Http\Controllers\SuperAdmin\AuditLogController;
use App\Http\Controllers\SuperAdmin\DashboardController;
use App\Http\Controllers\SuperAdmin\ExamOverviewController;
use App\Http\Controllers\SuperAdmin\SettingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Super Admin Routes
|--------------------------------------------------------------------------
| Semua route ini dilindungi middleware 'auth' dan 'super_admin'
| Prefix URL  : /superadmin
| Nama route  : superadmin.*
*/

Route::prefix('superadmin')
    ->name('superadmin.')
    ->middleware(['auth', 'super_admin'])
    ->group(function () {

        // ── Dashboard ─────────────────────────────────────────────────────
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        // ── Kelola Admin ──────────────────────────────────────────────────
        Route::prefix('admins')->name('admins.')->group(function () {
            Route::get('/',                         [AdminController::class, 'index'])->name('index');
            Route::get('/create',                   [AdminController::class, 'create'])->name('create');
            Route::post('/',                        [AdminController::class, 'store'])->name('store');
            Route::get('/{admin}',                  [AdminController::class, 'show'])->name('show');
            Route::get('/{admin}/edit',             [AdminController::class, 'edit'])->name('edit');
            Route::put('/{admin}',                  [AdminController::class, 'update'])->name('update');
            Route::delete('/{admin}',               [AdminController::class, 'destroy'])->name('destroy');
            Route::patch('/{admin}/toggle-status',  [AdminController::class, 'toggleStatus'])->name('toggle-status');
            Route::post('/{admin}/reset-password',  [AdminController::class, 'resetPassword'])->name('reset-password');
        });

        // ── Semua Ujian (read-only) ───────────────────────────────────────
        Route::prefix('exams')->name('exams.')->group(function () {
            Route::get('/',        [ExamOverviewController::class, 'index'])->name('index');
            Route::get('/{exam}',  [ExamOverviewController::class, 'show'])->name('show');
        });

        // ── Audit Log ─────────────────────────────────────────────────────
        Route::prefix('audit-logs')->name('audit-logs.')->group(function () {
            Route::get('/',              [AuditLogController::class, 'index'])->name('index');
            Route::get('/export',        [AuditLogController::class, 'export'])->name('export');
            Route::post('/purge',        [AuditLogController::class, 'purge'])->name('purge');  // POST + @method('DELETE') di form
            Route::get('/{auditLog}',    [AuditLogController::class, 'show'])->name('show');
        });

        // ── Pengaturan Global ─────────────────────────────────────────────
        Route::prefix('settings')->name('settings.')->group(function () {
            Route::get('/',             [SettingController::class, 'index'])->name('index');
            Route::post('/',            [SettingController::class, 'update'])->name('update');
            Route::post('/reset',       [SettingController::class, 'reset'])->name('reset');
            Route::post('/reset-all',   [SettingController::class, 'resetAll'])->name('reset-all');
        });
    });