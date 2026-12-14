<?php


use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProductsController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\AddressController;
use App\Http\Controllers\PricingController;
use App\Http\Controllers\CustomOptionsController;
use App\Http\Controllers\OrdersController;
use App\Http\Controllers\AdminStatisticsController;
use App\Http\Controllers\AdminDashboardController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/beranda', [CatalogController::class, 'home'])
    ->name('beranda');

Route::get('/signup', [AuthController::class, 'showRegister'])->name('register');
Route::post('/signup', [AuthController::class, 'register']);

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);

Route::get('/lupa-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
Route::post('/lupa-password', [AuthController::class, 'checkEmail'])->name('password.check');
Route::get('/reset-password', [AuthController::class, 'showResetPassword'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/custom-buket', [CustomOptionsController::class, 'index'])->name('custom-buket');
// Route::get('/custom-buket', function () {
//     return view('custom-buket');
// })->name('custom-buket');

Route::get('/syarat-dan-ketentuan', function () {
    return view('s&k');
});

Route::get('/bantuan-pengiriman', function () {
    return view('bantuan-pengiriman');
});

Route::get('/cara-pembayaran', function () {
    return view('carapembayaran');
});

Route::get('/catalogue', [CatalogController::class, 'index'])->name('catalogue');

Route::get('/kartu', function () {
    return view('kartu');
});


Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile');
    Route::put('/profile/biodata', [ProfileController::class, 'updateBiodata'])->name('profile.biodata');
    Route::post('/profile/alamat', [AddressController::class, 'store'])->name('address.store');
    Route::put('/profile/alamat/{id}', [AddressController::class, 'update'])->name('address.update');
    Route::delete('/profile/alamat/{id}', [AddressController::class, 'destroy'])->name('address.destroy');
    Route::delete('/keranjang/remove/{id}', [CartController::class, 'remove'])->name('cart.remove');

    Route::get('/keranjang', [CartController::class, 'index'])->name('keranjang');
    Route::post('/keranjang/add-custom', [CartController::class, 'addCustom'])->name('cart.addCustom');
    Route::post('/keranjang/add/{id_product}', [CartController::class, 'add'])->name('cart.add');
    Route::post('/keranjang/checkout', [CartController::class, 'checkout'])->name('cart.checkout');

    Route::get('/pembayaran', [PaymentController::class, 'index'])->name('pembayaran');
    Route::post('/pembayaran', [PaymentController::class, 'store'])->name('pembayaran.store');
    Route::get('/pembayaran/proses/{id}', [PaymentController::class, 'pay'])->name('pembayaran.pay');
    Route::get('/pembayaran/berhasil/{id}', [PaymentController::class, 'success'])->name('pembayaran.success');
});


// Webhook Midtrans (server-to-server, tanpa auth & tanpa CSRF)
Route::post('/midtrans/notification', [PaymentController::class, 'notification'])
    ->name('midtrans.notification');

Route::middleware('admin')->group(function () {
    Route::get('/admin-dashboard', [AdminDashboardController::class, 'index'])
    ->name('admin-dashboard');

    Route::get('/admin-catalog', [ProductsController::class, 'index'])->name('admin-catalog');
    Route::post('/admin-catalog', [ProductsController::class, 'store'])->name('products.store');
    Route::put('/admin-catalog/{id}', [ProductsController::class, 'update'])->name('products.update');
    Route::delete('/admin-catalog/{id}', [ProductsController::class, 'destroy'])->name('products.destroy');

    Route::get('/admin-inventory', [InventoryController::class, 'index'])
    ->name('admin-inventory');
    Route::post('/admin-inventory/restock', [InventoryController::class, 'restock'])
    ->name('admin-inventory.restock');
    Route::post('/admin-inventory/add-stock', [InventoryController::class, 'addStock'])
    ->name('admin-inventory.add-stock');

    // Admin Pricing
    Route::get('/admin-pricing', [PricingController::class, 'index'])
        ->name('admin-pricing');

    Route::post('/admin-pricing/update-price', [PricingController::class, 'updatePrice'])
        ->name('admin-pricing.update-price');
    
    Route::post('/admin-pricing/bulk-update', [PricingController::class, 'bulkUpdate'])
    ->name('admin-pricing.bulk-update');


    Route::get('/admin-orders', [OrdersController::class, 'index'])
        ->name('admin-orders');

    Route::patch('/admin-orders/{id}/status', [OrdersController::class, 'updateStatus'])
        ->name('admin-orders.update-status');

    Route::get('/admin-statistics', [AdminStatisticsController::class, 'index'])
        ->name('admin-statistics');
});