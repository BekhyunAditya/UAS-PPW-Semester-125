<?php

use App\Http\Controllers\Api\ProgramKerjaController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::prefix('proker')->group(function () {
    Route::get('/', [ProgramKerjaController::class, 'index']);
    Route::get('/{id}', [ProgramKerjaController::class, 'show'])->whereNumber('id');
    Route::get('/{id}/gambar', [ProgramKerjaController::class, 'gambar'])->whereNumber('id')->name('api.proker.gambar');

    Route::middleware(['auth:sanctum', 'role:ADMIN', EnsureUserIsActive::class])->group(function () {
        Route::post('/', [ProgramKerjaController::class, 'store']);
        Route::patch('/{program}', [ProgramKerjaController::class, 'update'])->whereNumber('program');
        Route::delete('/{program}', [ProgramKerjaController::class, 'destroy'])->whereNumber('program');
    });
});
