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
Route::get('/', function () { return view('welcome'); })->name('home');


// LOGIN DAN REGISTER
Route::middleware('guest')->group(function () {
    Route::get('/login', function () { return view('auth.login'); })->name('login');

    Route::post('/login', [AutentikasiController::class, 'login'])->name('login.store');

    Route::get('/register', function () { return view('auth.register'); })->name('register');

    Route::post('/register', [PendaftaranController::class, 'store'])->name('register.store');
});


Route::middleware('auth')->group(function () {

    // LOGOUT
    Route::post('/logout', [AutentikasiController::class, 'logout'])->name('logout');


    // DASHBOARD
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');


    // TASK MANAGEMENT

    Route::get('/tasks/page', function () { return view('tasks.index'); })->name('tasks.page');
    Route::get('/tasks/filter', [FilterTugasController::class, 'index'])->name('tasks.filter');

    Route::get('/tasks', [TugasController::class, 'index'])->name('tasks.index');

    Route::post('/tasks', [TugasController::class, 'store'])->name('tasks.store');

    Route::get('/tasks/{id}', [TugasController::class, 'show'])->whereNumber('id')->name('tasks.show');

    Route::patch('/tasks/{id}', [TugasController::class, 'update'])->whereNumber('id')->name('tasks.update');

    Route::patch('/tasks/{id}/complete', [TugasController::class, 'tandaiSelesai'])->whereNumber('id')->name('tasks.complete');

    Route::delete('/tasks/{id}', [TugasController::class, 'destroy'])->whereNumber('id')->name('tasks.destroy');


    // AVAILABILITY MANAGEMENT

    Route::get('/availability/page', function () { return view('availability.index'); })->name('availability.page');
    Route::get('/availability', [KetersediaanController::class, 'index'])->name('availability.index');

    Route::post('/availability/weekly', [KetersediaanController::class, 'storeMingguan'])->name('availability.weekly.store');

    Route::patch('/availability/weekly/{id}', [KetersediaanController::class, 'updateMingguan'])->whereNumber('id')->name('availability.weekly.update');

    Route::delete('/availability/weekly/{id}', [KetersediaanController::class, 'destroyMingguan'])->whereNumber('id')->name('availability.weekly.destroy');

    Route::post('/availability/exceptions', [KetersediaanController::class, 'storePengecualian'])->name('availability.exceptions.store');

    Route::patch('/availability/exceptions/{id}', [KetersediaanController::class, 'updatePengecualian'])->whereNumber('id')->name('availability.exceptions.update');

    Route::delete('/availability/exceptions/{id}', [KetersediaanController::class, 'destroyPengecualian'])->whereNumber('id')->name('availability.exceptions.destroy');


    // SCHEDULE PLANNER

    Route::get('/schedule/page', function () { return view('schedule.index'); })->name('schedule.page');
    Route::get('/schedule', [JadwalController::class, 'index'])->name('schedule.index');

    Route::post('/schedule/rebuild', [JadwalController::class, 'rekomendasi'])->name('schedule.rebuild');

    Route::delete('/schedule/{id}', [JadwalController::class, 'destroy'])->whereNumber('id')->name('schedule.destroy');


    // FOCUS / POMODORO

    Route::get('/focus-sessions/page', function () { return view('focus.index'); })->name('focus-sessions.page');
    Route::get('/focus-sessions/recommendations', [SesiPomodoroController::class, 'rekomendasi'])->name('focus-sessions.recommendations');

    Route::get('/focus-sessions', [SesiPomodoroController::class, 'index'])->name('focus-sessions.index');

    Route::post('/focus-sessions', [SesiPomodoroController::class, 'store'])->name('focus-sessions.store');

    Route::patch('/focus-sessions/{id}/complete', [SesiPomodoroController::class, 'selesaikan'])->whereNumber('id')->name('focus-sessions.complete');

    Route::patch('/focus-sessions/{id}/cancel', [SesiPomodoroController::class, 'batalkan'])->whereNumber('id')->name('focus-sessions.cancel');

    Route::delete('/focus-sessions/{id}', [SesiPomodoroController::class, 'destroy'])->whereNumber('id')->name('focus-sessions.destroy');
});