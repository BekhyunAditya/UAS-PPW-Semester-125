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

// Semua route ini sementara untuk pengujian lokal.
// TODO: Sesuaikan endpoint setelah kontrak REST API kelompok final.
Route::prefix('uji')->group(function () {

     // PENDAFTARAN
    Route::post('/daftar', [PendaftaranController::class, 'store']);


    // LOGIN & LOGOUT
    Route::post('/login', [AutentikasiController::class, 'login']);

    Route::middleware('cek.login')->group(function () {
        // TUGAS
        Route::get('/tugas', [TugasController::class, 'index']);
        Route::post('/tugas', [TugasController::class, 'store']);
        Route::get('/tugas/{id}', [TugasController::class, 'show']);
        Route::put('/tugas/{id}', [TugasController::class, 'update']);
        Route::patch('/tugas/{id}', [TugasController::class, 'update']);
        Route::delete('/tugas/{id}', [TugasController::class, 'destroy']);


        // SESI POMODORO
        Route::get('/pomodoro', [SesiPomodoroController::class, 'index']);
        Route::post('/pomodoro', [SesiPomodoroController::class, 'store']);
        Route::get('/pomodoro/{id}', [SesiPomodoroController::class, 'show']);
        Route::put('/pomodoro/{id}', [SesiPomodoroController::class, 'update']);
        Route::patch('/pomodoro/{id}', [SesiPomodoroController::class, 'update']);
        Route::delete('/pomodoro/{id}', [SesiPomodoroController::class, 'destroy']);


        // KETERSEDIAAN WAKTU
        Route::get('/ketersediaan', [KetersediaanController::class, 'index']);
        Route::post('/ketersediaan', [KetersediaanController::class, 'store']);
        Route::get('/ketersediaan/{id}', [KetersediaanController::class, 'show']);
        Route::put('/ketersediaan/{id}', [KetersediaanController::class, 'update']);
        Route::patch('/ketersediaan/{id}', [KetersediaanController::class, 'update']);
        Route::delete('/ketersediaan/{id}', [KetersediaanController::class, 'destroy']);


        // JADWAL
        Route::get('/jadwal', [JadwalController::class, 'index']);
        Route::get('/jadwal/rekomendasi', [JadwalController::class, 'rekomendasi']);

        // Dashboard Summary
        Route::get('/dashboard', [DashboardController::class, 'index']);

        // Filter Tugas
        Route::get('/filter-tugas', [FilterTugasController::class, 'index']);
        
        //LOGOUT
        Route::post('/logout', [AutentikasiController::class, 'logout']);
    });

});