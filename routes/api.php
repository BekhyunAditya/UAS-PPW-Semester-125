<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/me', [AuthController::class, 'me'])
        ->middleware(EnsureUserIsActive::class);

    Route::middleware(['role:ADMIN', EnsureUserIsActive::class])
        ->prefix('akun')
        ->group(function () {
            Route::get('/', [AccountController::class, 'index']);
            Route::post('/', [AccountController::class, 'store']);
            Route::patch('/{id}', [AccountController::class, 'update'])->whereNumber('id');
        });
});
