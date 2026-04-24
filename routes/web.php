<?php

use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// ── Redirect root ─────────────────────────────────────────────────────────
Route::get('/', function () {
    return redirect()->route('exam.enter');
});

// ── Auth (shared untuk super_admin & admin) ───────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login',  [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.post');
});

Route::post('/logout', [LoginController::class, 'logout'])
    ->name('logout')
    ->middleware('auth');

// ── Halaman Peserta ───────────────────────────────────────────────────────
// (akan diisi saat membuat Exam controllers)
Route::prefix('exam')->name('exam.')->group(function () {
    Route::get('/',        [\App\Http\Controllers\Exam\ParticipantController::class, 'enter'])->name('enter');
    Route::post('/verify', [\App\Http\Controllers\Exam\ParticipantController::class, 'verify'])->name('verify');
    Route::get('/blocked', [\App\Http\Controllers\Exam\ParticipantController::class, 'blocked'])->name('blocked');
    Route::get('/result',  [\App\Http\Controllers\Exam\SubmitController::class, 'result'])->name('result');
    Route::get('/poll-status', [\App\Http\Controllers\Exam\ParticipantController::class, 'pollStatus'])->name('poll-status');

    Route::middleware('participant.session')->group(function () {
        Route::get('/start',                [\App\Http\Controllers\Exam\ExamSessionController::class, 'start'])->name('start');
        Route::get('/question/{index}',     [\App\Http\Controllers\Exam\ExamSessionController::class, 'question'])->name('question');
        Route::post('/answer',              [\App\Http\Controllers\Exam\AnswerController::class, 'store'])->name('answer.store');
        Route::post('/violation',           [\App\Http\Controllers\Exam\ViolationController::class, 'store'])->name('violation.store');
        Route::post('/submit',              [\App\Http\Controllers\Exam\SubmitController::class, 'submit'])->name('submit');
        Route::get('/heartbeat',            [\App\Http\Controllers\Exam\ExamSessionController::class, 'heartbeat'])->name('heartbeat');
    });

    // Poll status untuk halaman blocked (tidak butuh participant.session middleware)
    Route::get('/poll-status', [\App\Http\Controllers\Exam\ParticipantController::class, 'pollStatus'])->name('poll-status');
});

// ── Include route Admin & SuperAdmin ─────────────────────────────────────
require __DIR__.'/admin.php';
require __DIR__.'/superadmin.php';