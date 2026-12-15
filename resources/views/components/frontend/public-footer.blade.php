@php
    $profilBemp = null;

    try {
        $profilBemp = \App\Models\ProfilBemp::query()->first();
    } catch (\Throwable) {
        $profilBemp = null;
    }
@endphp
<footer class="footer">
    <div class="footer-container">
        <div class="footer-about">
            <h2>{{ $profilBemp?->nama_organisasi ?: 'BEMP Ilmu Komputer' }}</h2>
            <p>
                {{ $profilBemp?->deskripsi ?: 'Badan Eksekutif Mahasiswa Program Studi Ilmu Komputer, Universitas Negeri Jakarta. Bersama membangun, bergerak untuk berdampak.' }}
            </p>
        </div>
        <div class="footer-column">
            <h3>Navigasi Cepat</h3>
            <ul>
                <li><a href="{{ route('frontend.home') }}">Beranda</a></li>
                <li><a href="{{ route('frontend.about') }}">Tentang BEMP</a></li>
                <li><a href="{{ route('frontend.programs') }}">Program Kerja</a></li>
                <li><a href="{{ route('frontend.announcements') }}">Pengumuman</a></li>
                <li><a href="{{ route('frontend.fundraising') }}">Danus</a></li>
            </ul>
        </div>
        <div class="footer-column">
            <h3>Ikuti Kami</h3>
            <ul>
                <li><a href="{{ $profilBemp?->instagram ?: '#' }}">Instagram</a></li>
                <li><a href="{{ $profilBemp?->tiktok ?: '#' }}">TikTok</a></li>
                <li><a href="{{ $profilBemp?->youtube ?: '#' }}">YouTube</a></li>
            </ul>
        </div>
        <div class="footer-column">
            <h3>Kontak Kami</h3>
            <ul>
                <li><a href="mailto:{{ $profilBemp?->email ?: 'bemp.ilkom@unj.ac.id' }}">{{ $profilBemp?->email ?: 'bemp.ilkom@unj.ac.id' }}</a></li>
                <li>{{ $profilBemp?->alamat ?: 'Gedung Dewi Sartika, UNJ, Rawamangun, Jakarta Timur' }}</li>
            </ul>
        </div>
    </div>
    <div class="footer-bottom">
        &copy; 2026 {{ $profilBemp?->nama_organisasi ?: 'BEMP Ilmu Komputer' }}. All Rights Reserved.
    </div>
</footer>
