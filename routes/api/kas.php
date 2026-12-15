<?php

use App\Http\Controllers\Api\KasController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', EnsureUserIsActive::class])->group(function () {
    Route::get('/kategori-kas', [KasController::class, 'kategori']);
    Route::post('/kategori-kas', [KasController::class, 'storeKategori']);
    Route::patch('/kategori-kas/{id}', [KasController::class, 'updateKategori'])->whereNumber('id');
    Route::delete('/kategori-kas/{id}', [KasController::class, 'destroyKategori'])->whereNumber('id');

    Route::prefix('kas')->group(function () {
        Route::get('/', [KasController::class, 'index']);
        Route::post('/', [KasController::class, 'store']);
        Route::get('/{id}', [KasController::class, 'show'])->whereNumber('id');
        Route::patch('/{id}', [KasController::class, 'update'])->whereNumber('id');
        Route::delete('/{id}', [KasController::class, 'destroy'])->whereNumber('id');
    });
});
