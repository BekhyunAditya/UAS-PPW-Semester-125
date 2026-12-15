<?php

use App\Http\Controllers\Api\AbsensiController;
use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\ApplicantController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DivisiController;
use App\Http\Controllers\Api\PendaftaranController;
use App\Http\Controllers\Api\PengumumanController;
use App\Http\Controllers\Api\ProfilBempController;
use App\Http\Controllers\Api\StrukturController;
use App\Http\Controllers\Api\PeriodeOprecController;
use App\Http\Controllers\Api\RapatController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

Route::get('/periode-oprec', [PeriodeOprecController::class, 'index']);
Route::get('/pengumuman', [PengumumanController::class, 'publik']);
Route::get('/pengumuman/{id}', [PengumumanController::class, 'publikShow'])->whereNumber('id');
Route::get('/profil-bemp', [ProfilBempController::class, 'publik']);
Route::get('/struktur', [StrukturController::class, 'publik']);
Route::get('/divisi', [DivisiController::class, 'index']);
Route::post('/pendaftaran', [PendaftaranController::class, 'store'])
    ->middleware('throttle:10,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/me', [AuthController::class, 'me'])
        ->middleware(EnsureUserIsActive::class);

    Route::patch('/me', [AuthController::class, 'updateProfile'])
        ->middleware(EnsureUserIsActive::class);

    Route::patch('/ganti-password', [AuthController::class, 'changePassword'])
        ->middleware(EnsureUserIsActive::class);

    Route::middleware(['role:ADMIN', EnsureUserIsActive::class])
        ->prefix('akun')
        ->group(function () {
            Route::get('/', [AccountController::class, 'index']);
            Route::post('/', [AccountController::class, 'store']);
            Route::get('/{id}', [AccountController::class, 'show'])->whereNumber('id');
            Route::patch('/{id}', [AccountController::class, 'update'])->whereNumber('id');
        });

    Route::middleware(['role:SEKRETARIS,ADMIN,STAFF', EnsureUserIsActive::class])
        ->prefix('anggota')
        ->group(function () {
            Route::get('/', [AccountController::class, 'anggota']);
        });

    Route::middleware(['role:SEKRETARIS,ADMIN', EnsureUserIsActive::class])
        ->prefix('anggota')
        ->group(function () {
            Route::post('/', [AccountController::class, 'storeAnggota']);
        });

    Route::middleware(['role:ADMIN', EnsureUserIsActive::class])
        ->prefix('pendaftar')
        ->group(function () {
            Route::get('/', [ApplicantController::class, 'index']);
            Route::get('/{id}', [ApplicantController::class, 'show'])->whereNumber('id');
            Route::patch('/{id}', [ApplicantController::class, 'update'])->whereNumber('id');
            Route::post('/{id}/akun', [ApplicantController::class, 'storeAccount'])->whereNumber('id');
            Route::get('/{id}/berkas/{type}', [ApplicantController::class, 'downloadBerkas'])
                ->whereNumber('id')
                ->whereIn('type', ['cv', 'krs']);
        });

    Route::middleware(['role:ADMIN', EnsureUserIsActive::class])
        ->prefix('admin/periode-oprec')
        ->group(function () {
            Route::get('/', [PeriodeOprecController::class, 'adminIndex']);
            Route::post('/', [PeriodeOprecController::class, 'store']);
            Route::get('/{id}', [PeriodeOprecController::class, 'show'])->whereNumber('id');
            Route::patch('/{id}', [PeriodeOprecController::class, 'update'])->whereNumber('id');
        });

    Route::middleware(EnsureUserIsActive::class)
        ->prefix('rapat')
        ->group(function () {
            Route::get('/', [RapatController::class, 'index']);
            Route::get('/{id}', [RapatController::class, 'show'])->whereNumber('id');
        });

    Route::middleware(['role:SEKRETARIS,ADMIN', EnsureUserIsActive::class])
        ->prefix('rapat')
        ->group(function () {
            Route::post('/', [RapatController::class, 'store']);
            Route::patch('/{id}', [RapatController::class, 'update'])->whereNumber('id');
            Route::delete('/{id}', [RapatController::class, 'destroy'])->whereNumber('id');

            Route::post('/{id}/absensi/buka', [AbsensiController::class, 'openSession'])->whereNumber('id');
            Route::post('/{id}/absensi/tutup', [AbsensiController::class, 'closeSession'])->whereNumber('id');
            Route::get('/{id}/absensi', [AbsensiController::class, 'recap'])->whereNumber('id');
            Route::post('/{id}/absensi/manual', [AbsensiController::class, 'storeManual'])->whereNumber('id');
        });

    Route::middleware(EnsureUserIsActive::class)
        ->post('/absensi', [AbsensiController::class, 'storeSelf'])
        ->middleware('throttle:10,1');

    Route::middleware(EnsureUserIsActive::class)
        ->prefix('pengumuman')
        ->group(function () {
            Route::get('/dashboard', [PengumumanController::class, 'index']);
            Route::get('/dashboard/{id}', [PengumumanController::class, 'show'])->whereNumber('id');
        });

    Route::middleware(['role:ADMIN,SEKRETARIS', EnsureUserIsActive::class])
        ->prefix('pengumuman')
        ->group(function () {
            Route::post('/', [PengumumanController::class, 'store']);
            Route::patch('/{id}', [PengumumanController::class, 'update'])->whereNumber('id');
            Route::delete('/{id}', [PengumumanController::class, 'destroy'])->whereNumber('id');
        });

    Route::middleware(['role:ADMIN', EnsureUserIsActive::class])
        ->patch('/profil-bemp', [ProfilBempController::class, 'update']);

    Route::middleware(['role:SEKRETARIS,ADMIN', EnsureUserIsActive::class])
        ->prefix('struktur')
        ->group(function () {
            Route::get('/dashboard', [StrukturController::class, 'dashboard']);
            Route::get('/dashboard/{id}', [StrukturController::class, 'show'])->whereNumber('id');
            Route::post('/', [StrukturController::class, 'store']);
            Route::patch('/{id}', [StrukturController::class, 'update'])->whereNumber('id');
            Route::delete('/{id}', [StrukturController::class, 'destroy'])->whereNumber('id');
        });
});

require __DIR__.'/api/kas.php';
require __DIR__.'/api/danus.php';
require __DIR__.'/api/proker.php';
require __DIR__.'/api/aduan.php';
