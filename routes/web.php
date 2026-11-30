<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AutentikasiController;
use App\Http\Controllers\FilterTugasController;
use App\Http\Controllers\PendaftaranController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JadwalController;
use App\Http\Controllers\KetersediaanController;
use App\Http\Controllers\SesiPomodoroController;
use App\Http\Controllers\TugasController;


// HALAMAN AWAL
Route::get('/', function () { return view('welcome'); })->middleware('guest')->name('home');


// LOGIN DAN REGISTER
Route::middleware('guest')->group(function () {
    Route::get('/login', function () { return view('auth.login'); })->name('login');

    // Route::get('/login/NAMA_FILE_TAMPILAN_LOGIN.php', function () { return view('auth.login'); })->name('login.page');
    Route::post('/login', [AutentikasiController::class, 'login'])->name('login.store');

    Route::get('/register', function () { return view('auth.register'); })->name('register');

    // Route::get('/register/NAMA_FILE_TAMPILAN_REGISTER.php', function () { return view('auth.register'); })->name('register.page');
    Route::post('/register', [PendaftaranController::class, 'store'])->name('register.store');
});


Route::middleware('auth')->group(function () {

    // LOGOUT
    Route::post('/logout', [AutentikasiController::class, 'logout'])->name('logout');


    // DASHBOARD
    // Route::get('/dashboard/NAMA_FILE_TAMPILAN_DASHBOARD.php', function () { return view('dashboard'); })->name('dashboard.page');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');


    // TASK MANAGEMENT

    // Route::get('/tasks/filter/NAMA_FILE_TAMPILAN_TUGAS.php', function () { return view('NAMA_VIEW_TUGAS'); })->name('tasks.page');
    Route::get('/tasks/filter', [FilterTugasController::class, 'index'])->name('tasks.filter');

    // Route::get('/tasks/NAMA_FILE_TAMPILAN_TUGAS.php', function () { return view('NAMA_VIEW_TUGAS'); })->name('tasks.page');
    Route::get('/tasks', [TugasController::class, 'index'])->name('tasks.index');

    // Route::get('/tasks/NAMA_FILE_TAMPILAN_TUGAS.php', function () { return view('NAMA_VIEW_TUGAS'); })->name('tasks.page');
    Route::post('/tasks', [TugasController::class, 'store'])->name('tasks.store');

    // Route::get('/tasks/{id}/NAMA_FILE_TAMPILAN_TUGAS.php', function () { return view('NAMA_VIEW_TUGAS'); })->name('tasks.page');
    Route::get('/tasks/{id}', [TugasController::class, 'show'])->whereNumber('id')->name('tasks.show');

    // Route::get('/tasks/{id}/NAMA_FILE_TAMPILAN_TUGAS.php', function () { return view('NAMA_VIEW_TUGAS'); })->name('tasks.page');
    Route::patch('/tasks/{id}', [TugasController::class, 'update'])->whereNumber('id')->name('tasks.update');

    // Route::get('/tasks/{id}/complete/NAMA_FILE_TAMPILAN_TUGAS.php', function () { return view('NAMA_VIEW_TUGAS'); })->name('tasks.page');
    Route::patch('/tasks/{id}/complete', [TugasController::class, 'tandaiSelesai'])->whereNumber('id')->name('tasks.complete');

    // Route::get('/tasks/{id}/NAMA_FILE_TAMPILAN_TUGAS.php', function () { return view('NAMA_VIEW_TUGAS'); })->name('tasks.page');
    Route::delete('/tasks/{id}', [TugasController::class, 'destroy'])->whereNumber('id')->name('tasks.destroy');


    // AVAILABILITY MANAGEMENT

    // Route::get('/availability/NAMA_FILE_TAMPILAN_AVAILABILITY.php', function () { return view('NAMA_VIEW_AVAILABILITY'); })->name('availability.page');
    Route::get('/availability', [KetersediaanController::class, 'index'])->name('availability.index');

    // Route::get('/availability/weekly/NAMA_FILE_TAMPILAN_AVAILABILITY.php', function () { return view('NAMA_VIEW_AVAILABILITY'); })->name('availability.page');
    Route::post('/availability/weekly', [KetersediaanController::class, 'storeMingguan'])->name('availability.weekly.store');

    // Route::get('/availability/weekly/{id}/NAMA_FILE_TAMPILAN_AVAILABILITY.php', function () { return view('NAMA_VIEW_AVAILABILITY'); })->name('availability.page');
    Route::patch('/availability/weekly/{id}', [KetersediaanController::class, 'updateMingguan'])->whereNumber('id')->name('availability.weekly.update');

    // Route::get('/availability/weekly/{id}/NAMA_FILE_TAMPILAN_AVAILABILITY.php', function () { return view('NAMA_VIEW_AVAILABILITY'); })->name('availability.page');
    Route::delete('/availability/weekly/{id}', [KetersediaanController::class, 'destroyMingguan'])->whereNumber('id')->name('availability.weekly.destroy');

    // Route::get('/availability/exceptions/NAMA_FILE_TAMPILAN_AVAILABILITY.php', function () { return view('NAMA_VIEW_AVAILABILITY'); })->name('availability.page');
    Route::post('/availability/exceptions', [KetersediaanController::class, 'storePengecualian'])->name('availability.exceptions.store');

    // Route::get('/availability/exceptions/{id}/NAMA_FILE_TAMPILAN_AVAILABILITY.php', function () { return view('NAMA_VIEW_AVAILABILITY'); })->name('availability.page');
    Route::patch('/availability/exceptions/{id}', [KetersediaanController::class, 'updatePengecualian'])->whereNumber('id')->name('availability.exceptions.update');

    // Route::get('/availability/exceptions/{id}/NAMA_FILE_TAMPILAN_AVAILABILITY.php', function () { return view('NAMA_VIEW_AVAILABILITY'); })->name('availability.page');
    Route::delete('/availability/exceptions/{id}', [KetersediaanController::class, 'destroyPengecualian'])->whereNumber('id')->name('availability.exceptions.destroy');


    // SCHEDULE PLANNER

    // Route::get('/schedule/NAMA_FILE_TAMPILAN_SCHEDULE.php', function () { return view('NAMA_VIEW_SCHEDULE'); })->name('schedule.page');
    Route::get('/schedule', [JadwalController::class, 'index'])->name('schedule.index');

    // Route::get('/schedule/rebuild/NAMA_FILE_TAMPILAN_SCHEDULE.php', function () { return view('NAMA_VIEW_SCHEDULE'); })->name('schedule.page');
    Route::post('/schedule/rebuild', [JadwalController::class, 'rekomendasi'])->name('schedule.rebuild');


    // FOCUS / POMODORO

    // Route::get('/focus-sessions/recommendations/NAMA_FILE_TAMPILAN_FOCUS_SESSIONS.php', function () { return view('NAMA_VIEW_FOCUS_SESSIONS'); })->name('focus-sessions.page');
    Route::get('/focus-sessions/recommendations', [SesiPomodoroController::class, 'rekomendasi'])->name('focus-sessions.recommendations');

    // Route::get('/focus-sessions/NAMA_FILE_TAMPILAN_FOCUS_SESSIONS.php', function () { return view('NAMA_VIEW_FOCUS_SESSIONS'); })->name('focus-sessions.page');
    Route::get('/focus-sessions', [SesiPomodoroController::class, 'index'])->name('focus-sessions.index');

    // Route::get('/focus-sessions/NAMA_FILE_TAMPILAN_FOCUS_SESSIONS.php', function () { return view('NAMA_VIEW_FOCUS_SESSIONS'); })->name('focus-sessions.page');
    Route::post('/focus-sessions', [SesiPomodoroController::class, 'store'])->name('focus-sessions.store');

    // Route::get('/focus-sessions/{id}/complete/NAMA_FILE_TAMPILAN_FOCUS_SESSIONS.php', function () { return view('NAMA_VIEW_FOCUS_SESSIONS'); })->name('focus-sessions.page');
    Route::patch('/focus-sessions/{id}/complete', [SesiPomodoroController::class, 'selesaikan'])->whereNumber('id')->name('focus-sessions.complete');

    // Route::get('/focus-sessions/{id}/cancel/NAMA_FILE_TAMPILAN_FOCUS_SESSIONS.php', function () { return view('NAMA_VIEW_FOCUS_SESSIONS'); })->name('focus-sessions.page');
    Route::patch('/focus-sessions/{id}/cancel', [SesiPomodoroController::class, 'batalkan'])->whereNumber('id')->name('focus-sessions.cancel');

    // Route::get('/focus-sessions/{id}/NAMA_FILE_TAMPILAN_FOCUS_SESSIONS.php', function () { return view('NAMA_VIEW_FOCUS_SESSIONS'); })->name('focus-sessions.page');
    Route::delete('/focus-sessions/{id}', [SesiPomodoroController::class, 'destroy'])->whereNumber('id')->name('focus-sessions.destroy');
});