<?php

use App\Http\Controllers\Web\AdminDashboardController;
use App\Http\Controllers\Web\AdminMenuController;
use App\Http\Controllers\Web\AuthWebController;
use App\Http\Controllers\Web\KatalogController;
use App\Http\Controllers\Web\OrderWebController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes (Blade + Session Auth) - KantinKuy Preorder
|--------------------------------------------------------------------------
| Pemisahan jalur Web secara jelas:
| - Publik/Utama : Katalog menu (juga mendukung pencarian & filter kategori)
| - Guest        : Login & Register pembeli (Admin tidak punya registrasi publik)
| - Pembeli      : Checkout, Live Queue, Riwayat Pesanan, dan Pembatalan
| - Admin/Dapur  : Seluruh prefix /admin/* diproteksi middleware auth + role:admin (403)
*/

// Halaman utama katalog menu KantinKuy
Route::get('/', [KatalogController::class, 'index'])->name('home');

// Autentikasi untuk tamu (belum login)
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthWebController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthWebController::class, 'login'])->name('login.attempt');

    Route::get('/register', [AuthWebController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthWebController::class, 'register'])->name('register.store');
});

// Logout untuk semua pengguna yang sudah login (Pembeli maupun Admin)
Route::post('/logout', [AuthWebController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Route khusus Pembeli (Web Blade + Fetch API berbasis Session Auth)
Route::middleware(['auth', 'role:pembeli'])->group(function (): void {
    Route::post('/orders', [OrderWebController::class, 'store'])->name('orders.store');
    Route::get('/orders/active', [OrderWebController::class, 'activeQueue'])->name('orders.active');
    Route::get('/riwayat', [OrderWebController::class, 'history'])->name('orders.history');
    Route::delete('/orders/{order}', [OrderWebController::class, 'cancel'])->name('orders.cancel');
});

// Route khusus Admin / Dapur (wajib mengembalikan 403 Forbidden jika diakses Pembeli)
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:admin'])
    ->group(function (): void {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::patch('/orders/{order}/status', [AdminDashboardController::class, 'updateStatus'])->name('orders.status');

        Route::get('/menus', [AdminMenuController::class, 'index'])->name('menus.index');
        Route::post('/menus', [AdminMenuController::class, 'store'])->name('menus.store');
        Route::put('/menus/{menu}', [AdminMenuController::class, 'update'])->name('menus.update');
        Route::patch('/menus/{menu}/toggle', [AdminMenuController::class, 'toggleAvailability'])->name('menus.toggle');
        Route::delete('/menus/{menu}', [AdminMenuController::class, 'destroy'])->name('menus.destroy');
    });
