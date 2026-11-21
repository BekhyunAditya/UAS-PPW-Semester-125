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

    // Kemungkinan route yang digunakan untuk menampilkan halaman login:
    // Route::get('/login', function () { return view('auth.login'); })->name('login');

    Route::get('/login', function () { return view('auth.login'); })->name('login');

    Route::post('/login', [AutentikasiController::class, 'login'])->name('login.store');

    // Kemungkinan route yang digunakan untuk menampilkan halaman register:
    // Route::get('/register', function () { return view('auth.register'); })->name('register');

    Route::get('/register', function () { return view('auth.register'); })->name('register');

    Route::post('/register', [PendaftaranController::class, 'store'])->name('register.store');
});

Route::middleware('auth')->group(function () {

    // LOGOUT
    Route::post('/logout', [AutentikasiController::class, 'logout'])->name('logout');

    // DASHBOARD

    // Kemungkinan route yang digunakan untuk menampilkan halaman Dashboard:
    // Route::get('/dashboard', function () { return view('NAMA_VIEW_DASHBOARD'); })->name('dashboard');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // TASK MANAGEMENT

    // Kemungkinan route yang digunakan untuk menampilkan halaman daftar tugas:
    // Route::get('/tasks', function () { return view('NAMA_VIEW_DAFTAR_TUGAS'); })->name('tasks.index');

    Route::get('/tasks', [TugasController::class, 'index'])->name('tasks.index');

    // Route ini memproses penambahan tugas melalui Backend.
    // Jika halaman form tambah tugas membutuhkan route khusus, kemungkinan:
    // Route::get('/tasks/create', function () { return view('NAMA_VIEW_TAMBAH_TUGAS'); })->name('tasks.create');

    Route::post('/tasks', [TugasController::class, 'store'])->name('tasks.store');

    // Kemungkinan route yang digunakan untuk menampilkan halaman detail tugas:
    // Route::get('/tasks/{id}', function ($id) { return view('NAMA_VIEW_DETAIL_TUGAS'); })->whereNumber('id')->name('tasks.show');

    Route::get('/tasks/{id}', [TugasController::class, 'show'])->whereNumber('id')->name('tasks.show');

    // Route ini memproses perubahan data tugas melalui Backend.
    // Jika form edit memiliki halaman khusus, kemungkinan:
    // Route::get('/tasks/{id}/edit', function ($id) { return view('NAMA_VIEW_EDIT_TUGAS'); })->whereNumber('id')->name('tasks.edit');

    Route::patch('/tasks/{id}', [TugasController::class, 'update'])->whereNumber('id')->name('tasks.update');

    // Route ini memproses perubahan status tugas menjadi selesai melalui Backend.
    Route::patch('/tasks/{id}/complete', [TugasController::class, 'tandaiSelesai'])->whereNumber('id')->name('tasks.complete');

    // Route ini memproses penghapusan tugas melalui Backend.
    Route::delete('/tasks/{id}', [TugasController::class, 'destroy'])->whereNumber('id')->name('tasks.destroy');

    // FILTER TUGAS

    // Kemungkinan jika filter memiliki halaman sendiri yang menampilkan view:
    // Route::get('/tasks/filter', function () { return view('NAMA_VIEW_FILTER_TUGAS'); })->name('tasks.filter');

    Route::get('/tasks/filter', [FilterTugasController::class, 'index'])->name('tasks.filter');

    // AVAILABILITY MANAGEMENT

    // Kemungkinan route yang digunakan untuk menampilkan halaman ketersediaan:
    // Route::get('/availability', function () { return view('NAMA_VIEW_KETERSEDIAAN'); })->name('availability.index');

    Route::get('/availability', [KetersediaanController::class, 'index'])->name('availability.index');

    // Route ini memproses penambahan ketersediaan mingguan melalui Backend.
    Route::post('/availability/weekly', [KetersediaanController::class, 'storeMingguan'])->name('availability.weekly.store');

    // Route ini memproses perubahan ketersediaan mingguan melalui Backend.
    Route::patch('/availability/weekly/{id}', [KetersediaanController::class, 'updateMingguan'])->whereNumber('id')->name('availability.weekly.update');

    // Route ini memproses penghapusan ketersediaan mingguan melalui Backend.
    Route::delete('/availability/weekly/{id}', [KetersediaanController::class, 'destroyMingguan'])->whereNumber('id')->name('availability.weekly.destroy');

    // Route ini memproses penambahan pengecualian ketersediaan melalui Backend.
    Route::post('/availability/exceptions', [KetersediaanController::class, 'storePengecualian'])->name('availability.exceptions.store');

    // Route ini memproses perubahan pengecualian ketersediaan melalui Backend.
    Route::patch('/availability/exceptions/{id}', [KetersediaanController::class, 'updatePengecualian'])->whereNumber('id')->name('availability.exceptions.update');

    // Route ini memproses penghapusan pengecualian ketersediaan melalui Backend.
    Route::delete('/availability/exceptions/{id}', [KetersediaanController::class, 'destroyPengecualian'])->whereNumber('id')->name('availability.exceptions.destroy');

    // SCHEDULE PLANNER

    // Kemungkinan route yang digunakan untuk menampilkan halaman jadwal:
    // Route::get('/schedule', function () { return view('NAMA_VIEW_JADWAL'); })->name('schedule.index');

    Route::get('/schedule', [JadwalController::class, 'index'])->name('schedule.index');

    // Route ini memproses pembuatan ulang rekomendasi jadwal melalui Backend.
    Route::post('/schedule/rebuild', [JadwalController::class, 'rekomendasi'])->name('schedule.rebuild');

    // FOCUS / POMODORO

    // Kemungkinan jika rekomendasi sesi fokus ditampilkan sebagai halaman tersendiri:
    // Route::get('/focus-sessions/recommendations', function () { return view('NAMA_VIEW_REKOMENDASI_SESI_FOKUS'); })->name('focus-sessions.recommendations');

    Route::get('/focus-sessions/recommendations', [SesiPomodoroController::class, 'rekomendasi'])->name('focus-sessions.recommendations');

    // Kemungkinan route yang digunakan untuk menampilkan halaman sesi fokus:
    // Route::get('/focus-sessions', function () { return view('NAMA_VIEW_SESI_FOKUS'); })->name('focus-sessions.index');

    Route::get('/focus-sessions', [SesiPomodoroController::class, 'index'])->name('focus-sessions.index');

    // Route ini memproses pembuatan sesi fokus melalui Backend.
    Route::post('/focus-sessions', [SesiPomodoroController::class, 'store'])->name('focus-sessions.store');

    // Route ini memproses penyelesaian sesi fokus melalui Backend.
    Route::patch('/focus-sessions/{id}/complete', [SesiPomodoroController::class, 'selesaikan'])->whereNumber('id')->name('focus-sessions.complete');

    // Route ini memproses pembatalan sesi fokus melalui Backend.
    Route::patch('/focus-sessions/{id}/cancel', [SesiPomodoroController::class, 'batalkan'])->whereNumber('id')->name('focus-sessions.cancel');

    // Route ini memproses penghapusan sesi fokus melalui Backend.
    Route::delete('/focus-sessions/{id}', [SesiPomodoroController::class, 'destroy'])->whereNumber('id')->name('focus-sessions.destroy');
});