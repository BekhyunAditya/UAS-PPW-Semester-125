<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AutentikasiController;
use App\Http\Controllers\FilterTugasController;
use App\Http\Controllers\PendaftaranController;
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
    Route::post('/logout', [AutentikasiController::class, 'logout'])->name('logout');

    // TASK MANAGEMENT
    Route::get('/tasks/filter', [FilterTugasController::class, 'index'])->name('tasks.filter');

    Route::get('/tasks', [TugasController::class, 'index'])->name('tasks.index');

    Route::post('/tasks', [TugasController::class, 'store'])->name('tasks.store');

    Route::get('/tasks/{id}', [TugasController::class, 'show'])->whereNumber('id')->name('tasks.show');

    Route::patch('/tasks/{id}', [TugasController::class, 'update'])->whereNumber('id')->name('tasks.update');

    Route::patch('/tasks/{id}/complete', [TugasController::class, 'tandaiSelesai'])->whereNumber('id')->name('tasks.complete');

    Route::delete('/tasks/{id}', [TugasController::class, 'destroy'])->whereNumber('id')->name('tasks.destroy');
});