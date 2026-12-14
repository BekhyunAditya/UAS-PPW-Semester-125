@props(['active' => null])

@php
    $role = auth()->user()?->role;
    $dashboardHref = route('dashboard.staf.index');

    $groups = [
        [
            'title' => 'UMUM',
            'roles' => ['STAFF', 'SEKRETARIS', 'BENDAHARA', 'ADMIN'],
            'items' => [
                ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => $dashboardHref],
                ['key' => 'announcements', 'label' => 'Pengumuman', 'href' => route('dashboard.staf.announcements')],
                ['key' => 'meetings', 'label' => 'Jadwal & Riwayat Rapat', 'href' => route('dashboard.staf.meetings')],
                ['key' => 'finance', 'label' => 'Laporan Keuangan', 'href' => route('dashboard.staf.finance'), 'roles' => ['BENDAHARA', 'ADMIN']],
                ['key' => 'members', 'label' => 'Daftar Anggota', 'href' => route('dashboard.staf.members')],
                ['key' => 'profile', 'label' => 'Profil Saya', 'href' => route('dashboard.staf.profile')],
            ],
        ],
        [
            'title' => 'SEKRETARIS',
            'roles' => ['SEKRETARIS', 'ADMIN'],
            'items' => [
                ['key' => 'manage-members', 'label' => 'Kelola Anggota', 'href' => route('dashboard.secretary.members')],
                ['key' => 'manage-meetings', 'label' => 'Kelola Rapat', 'href' => route('dashboard.secretary.meetings')],
                ['key' => 'attendance', 'label' => 'Sesi & Rekap Absensi', 'href' => route('dashboard.secretary.attendance')],
                ['key' => 'organization-structure', 'label' => 'Kelola Struktur', 'href' => route('dashboard.secretary.structure')],
                ['key' => 'manage-announcements', 'label' => 'Kelola Pengumuman', 'href' => route($role === 'ADMIN' ? 'dashboard.admin.announcements' : 'dashboard.secretary.announcements')],
            ],
        ],
        [
            'title' => 'BENDAHARA',
            'roles' => ['BENDAHARA', 'ADMIN'],
            'items' => [
                ['key' => 'cash-records', 'label' => 'Kelola Catatan Kas', 'href' => route('dashboard.treasurer.index')],
                ['key' => 'cash-categories', 'label' => 'Kelola Kategori Kas', 'href' => route('dashboard.treasurer.categories')],
                ['key' => 'fundraising-products', 'label' => 'Kelola Produk Danus', 'href' => route('dashboard.treasurer.products')],
                ['key' => 'fundraising-orders', 'label' => 'Kelola Pesanan Danus', 'href' => route('dashboard.treasurer.orders')],
                ['key' => 'payment-verification', 'label' => 'Verifikasi Pembayaran', 'href' => route('dashboard.treasurer.payments')],
            ],
        ],
        [
            'title' => 'ADMIN',
            'roles' => ['ADMIN'],
            'items' => [
                ['key' => 'manage-programs', 'label' => 'Kelola Program Kerja', 'href' => route('dashboard.admin.programs')],
                ['key' => 'manage-profile', 'label' => 'Kelola Profil BEMP', 'href' => route('dashboard.admin.profile')],
                ['key' => 'manage-recruitment', 'label' => 'Kelola Open Recruitment & Pendaftar', 'href' => route('dashboard.admin.recruitment')],
                ['key' => 'feedback', 'label' => 'Lihat Kritik & Saran', 'href' => route('dashboard.admin.feedback')],
                ['key' => 'manage-accounts', 'label' => 'Kelola Akun Pengguna', 'href' => route('dashboard.admin.accounts')],
            ],
        ],
    ];
@endphp

<aside class="staf-sidebar">
    @foreach ($groups as $group)
        @continue($role === null || ! in_array($role, $group['roles'], true))

        <p class="staf-sidebar-title">{{ $group['title'] }}</p>

        @foreach ($group['items'] as $item)
            @continue(! in_array($role, $item['roles'] ?? $group['roles'], true))

            <a href="{{ $item['href'] }}" @class(['active' => $active === $item['key']])>{{ $item['label'] }}</a>
        @endforeach
    @endforeach
</aside>
