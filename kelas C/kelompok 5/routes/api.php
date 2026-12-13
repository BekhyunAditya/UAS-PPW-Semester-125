<?php

use App\Http\Controllers\Api\ApiController;
use Illuminate\Support\Facades\Route;

// Autentikasi & Profil
Route::post('/auth/register', [ApiController::class, 'register']);
Route::post('/auth/login', [ApiController::class, 'login']);
Route::post('/auth/logout', [ApiController::class, 'logout']);
Route::get('/user/profile', [ApiController::class, 'profile']);

// Kategori & Resep (CRUD)
Route::get('/categories', [ApiController::class, 'categories']);
Route::get('/recipes', [ApiController::class, 'recipes']);
Route::get('/recipes/{id}', [ApiController::class, 'showRecipe']);
Route::post('/recipes', [ApiController::class, 'storeRecipe']);
Route::put('/recipes/{id}', [ApiController::class, 'updateRecipe']);
Route::delete('/recipes/{id}', [ApiController::class, 'destroyRecipe']);

// Membership & Verifikasi Admin
Route::get('/membership/plans', [ApiController::class, 'plans']);
Route::post('/membership/subscribe', [ApiController::class, 'subscribe']);
Route::put('/admin/transactions/{id}/approve', [ApiController::class, 'approveTransaction']);
Route::put('/admin/transactions/{id}/reject', [ApiController::class, 'rejectTransaction']);

// Bookmark & Ulasan Resep
Route::get('/bookmarks', [ApiController::class, 'bookmarks']);
Route::post('/bookmarks/{recipeId}', [ApiController::class, 'toggleBookmark']);
Route::get('/recipes/{id}/reviews', [ApiController::class, 'reviews']);
Route::post('/recipes/{id}/reviews', [ApiController::class, 'storeReview']);