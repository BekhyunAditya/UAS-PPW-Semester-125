@php
    $profilBemp = null;

    try {
        $profilBemp = \App\Models\ProfilBemp::query()->first();
    } catch (\Throwable) {
        $profilBemp = null;
    }
@endphp
<footer class="staf-footer">
    <div class="footer-description">
        <h2>{{ $profilBemp?->nama_organisasi ?: 'BEMP Ilmu Komputer' }}</h2>
        <p>
            {{ $profilBemp?->deskripsi ?: 'Badan Eksekutif Mahasiswa Program Studi Ilmu Komputer, Universitas Negeri Jakarta. Bersama membangun, bergerak untuk berdampak.' }}
        </p>
    </div>
    <div>
        <h4>Navigasi Cepat</h4>
        <a href="{{ route('frontend.home') }}">Beranda</a>
        <a href="{{ route('frontend.about') }}">Tentang BEMP</a>
        <a href="{{ route('frontend.programs') }}">Program Kerja</a>
        <a href="{{ route('frontend.announcements') }}">Pengumuman</a>
        <a href="{{ route('frontend.fundraising') }}">Danus</a>
    </div>
    <div>
        <h4>Ikuti Kami</h4>
        <a href="{{ $profilBemp?->instagram ?: '#' }}">Instagram</a>
        <a href="{{ $profilBemp?->tiktok ?: '#' }}">TikTok</a>
        <a href="{{ $profilBemp?->youtube ?: '#' }}">YouTube</a>
    </div>
    <div>
        <h4>Kontak Kami</h4>
        <p>{{ $profilBemp?->email ?: 'bemp.ilkom@unj.ac.id' }}</p>
        <p>{{ $profilBemp?->alamat ?: 'Gedung Dewi Sartika, UNJ, Rawamangun, Jakarta Timur' }}</p>
    </div>
</footer>
