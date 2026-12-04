<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\MenuApiController;
use App\Http\Controllers\Api\OrderApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| REST API Routes (/api/*) - KantinKuy Preorder
|--------------------------------------------------------------------------
| Seluruh route di file ini otomatis mendapat prefix `/api` dan middleware
| `ForceJsonResponse` (didaftarkan di bootstrap/app.php) agar semua respons
| selalu berformat JSON yang konsisten untuk pengujian Postman & Fetch API.
*/

// =========================================================================
// 1. ENDPOINT PUBLIK (Tanpa Bearer Token)
// =========================================================================
Route::post('/register', [AuthApiController::class, 'register'])->name('api.register');
Route::post('/login', [AuthApiController::class, 'login'])->name('api.login');
Route::get('/menus', [MenuApiController::class, 'index'])->name('api.menus.index');

// =========================================================================
// 2. ENDPOINT TERPROTEKSI SANCTUM (Wajib Header: Authorization: Bearer <token>)
// =========================================================================
Route::middleware('auth:sanctum')->group(function (): void {
    // Profil & Logout pengguna terautentikasi
    Route::get('/me', [AuthApiController::class, 'me'])->name('api.me');
    Route::post('/logout', [AuthApiController::class, 'logout'])->name('api.logout');

    // Daftar & Detail antrean pesanan (dapat diakses Pembeli pemilik pesanan atau Admin)
    Route::middleware('role:pembeli,admin')->group(function (): void {
        Route::get('/orders', [OrderApiController::class, 'index'])->name('api.orders.index');
        Route::get('/orders/{kode}', [OrderApiController::class, 'show'])->name('api.orders.show');
    });

    // Khusus Pembeli: buat pesanan preorder & batalkan pesanan (jika status masih 'diterima')
    Route::middleware('role:pembeli')->group(function (): void {
        Route::post('/orders', [OrderApiController::class, 'store'])->name('api.orders.store');
        Route::delete('/orders/{kode}', [OrderApiController::class, 'destroy'])->name('api.orders.destroy');
    });

    // Khusus Admin / Dapur: CRUD Menu & Update status antrean (403 Forbidden jika diakses Pembeli)
    Route::middleware('role:admin')->group(function (): void {
        Route::post('/menus', [MenuApiController::class, 'store'])->name('api.menus.store');
        Route::put('/menus/{id}', [MenuApiController::class, 'update'])->name('api.menus.update');
        Route::delete('/menus/{id}', [MenuApiController::class, 'destroy'])->name('api.menus.destroy');

        Route::patch('/orders/{kode}/status', [OrderApiController::class, 'updateStatus'])->name('api.orders.update-status');
    });
});
