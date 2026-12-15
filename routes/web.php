<?php

use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::view('/', 'frontend.index')->name('frontend.home');
Route::view('/login', 'frontend.login')->name('login')->middleware('guest');
Route::view('/ganti-password', 'frontend.ganti-password')->name('password.change')->middleware('auth');

$frontendPages = [
    'frontend.about' => ['/tentang', 'frontend.tentang'],
    'frontend.programs' => ['/program-kerja', 'frontend.program-kerja'],
    'frontend.announcements' => ['/pengumuman', 'frontend.pengumuman'],
    'frontend.feedback' => ['/kritik-saran', 'frontend.kritik-saran'],
    'frontend.fundraising' => ['/danus', 'frontend.danus'],
    'frontend.recruitment' => ['/open-recruitment', 'frontend.open-recruitment'],
    'frontend.recruitment.form' => ['/open-recruitment/formulir', 'frontend.formulir-pendaftaran'],
    'frontend.fundraising.product' => ['/danus/produk', 'frontend.detail-produk'],
    'frontend.fundraising.checkout' => ['/danus/checkout', 'frontend.checkout'],
    'frontend.fundraising.confirmation' => ['/danus/konfirmasi', 'frontend.konfirmasi-pesanan'],
];

foreach ($frontendPages as $name => [$uri, $view]) {
    Route::view($uri, $view)->name($name);
}

Route::view('/pengumuman/{id}', 'frontend.detail-pengumuman')
    ->whereNumber('id')
    ->name('frontend.announcement-detail');

$authStack = ['auth', EnsureUserIsActive::class, EnsurePasswordChanged::class];

$stafPages = [
    'dashboard.staf.index' => ['/dashboard/staf', 'frontend.assets.staf.staf'],
    'dashboard.staf.announcements' => ['/dashboard/staf/pengumuman', 'frontend.assets.staf.pengumuman-staf'],
    'dashboard.staf.meetings' => ['/dashboard/staf/jadwal', 'frontend.assets.staf.jadwal-staf'],
    'dashboard.staf.members' => ['/dashboard/staf/anggota', 'frontend.assets.staf.daftar-anggota-staf'],
    'dashboard.staf.profile' => ['/dashboard/staf/profil', 'frontend.assets.staf.profil-staf'],
];

foreach ($stafPages as $name => [$uri, $view]) {
    Route::view($uri, $view)->name($name)->middleware($authStack);
}

Route::view('/dashboard/staf/laporan-keuangan', 'frontend.assets.staf.laporan-keuangan-staf')
    ->name('dashboard.staf.finance')
    ->middleware(array_merge($authStack, ['role:BENDAHARA,ADMIN']));

$secretaryPages = [
    'dashboard.secretary.members' => ['/dashboard/sekretaris/anggota', 'frontend.assets.sekretaris.kelola-anggota'],
    'dashboard.secretary.member-form' => ['/dashboard/sekretaris/anggota/form', 'frontend.assets.sekretaris.form-anggota'],
    'dashboard.secretary.meetings' => ['/dashboard/sekretaris/rapat', 'frontend.assets.sekretaris.kelola-rapat'],
    'dashboard.secretary.meeting-form' => ['/dashboard/sekretaris/rapat/form', 'frontend.assets.sekretaris.form-rapat'],
    'dashboard.secretary.attendance' => ['/dashboard/sekretaris/absensi', 'frontend.assets.sekretaris.sesi-rekap-absensi'],
    'dashboard.secretary.attendance-form' => ['/dashboard/sekretaris/absensi/form', 'frontend.assets.sekretaris.form-sesi-absensi'],
    'dashboard.secretary.structure' => ['/dashboard/sekretaris/struktur', 'frontend.assets.sekretaris.kelola-struktur'],
    'dashboard.secretary.structure-form' => ['/dashboard/sekretaris/struktur/form', 'frontend.assets.sekretaris.form-struktur'],
    'dashboard.secretary.announcements' => ['/dashboard/sekretaris/pengumuman', 'frontend.assets.admin.kelola-pengumuman'],
    'dashboard.admin.announcement-form' => ['/dashboard/admin/pengumuman/buat', 'frontend.assets.admin.form-pengumuman'],
];

foreach ($secretaryPages as $name => [$uri, $view]) {
    Route::view($uri, $view)->name($name)->middleware(array_merge($authStack, ['role:SEKRETARIS,ADMIN']));
}

$adminPages = [
    'dashboard.admin.announcements' => ['/dashboard/admin/pengumuman', 'frontend.assets.admin.kelola-pengumuman'],
    'dashboard.admin.accounts' => ['/dashboard/admin/akun', 'frontend.assets.admin.kelola-akun'],
    'dashboard.admin.account-form' => ['/dashboard/admin/akun/form', 'frontend.assets.admin.form-akun'],
    'dashboard.admin.recruitment' => ['/dashboard/admin/open-recruitment', 'frontend.assets.admin.kelola-oprec'],
    'dashboard.admin.recruitment-form' => ['/dashboard/admin/open-recruitment/form', 'frontend.assets.admin.form-periode-oprec'],
    'dashboard.admin.profile' => ['/dashboard/admin/profil-bemp', 'frontend.assets.admin.kelola-profil-bemp'],
    'dashboard.admin.programs' => ['/dashboard/admin/program-kerja', 'frontend.assets.admin.kelola-program-kerja'],
    'dashboard.admin.program-form' => ['/dashboard/admin/program-kerja/form', 'frontend.assets.admin.form-program-kerja'],
    'dashboard.admin.feedback' => ['/dashboard/admin/kritik-saran', 'frontend.assets.admin.lihat-kritik-saran'],
];

foreach ($adminPages as $name => [$uri, $view]) {
    Route::view($uri, $view)->name($name)->middleware(array_merge($authStack, ['role:ADMIN']));
}

$treasurerPages = [
    'dashboard.treasurer.index' => ['/dashboard/bendahara', 'frontend.assets.bendahara.bendahara'],
    'dashboard.treasurer.categories' => ['/dashboard/bendahara/kategori-kas', 'frontend.assets.bendahara.kategori-kas'],
    'dashboard.treasurer.orders' => ['/dashboard/bendahara/pesanan-danus', 'frontend.assets.bendahara.pesanan-danus'],
    'dashboard.treasurer.products' => ['/dashboard/bendahara/produk-danus', 'frontend.assets.bendahara.produk-danus'],
    'dashboard.treasurer.payments' => ['/dashboard/bendahara/verifikasi-pembayaran', 'frontend.assets.bendahara.verifikasi-pembayaran'],
];

foreach ($treasurerPages as $name => [$uri, $view]) {
    Route::view($uri, $view)->name($name)->middleware(array_merge($authStack, ['role:BENDAHARA,ADMIN']));
}
