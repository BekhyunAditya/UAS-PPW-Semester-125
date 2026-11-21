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

    Route::post('/login', [AutentikasiController::class, 'login'])->name('login.store');

    Route::get('/register', function () { return view('auth.register'); })->name('register');

    Route::post('/register', [PendaftaranController::class, 'store'])->name('register.store');
});


Route::middleware('auth')->group(function () {

    // LOGOUT
    Route::post('/logout', [AutentikasiController::class, 'logout'])->name('logout');


    // DASHBOARD

    // Kemungkinan jika halaman Dashboard langsung menggunakan Blade:
    // Route::get('/dashboard', function () { return view('NAMA_VIEW_DASHBOARD'); })->name('dashboard');

    // Kemungkinan jika halaman Dashboard menggunakan Route::view:
    // Route::view('/dashboard', 'NAMA_VIEW_DASHBOARD')->name('dashboard');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');


    // TASK MANAGEMENT

    // Kemungkinan jika halaman daftar tugas langsung menggunakan Blade:
    // Route::get('/tasks', function () { return view('NAMA_VIEW_DAFTAR_TUGAS'); })->name('tasks.index');

    // Kemungkinan jika halaman daftar tugas hanya menggunakan Route::view:
    // Route::view('/tasks', 'NAMA_VIEW_DAFTAR_TUGAS')->name('tasks.index');

    Route::get('/tasks', [TugasController::class, 'index'])->name('tasks.index');

    // POST digunakan untuk proses penambahan data tugas, bukan membuka halaman.
    Route::post('/tasks', [TugasController::class, 'store'])->name('tasks.store');


    // Kemungkinan jika detail tugas memiliki halaman Blade tersendiri:
    // Route::get('/tasks/{id}', function ($id) { return view('NAMA_VIEW_DETAIL_TUGAS'); })->whereNumber('id')->name('tasks.show');

    Route::get('/tasks/{id}', [TugasController::class, 'show'])->whereNumber('id')->name('tasks.show');

    Route::patch('/tasks/{id}', [TugasController::class, 'update'])->whereNumber('id')->name('tasks.update');

    Route::patch('/tasks/{id}/complete', [TugasController::class, 'tandaiSelesai'])->whereNumber('id')->name('tasks.complete');

    Route::delete('/tasks/{id}', [TugasController::class, 'destroy'])->whereNumber('id')->name('tasks.destroy');


    // FILTER TUGAS

    // Kemungkinan jika filter tugas memiliki halaman Blade tersendiri:
    // Route::get('/tasks/filter', function () { return view('NAMA_VIEW_FILTER_TUGAS'); })->name('tasks.filter');

    Route::get('/tasks/filter', [FilterTugasController::class, 'index'])->name('tasks.filter');


    // AVAILABILITY MANAGEMENT

    // Kemungkinan jika pengaturan ketersediaan memiliki halaman Blade:
    // Route::get('/availability', function () { return view('NAMA_VIEW_KETERSEDIAAN'); })->name('availability.index');

    // Kemungkinan jika halaman tersebut hanya membutuhkan Route::view:
    // Route::view('/availability', 'NAMA_VIEW_KETERSEDIAAN')->name('availability.index');

    Route::get('/availability', [KetersediaanController::class, 'index'])->name('availability.index');

    Route::post('/availability/weekly', [KetersediaanController::class, 'storeMingguan'])->name('availability.weekly.store');

    Route::patch('/availability/weekly/{id}', [KetersediaanController::class, 'updateMingguan'])->whereNumber('id')->name('availability.weekly.update');

    Route::delete('/availability/weekly/{id}', [KetersediaanController::class, 'destroyMingguan'])->whereNumber('id')->name('availability.weekly.destroy');

    Route::post('/availability/exceptions', [KetersediaanController::class, 'storePengecualian'])->name('availability.exceptions.store');

    Route::patch('/availability/exceptions/{id}', [KetersediaanController::class, 'updatePengecualian'])->whereNumber('id')->name('availability.exceptions.update');

    Route::delete('/availability/exceptions/{id}', [KetersediaanController::class, 'destroyPengecualian'])->whereNumber('id')->name('availability.exceptions.destroy');


    // SCHEDULE PLANNER

    // Kemungkinan jika halaman jadwal langsung menggunakan Blade:
    // Route::get('/schedule', function () { return view('NAMA_VIEW_JADWAL'); })->name('schedule.index');

    Route::get('/schedule', [JadwalController::class, 'index'])->name('schedule.index');

    Route::post('/schedule/rebuild', [JadwalController::class, 'rekomendasi'])->name('schedule.rebuild');


    // FOCUS / POMODORO

    // Endpoint rekomendasi ini dapat tetap ditangani Controller jika hanya menyediakan data rekomendasi:
    // Route::get('/focus-sessions/recommendations', [SesiPomodoroController::class, 'rekomendasi'])->name('focus-sessions.recommendations');

    Route::get('/focus-sessions/recommendations', [SesiPomodoroController::class, 'rekomendasi'])->name('focus-sessions.recommendations');


    // Kemungkinan jika halaman sesi fokus menggunakan Blade:
    // Route::get('/focus-sessions', function () { return view('NAMA_VIEW_SESI_FOKUS'); })->name('focus-sessions.index');

    Route::get('/focus-sessions', [SesiPomodoroController::class, 'index'])->name('focus-sessions.index');

    Route::post('/focus-sessions', [SesiPomodoroController::class, 'store'])->name('focus-sessions.store');

    Route::patch('/focus-sessions/{id}/complete', [SesiPomodoroController::class, 'selesaikan'])->whereNumber('id')->name('focus-sessions.complete');

    Route::patch('/focus-sessions/{id}/cancel', [SesiPomodoroController::class, 'batalkan'])->whereNumber('id')->name('focus-sessions.cancel');

    Route::delete('/focus-sessions/{id}', [SesiPomodoroController::class, 'destroy'])->whereNumber('id')->name('focus-sessions.destroy');
});