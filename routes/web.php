<?php

use App\Http\Controllers\AdminTransactionController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookmarkController;
use App\Http\Controllers\CreatorController;
use App\Http\Controllers\MembershipController;
use App\Http\Controllers\RecipeController;
use Illuminate\Support\Facades\Route;

Route::get('/stream/video/{filename}', function ($filename) {
    $path = public_path('uploads/videos/' . basename($filename));
    if (!file_exists($path)) {
        abort(404);
    }

    $size = filesize($path);
    $start = 0;
    $end = $size - 1;
    $status = 200;
    $headers = [
        'Content-Type' => 'video/mp4',
        'Accept-Ranges' => 'bytes',
        'Cache-Control' => 'public, max-age=3600',
    ];

    if (request()->hasHeader('Range')) {
        $range = request()->header('Range');
        if (preg_match('/bytes=(\d+)-(\d*)/', $range, $matches)) {
            $start = intval($matches[1]);
            if (!empty($matches[2])) {
                $end = intval($matches[2]);
            }
            $status = 206;
            $headers['Content-Range'] = "bytes {$start}-{$end}/{$size}";
        }
    }

    $length = $end - $start + 1;
    $headers['Content-Length'] = $length;

    return response()->stream(function () use ($path, $start, $length) {
        $stream = fopen($path, 'rb');
        fseek($stream, $start);
        $remaining = $length;
        while ($remaining > 0 && !feof($stream)) {
            $chunk = min(8192, $remaining);
            echo fread($stream, $chunk);
            flush();
            $remaining -= $chunk;
        }
        fclose($stream);
    }, $status, $headers);
})->name('video.stream');

Route::get('/', [RecipeController::class, 'index'])->name('home');
Route::get('/recipes/{id}', [RecipeController::class, 'show'])->name('recipes.show');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/membership/plans', [MembershipController::class, 'plans'])->name('plans');
Route::post('/membership/subscribe', [MembershipController::class, 'subscribe'])->name('subscribe');

Route::get('/bookmarks', [BookmarkController::class, 'index'])->name('bookmarks.index');
Route::post('/recipes/{id}/bookmark', [BookmarkController::class, 'toggle'])->name('bookmarks.toggle');

Route::post('/recipes/{id}/reviews', [App\Http\Controllers\ReviewController::class, 'store'])->name('reviews.store');
Route::delete('/reviews/{id}', [App\Http\Controllers\ReviewController::class, 'destroy'])->name('reviews.destroy');

// Studio Kreator (Tambah, Edit, Hapus Resep)
Route::get('/creator', [App\Http\Controllers\CreatorController::class, 'index'])->name('creator.index');
Route::post('/creator', [App\Http\Controllers\CreatorController::class, 'store'])->name('creator.store');
Route::get('/creator/{id}/edit', [App\Http\Controllers\CreatorController::class, 'edit'])->name('creator.edit');
Route::put('/creator/{id}', [App\Http\Controllers\CreatorController::class, 'update'])->name('creator.update');
Route::delete('/creator/{id}', [App\Http\Controllers\CreatorController::class, 'destroy'])->name('creator.destroy');

// Panel Admin & Kategori
Route::get('/admin/transactions', [App\Http\Controllers\AdminTransactionController::class, 'index'])->name('admin.transactions');
Route::post('/admin/transactions/{id}/approve', [App\Http\Controllers\AdminTransactionController::class, 'approve'])->name('admin.approve');
Route::post('/admin/transactions/{id}/reject', [App\Http\Controllers\AdminTransactionController::class, 'reject'])->name('admin.reject');
Route::post('/admin/categories', [App\Http\Controllers\AdminTransactionController::class, 'storeCategory'])->name('admin.categories.store');
Route::delete('/admin/categories/{id}', [App\Http\Controllers\AdminTransactionController::class, 'destroyCategory'])->name('admin.categories.destroy');

Route::get('/admin/transactions', [AdminTransactionController::class, 'index'])->name('admin.transactions');
Route::post('/admin/transactions/{id}/approve', [AdminTransactionController::class, 'approve'])->name('admin.approve');
Route::post('/admin/transactions/{id}/reject', [AdminTransactionController::class, 'reject'])->name('admin.reject');

Route::post('/admin/categories', [App\Http\Controllers\AdminTransactionController::class, 'storeCategory'])->name('admin.categories.store');
Route::delete('/admin/categories/{id}', [App\Http\Controllers\AdminTransactionController::class, 'destroyCategory'])->name('admin.categories.destroy');