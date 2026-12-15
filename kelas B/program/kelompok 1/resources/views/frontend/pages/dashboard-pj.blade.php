@extends('frontend.layouts.dashboard')

@section('title', 'Matra - Dashboard PJ')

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
<div class="dash" id="dashboardPJ">
        @include('frontend.components.dashboard-sidebar', [
            'portalLabel' => 'PORTAL PJ',
            'toggleIcon' => '◫',
            'logoutIcon' => '↪',
            'menuGroups' => [
                [
                    'icon' => '▦',
                    'label' => 'Dashboard PJ',
                    'chevron' => '⌄',
                    'links' => [
                        ['href' => '#beranda', 'label' => 'Beranda PJ'],
                    ],
                ],
                [
                    'icon' => '▣',
                    'label' => 'Konfirmasi',
                    'chevron' => '⌄',
                    'links' => [
                        ['href' => '#konfirmasi', 'label' => 'Konfirmasi & Pelepasan'],
                    ],
                ],
                [
                    'icon' => '⌕',
                    'label' => 'Cari & Pinjam',
                    'chevron' => '⌄',
                    'links' => [
                        ['href' => '#cari', 'label' => 'Cari Ruang & Kalender'],
                        ['href' => '#kalender', 'label' => 'Kalender Ruangan'],
                        ['href' => '#ajukan', 'label' => 'Ajukan Peminjaman'],
                    ],
                ],
                [
                    'icon' => '▤',
                    'label' => 'Pengajuan Saya',
                    'chevron' => '⌄',
                    'links' => [
                        ['href' => '#pengajuan', 'label' => 'Daftar & Status Pengajuan'],
                    ],
                ],
                [
                    'icon' => '♧',
                    'label' => 'Laporan & Akun',
                    'chevron' => '⌄',
                    'links' => [
                        ['href' => '#lapor', 'label' => 'Lapor Ketidaksesuaian (belum tersedia)'],
                        ['href' => '#identitas', 'label' => 'Identitas & Akses'],
                        ['href' => '#password', 'label' => 'Ganti Password'],
                    ],
                ],
            ],
        ])
        <div class="dash-isi">
            @include('frontend.components.dashboard-header', [
                'context' => 'MATRA / Penanggung Jawab',
                'title' => 'Dashboard PJ',
                'avatar' => 'PJ',
            ])
            <main class="dash-konten" id="isiDashboard" aria-busy="true"><p role="status">Memeriksa sesi...</p></main>
        </div>
    </div>
    <dialog class="dash-dialog" id="dialogDashboard"></dialog>
@endsection
