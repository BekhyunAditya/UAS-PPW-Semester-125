<?php

use App\Http\Controllers\Api\DanusController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::prefix('danus')->group(function () {
    Route::get('/menu', [DanusController::class, 'indexMenu']);
    Route::get('/pengaturan', [DanusController::class, 'showPengaturan']);
    Route::post('/pesanan', [DanusController::class, 'storePesanan']);
    Route::post('/pesanan/{kode}/bukti', [DanusController::class, 'uploadBuktiPesanan']);
    Route::get('/pesanan/{kodeOrId}', [DanusController::class, 'showPesanan']);

    Route::middleware(['auth:sanctum', EnsureUserIsActive::class])->group(function () {
        Route::post('/menu', [DanusController::class, 'storeMenu']);
        Route::match(['patch', 'post'], '/menu/{id}', [DanusController::class, 'updateMenu'])->whereNumber('id');
        Route::delete('/menu/{id}', [DanusController::class, 'deactivateMenu'])->whereNumber('id');

        Route::match(['patch', 'post'], '/pengaturan', [DanusController::class, 'updatePengaturan']);
        Route::get('/rekap', [DanusController::class, 'rekap']);

        Route::get('/pesanan', [DanusController::class, 'indexPesanan']);
        Route::get('/pesanan/{id}/bukti', [DanusController::class, 'buktiPesanan'])->whereNumber('id');
        Route::post('/pesanan/{id}/catat-kas', [DanusController::class, 'catatKasPesanan'])->whereNumber('id');
        Route::patch('/pesanan/{id}', [DanusController::class, 'updatePesanan'])->whereNumber('id');
    });
});
