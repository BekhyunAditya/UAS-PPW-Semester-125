<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\TugasController;
use App\Http\Controllers\SesiPomodoroController;
use App\Http\Controllers\KetersediaanController;
use App\Http\Controllers\JadwalController;
use App\Http\Controllers\PendaftaranController;
use App\Http\Controllers\AutentikasiController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FilterTugasController;

// Seluruh route ini masih digunakan untuk pengujian lokal.
// Endpoint dan HTTP method final mengikuti kesepakatan kontrak REST API kelompok.
Route::prefix('uji')->group(function () {

    // PENDAFTARAN DAN LOGIN: dapat diakses tanpa Session login.
    Route::post('/daftar', [PendaftaranController::class, 'store']);
    Route::post('/login', [AutentikasiController::class, 'login']);

    // Fitur yang membutuhkan Session login.
    Route::middleware('cek.login')->group(function () {

        // LOGOUT
        Route::post('/logout', [AutentikasiController::class, 'logout']);

        // TUGAS
        Route::get('/tugas', [TugasController::class, 'index']);
        Route::post('/tugas', [TugasController::class, 'store']);
        Route::get('/tugas/{id}', [TugasController::class, 'show']);
        Route::patch('/tugas/{id}', [TugasController::class, 'update']);
        Route::delete('/tugas/{id}', [TugasController::class, 'destroy']);

        // SESI POMODORO
        Route::get('/pomodoro', [SesiPomodoroController::class, 'index']);
        Route::post('/pomodoro', [SesiPomodoroController::class, 'store']);
        Route::get('/pomodoro/{id}', [SesiPomodoroController::class, 'show']);
        Route::patch('/pomodoro/{id}', [SesiPomodoroController::class, 'update']);
        Route::delete('/pomodoro/{id}', [SesiPomodoroController::class, 'destroy']);

        // KETERSEDIAAN WAKTU
        Route::get('/ketersediaan', [KetersediaanController::class, 'index']);
        Route::post('/ketersediaan', [KetersediaanController::class, 'store']);
        Route::get('/ketersediaan/{id}', [KetersediaanController::class, 'show']);
        Route::patch('/ketersediaan/{id}', [KetersediaanController::class, 'update']);
        Route::delete('/ketersediaan/{id}', [KetersediaanController::class, 'destroy']);

        // JADWAL
        Route::get('/jadwal', [JadwalController::class, 'index']);

        // Rekomendasi menghitung ulang dan menyimpan perubahan jadwal ke Session,
        // sehingga menggunakan POST untuk route pengujian ini.
        Route::post('/jadwal/rekomendasi', [JadwalController::class, 'rekomendasi']);

        // DASHBOARD SUMMARY
        Route::get('/dashboard', [DashboardController::class, 'index']);

        // FILTER TUGAS
        Route::get('/filter-tugas', [FilterTugasController::class, 'index']);
    });
});
