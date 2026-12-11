<?php

use App\Http\Controllers\AdminTransactionController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookmarkController;
use App\Http\Controllers\MembershipController;
use App\Http\Controllers\RecipeController;
use Illuminate\Support\Facades\Route;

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

Route::get('/admin/transactions', [AdminTransactionController::class, 'index'])->name('admin.transactions');
Route::post('/admin/transactions/{id}/approve', [AdminTransactionController::class, 'approve'])->name('admin.approve');
Route::post('/admin/transactions/{id}/reject', [AdminTransactionController::class, 'reject'])->name('admin.reject');