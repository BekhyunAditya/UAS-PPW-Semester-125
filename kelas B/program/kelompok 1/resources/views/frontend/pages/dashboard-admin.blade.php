@extends('frontend.layouts.dashboard')

@section('title', 'Matra - Dashboard Admin')

@push('head-scripts')
<script src="{{ asset('assets/js/auth.js') }}" defer></script>
<script src="{{ asset('assets/js/ui.js') }}" defer></script>
<script src="{{ asset('assets/js/pickers.js') }}" defer></script>
<script src="{{ asset('assets/js/rooms.js') }}" defer></script>
<script src="{{ asset('assets/js/extras.js') }}" defer></script>
<script src="{{ asset('assets/js/workflow.js') }}" defer></script>
<script src="{{ asset('assets/js/master-data.js') }}" defer></script>
@endpush

@section('content')
<div class="dash" id="dashboardAdmin">
        @include('frontend.components.dashboard-sidebar', [
            'portalLabel' => 'PORTAL ADMIN',
            'toggleIcon' => '◫',
            'logoutIcon' => '↪',
            'menuGroups' => [
                [
                    'icon' => '▦',
                    'label' => 'Beranda Admin',
                    'chevron' => '⌄',
                    'links' => [
                        ['href' => '#beranda', 'label' => 'Ringkasan Dashboard'],
                    ],
                ],
                [
                    'icon' => '▤',
                    'label' => 'Peminjaman',
                    'chevron' => '⌄',
                    'links' => [
                        ['href' => '#antrean', 'label' => 'Pengajuan & Riwayat'],
                    ],
                ],
                [
                    'icon' => '▣',
                    'label' => 'Jadwal & Alokasi',
                    'chevron' => '⌄',
                    'links' => [
                        ['href' => '#matakuliah', 'label' => 'Mata Kuliah'],
                        ['href' => '#dosen', 'label' => 'Dosen'],
                        ['href' => '#jadwal', 'label' => 'Jadwal & Pola Kelas'],
                        ['href' => '#kalender', 'label' => 'Kalender & Konflik'],
                    ],
                ],
                [
                    'icon' => '▧',
                    'label' => 'Kelola Fasilitas',
                    'chevron' => '⌄',
                    'links' => [
                        ['href' => '#fasilitas', 'label' => 'Daftar Fasilitas'],
                        ['href' => '#operasional', 'label' => 'Operasional Ruang (belum tersedia)'],
                        ['href' => '#aktivitas', 'label' => 'Riwayat Aktivitas'],
                    ],
                ],
                [
                    'icon' => '♧',
                    'label' => 'PJ & Kelola Akses',
                    'chevron' => '⌄',
                    'links' => [
                        ['href' => '#akun', 'label' => 'Akun Pengguna'],
                        ['href' => '#password', 'label' => 'Ganti Password'],
                        ['href' => '#penugasan', 'label' => 'Daftar Penugasan PJ'],
                    ],
                ],
                [
                    'icon' => '▤',
                    'label' => 'Monitoring & Laporan',
                    'chevron' => '⌄',
                    'links' => [
                        ['href' => '#monitor', 'label' => 'Konfirmasi H-1'],
                        ['href' => '#laporan', 'label' => 'Laporan Ketidaksesuaian (belum tersedia)'],
                    ],
                ],
            ],
        ])
        <div class="dash-isi">
            @include('frontend.components.dashboard-header', [
                'context' => 'MATRA / Administrator',
                'title' => 'Dashboard Admin',
                'avatar' => 'AD',
            ])
            <main class="dash-konten" id="isiDashboard" aria-busy="true"><p role="status">Memeriksa sesi...</p></main>
        </div>
    </div>
    <dialog class="dash-dialog" id="dialogDashboard"></dialog>
@endsection
