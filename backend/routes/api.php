<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\PartnerController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\RoomController;
use App\Http\Controllers\Api\UploadController;
use App\Http\Controllers\Api\VillaController;
use App\Http\Controllers\Api\VoucherController;
use App\Http\Controllers\Api\WisataController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'active'])->get('/user', function (Request $request) {
    return $request->user()->load(['role', 'customer', 'partner']);
});

Route::prefix('v1')->group(function () {
    Route::get('/health', function () {
        return response()->json([
            'success' => true,
            'service' => 'tripstay-api',
            'timestamp' => now()->toIso8601String(),
        ]);
    });

    // Public Authentication (strict rate limit against brute force)
    Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    // Public Catalog
    Route::get('/villas', [VillaController::class, 'index']);
    Route::get('/villas/{idOrSlug}', [VillaController::class, 'show']);

    Route::get('/rooms', [RoomController::class, 'index']);
    Route::get('/rooms/{id}', [RoomController::class, 'show']);
    Route::get('/rooms/{id}/availability', [RoomController::class, 'checkAvailability']);

    Route::get('/wisata', [WisataController::class, 'index']);
    Route::get('/wisata/{idOrSlug}', [WisataController::class, 'show']);

    Route::get('/vouchers', [VoucherController::class, 'index']);
    Route::get('/vouchers/{id}', [VoucherController::class, 'show']);
    Route::post('/vouchers/validate', [VoucherController::class, 'validateCode']);

    Route::get('/reviews', [ReviewController::class, 'index']);

    Route::get('/regions', function () {
        return response()->json([
            'success' => true,
            'data' => [
                'Aceh', 'Sumatera Utara', 'Sumatera Barat', 'Riau', 'Kepulauan Riau', 'Jambi',
                'Sumatera Selatan', 'Kepulauan Bangka Belitung', 'Bengkulu', 'Lampung',
                'DKI Jakarta', 'Banten', 'Jawa Barat', 'Jawa Tengah', 'DI Yogyakarta', 'Jawa Timur',
                'Bali', 'Nusa Tenggara Barat', 'Nusa Tenggara Timur',
                'Kalimantan Barat', 'Kalimantan Tengah', 'Kalimantan Selatan', 'Kalimantan Timur', 'Kalimantan Utara',
                'Sulawesi Utara', 'Gorontalo', 'Sulawesi Tengah', 'Sulawesi Barat', 'Sulawesi Selatan', 'Sulawesi Tenggara',
                'Maluku', 'Maluku Utara',
                'Papua Barat', 'Papua Barat Daya', 'Papua', 'Papua Selatan', 'Papua Tengah', 'Papua Pegunungan',
            ],
        ]);
    });

    // Midtrans Webhook (authenticated via SHA-512 signature verification; high burst limit)
    Route::post('/payments/midtrans/notification', [PaymentController::class, 'notification'])
        ->withoutMiddleware('throttle:api')
        ->middleware('throttle:180,1');

    // Authenticated Traveler & Admin Routes
    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::put('/auth/profile', [AuthController::class, 'updateProfile']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        Route::get('/bookings', [BookingController::class, 'index']);
        Route::post('/bookings', [BookingController::class, 'store']);
        Route::get('/bookings/{idOrCode}', [BookingController::class, 'show']);
        Route::patch('/bookings/{id}/cancel', [BookingController::class, 'cancel']);

        Route::get('/payments', [PaymentController::class, 'index']);
        Route::post('/payments/snap', [PaymentController::class, 'createSnap']);
        Route::get('/payments/{idOrOrderId}/sync', [PaymentController::class, 'syncStatus']);
        Route::get('/payments/booking/{bookingId}', [PaymentController::class, 'showByBooking']);

        Route::post('/reviews', [ReviewController::class, 'store']);
        Route::delete('/reviews/{id}', [ReviewController::class, 'destroy']);

        Route::post('/uploads/image', [UploadController::class, 'uploadImage'])
            ->middleware('role:Partner,Admin,Super_Admin');

        // Partner Portal Routes
        Route::middleware('role:Partner')
            ->prefix('partner')
            ->group(function () {
                Route::get('/dashboard', [PartnerController::class, 'dashboard']);
                Route::get('/properties', [PartnerController::class, 'properties']);
                Route::post('/properties', [PartnerController::class, 'storeProperty']);
                Route::put('/properties/{id}', [PartnerController::class, 'updateProperty']);
                Route::delete('/properties/{id}', [PartnerController::class, 'destroyProperty']);

                Route::get('/wisata', [PartnerController::class, 'wisata']);
                Route::post('/wisata', [PartnerController::class, 'storeWisata']);
                Route::put('/wisata/{id}', [PartnerController::class, 'updateWisata']);
                Route::delete('/wisata/{id}', [PartnerController::class, 'destroyWisata']);

                Route::get('/vouchers', [PartnerController::class, 'vouchers']);
                Route::post('/vouchers', [PartnerController::class, 'storeVoucher']);
                Route::put('/vouchers/{id}', [PartnerController::class, 'updateVoucher']);
                Route::delete('/vouchers/{id}', [PartnerController::class, 'destroyVoucher']);

                Route::get('/bookings', [PartnerController::class, 'bookings']);
                Route::get('/commissions', [PartnerController::class, 'commissions']);
            });

        // Internal Staff Read & System Status Routes (Admin / Super_Admin / Customer_Support)
        Route::middleware('role:Admin,Super_Admin,Customer_Support')
            ->prefix('admin')
            ->group(function () {
                Route::get('/dashboard', [AdminController::class, 'dashboard']);
                Route::get('/reports', [AdminController::class, 'reports']);
                Route::get('/users', [AdminController::class, 'users']);
                Route::get('/customers', [CustomerController::class, 'index']);
                Route::get('/customers/{id}', [CustomerController::class, 'show']);
                Route::get('/partners', [AdminController::class, 'partners']);
                Route::get('/hotels', [AdminController::class, 'hotels']);
                Route::get('/wisata', [WisataController::class, 'adminIndex']);
                Route::get('/vouchers', [VoucherController::class, 'adminIndex']);
                Route::get('/system-status', [AdminController::class, 'systemStatus']);
            });

        // Admin Mutation Routes (Admin / Super_Admin)
        Route::middleware('role:Admin,Super_Admin')
            ->prefix('admin')
            ->group(function () {
                Route::post('/staff', [AdminController::class, 'storeStaff']);
                Route::patch('/users/{id}/status', [AdminController::class, 'toggleUserStatus']);

                Route::patch('/partners/{id}/verify', [AdminController::class, 'verifyPartner']);

                Route::patch('/hotels/{id}/verify', [AdminController::class, 'verifyHotel']);
                Route::post('/hotels', [AdminController::class, 'storeHotel']);
                Route::put('/hotels/{id}', [AdminController::class, 'updateHotel']);
                Route::delete('/hotels/{id}', [AdminController::class, 'destroyHotel']);

                Route::post('/hotels/{hotelId}/rooms', [AdminController::class, 'storeRoom']);
                Route::put('/rooms/{id}', [AdminController::class, 'updateRoom']);
                Route::delete('/rooms/{id}', [AdminController::class, 'destroyRoom']);

                Route::post('/wisata', [WisataController::class, 'store']);
                Route::put('/wisata/{id}', [WisataController::class, 'update']);
                Route::delete('/wisata/{id}', [WisataController::class, 'destroy']);

                Route::post('/vouchers', [VoucherController::class, 'store']);
                Route::put('/vouchers/{id}', [VoucherController::class, 'update']);
                Route::delete('/vouchers/{id}', [VoucherController::class, 'destroy']);

                Route::patch('/bookings/{id}/status', [BookingController::class, 'updateStatus']);
            });
    });
});
