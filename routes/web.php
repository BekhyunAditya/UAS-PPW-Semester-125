<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\PendaftaranController;
use App\Http\Controllers\AutentikasiController;

Route::get('/login', function () { return view('auth.login'); })->name('login');

Route::post('/login', [AutentikasiController::class, 'login'])->name('login.store');

Route::get('/register', function () { return view('auth.register'); })->name('register');

Route::post('/register', [PendaftaranController::class, 'store'])->name('register.store');

Route::middleware('cek.login')->group(function () {

    Route::post('/logout', [AutentikasiController::class, 'logout'])->name('logout');

    Route::get('/dashboard', function (Request $request) { return view('dashboard', [ 'pengguna' => $request->session()->get('pengguna_login') ]); })->name('dashboard');

});