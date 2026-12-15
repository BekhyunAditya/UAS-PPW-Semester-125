<?php

use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

it('renders the frontend pages from Blade routes while keeping the original HTML copies', function () {
    $paths = [
        '/' => 'frontend/index.html',
        '/login' => 'frontend/login.html',
        '/tentang' => 'frontend/tentang.html',
        '/program-kerja' => 'frontend/program-kerja.html',
        '/pengumuman' => 'frontend/pengumuman.html',
        '/kritik-saran' => 'frontend/kritik-saran.html',
        '/danus' => 'frontend/danus.html',
        '/open-recruitment' => 'frontend/open-recruitment.html',
        '/open-recruitment/formulir' => 'frontend/formulir-pendaftaran.html',
        '/danus/produk' => 'frontend/detail-produk.html',
        '/danus/checkout' => 'frontend/checkout.html',
        '/danus/konfirmasi' => 'frontend/konfirmasi-pesanan.html',
        '/dashboard/staf' => 'frontend/assets/staf/staf.html',
        '/dashboard/staf/pengumuman' => 'frontend/assets/staf/pengumuman-staf.html',
        '/dashboard/staf/jadwal' => 'frontend/assets/staf/jadwal-staf.html',
        '/dashboard/staf/laporan-keuangan' => 'frontend/assets/staf/laporan-keuangan-staf.html',
        '/dashboard/staf/anggota' => 'frontend/assets/staf/daftar-anggota-staf.html',
        '/dashboard/staf/profil' => 'frontend/assets/staf/profil-staf.html',
        '/dashboard/sekretaris/anggota' => 'frontend/assets/sekretaris/kelola-anggota.html',
        '/dashboard/sekretaris/rapat' => 'frontend/assets/sekretaris/kelola-rapat.html',
        '/dashboard/sekretaris/absensi' => 'frontend/assets/sekretaris/sesi-rekap-absensi.html',
        '/dashboard/sekretaris/struktur' => 'frontend/assets/sekretaris/kelola-struktur.html',
        '/dashboard/sekretaris/pengumuman' => 'frontend/assets/admin/kelola-pengumuman.html',
        '/dashboard/admin/pengumuman' => 'frontend/assets/admin/kelola-pengumuman.html',
        '/dashboard/admin/pengumuman/buat' => 'frontend/assets/admin/form-pengumuman.html',
        '/dashboard/admin/akun' => 'frontend/assets/admin/kelola-akun.html',
        '/dashboard/admin/open-recruitment' => 'frontend/assets/admin/kelola-oprec.html',
        '/dashboard/admin/profil-bemp' => 'frontend/assets/admin/kelola-profil-bemp.html',
        '/dashboard/admin/program-kerja' => 'frontend/assets/admin/kelola-program-kerja.html',
        '/dashboard/admin/kritik-saran' => 'frontend/assets/admin/lihat-kritik-saran.html',
        '/dashboard/bendahara' => 'frontend/assets/bendahara/bendahara.html',
        '/dashboard/bendahara/kategori-kas' => 'frontend/assets/bendahara/kategori-kas.html',
        '/dashboard/bendahara/pesanan-danus' => 'frontend/assets/bendahara/pesanan-danus.html',
        '/dashboard/bendahara/produk-danus' => 'frontend/assets/bendahara/produk-danus.html',
        '/dashboard/bendahara/verifikasi-pembayaran' => 'frontend/assets/bendahara/verifikasi-pembayaran.html',
    ];

    foreach ($paths as $path => $originalHtml) {
        if (str_starts_with($path, '/dashboard/')) {
            $this->actingAs(User::factory()->make(['role' => 'ADMIN', 'status' => 'AKTIF']), 'web');
        }

        $response = $this->get($path)->assertOk();

        expect(File::exists(public_path($originalHtml)))->toBeTrue();

        if ($path === '/tentang') {
            $response->assertSee('href="/login"', false);
        }

        if ($path === '/danus') {
            $response->assertSee('href="/danus/produk?product=es-teh-manis"', false);
        }

        if ($path === '/dashboard/staf') {
            $response->assertSee('<body class="staf-page"', false);
        }

        if ($path === '/dashboard/sekretaris/rapat') {
            $response->assertSee('href="/frontend/style.css?v=2"', false);
        }

        if ($path === '/login') {
            $response->assertSee("BENDAHARA: '/dashboard/staf'", false);
        }
    }
});

it('does not expose archived frontend HTML through its old URL', function () {
    expect(File::exists(public_path('frontend/tentang.html')))->toBeTrue();

    $this->get('/frontend/tentang.html')->assertNotFound();
    $this->get('/blade/frontend/tentang.html')->assertNotFound();
});

it('shows the signed-in user and sidebar links allowed for each role', function (string $role, array $visibleLinks, array $hiddenLinks, string $dashboardHref, string $roleLabel) {
    $user = User::factory()->make(['role' => $role, 'status' => 'AKTIF', 'must_change_password' => false]);

    $response = $this->actingAs($user, 'web')
        ->get('/dashboard/staf')
        ->assertOk();
    $response->assertSee($user->name.' · '.$roleLabel)
        ->assertSee('Selamat Datang, '.$user->name);

    if ($role === 'BENDAHARA') {
        $this->get('/dashboard/bendahara')->assertOk();
    }

    $sidebar = Str::between($response->getContent(), '<aside class="staf-sidebar">', '</aside>');
    preg_match_all('/href="([^"]+)"/', $sidebar, $links);
    $sidebarPaths = array_map(
        static fn (string $url): string => (string) parse_url($url, PHP_URL_PATH),
        $links[1],
    );

    foreach ($visibleLinks as $href) {
        expect($sidebarPaths)->toContain($href);
    }

    foreach ($hiddenLinks as $href) {
        expect($sidebarPaths)->not->toContain($href);
    }

    preg_match('/<a href="([^"]+)" class="active">Dashboard/', $sidebar, $activeDashboard);

    expect(parse_url($activeDashboard[1], PHP_URL_PATH))->toBe($dashboardHref);
})->with([
    'staff' => [
        'STAFF',
        [
            '/dashboard/staf/pengumuman',
            '/dashboard/staf/anggota',
        ],
        [
            '/dashboard/sekretaris/anggota',
            '/dashboard/bendahara',
            '/dashboard/admin/akun',
            '/dashboard/staf/laporan-keuangan',
        ],
        '/dashboard/staf',
        'Staf',
    ],
    'secretary' => [
        'SEKRETARIS',
        [
            '/dashboard/sekretaris/anggota',
            '/dashboard/sekretaris/pengumuman',
        ],
        [
            '/dashboard/bendahara',
            '/dashboard/admin/akun',
            '/dashboard/staf/laporan-keuangan',
        ],
        '/dashboard/staf',
        'Sekretaris',
    ],
    'treasurer' => [
        'BENDAHARA',
        [
            '/dashboard/bendahara',
            '/dashboard/staf/laporan-keuangan',
        ],
        [
            '/dashboard/sekretaris/anggota',
            '/dashboard/admin/akun',
        ],
        '/dashboard/staf',
        'Bendahara',
    ],
    'admin' => [
        'ADMIN',
        [
            '/dashboard/sekretaris/anggota',
            '/dashboard/bendahara',
            '/dashboard/admin/akun',
            '/dashboard/staf/laporan-keuangan',
        ],
        [],
        '/dashboard/staf',
        'Admin',
    ],
]);

it('redirects guests from the dashboard to the login page', function () {
    $this->get('/dashboard/staf')
        ->assertRedirect(route('login'));
});

it('renders the dedicated period and account form pages', function () {
    $this->actingAs(User::factory()->make(['role' => 'ADMIN', 'status' => 'AKTIF']), 'web');

    $this->get('/dashboard/admin/open-recruitment/form')
        ->assertOk()
        ->assertSee('id="periode-form"', false);

    $this->get('/dashboard/admin/open-recruitment/form?id=1')
        ->assertOk()
        ->assertSee('id="periode-form"', false);

    $this->get('/dashboard/admin/akun/form')
        ->assertOk()
        ->assertSee('id="akun-form"', false);

    $this->get('/dashboard/admin/akun/form?id=1')
        ->assertOk()
        ->assertSee('id="akun-form"', false);
});

it('renders the public announcement detail page and rejects non-numeric ids', function () {
    $this->get('/pengumuman/1')
        ->assertOk()
        ->assertSee('id="announcement-detail-body"', false);

    $this->get('/pengumuman/abc')->assertNotFound();
});

it('renders the profile management, staff profile, staff members, and secretary member form pages', function () {
    $this->actingAs(User::factory()->make(['role' => 'ADMIN', 'status' => 'AKTIF']), 'web');

    $this->get('/dashboard/admin/profil-bemp')
        ->assertOk()
        ->assertSee('id="profil-bemp-form"', false);

    $this->get('/dashboard/staf/profil')
        ->assertOk()
        ->assertSee('id="profil-form"', false);

    $this->get('/dashboard/staf/anggota')
        ->assertOk()
        ->assertSee('id="member-list"', false);

    $this->get('/dashboard/sekretaris/anggota/form')
        ->assertOk()
        ->assertSee('id="anggota-form"', false);

    $this->get('/tentang')
        ->assertOk()
        ->assertSee('id="tentang-deskripsi"', false);
});
