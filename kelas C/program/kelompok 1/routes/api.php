<?php

use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\LapanganController;
use App\Http\Controllers\Api\PaymentController;
use Illuminate\Support\Facades\Route;

Route::get('/lapangan', [LapanganController::class, 'index']);
Route::get('/lapangan/{id}', [LapanganController::class, 'show']);

Route::get('/booking', [BookingController::class, 'index']);
Route::post('/booking', [BookingController::class, 'store']);
Route::patch('/booking/{id}', [BookingController::class, 'updateStatus']);

Route::post('/payment/qris', [PaymentController::class, 'createQris']);
Route::get('/payment/{id_booking}', [PaymentController::class, 'show']);
Route::post('/payment/{id_booking}/check', [PaymentController::class, 'checkStatus']);
Route::post('/payment/webhook/buatqris', [PaymentController::class, 'webhook'])
    ->name('api.payment.webhook.buatqris');
