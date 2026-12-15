@extends('frontend.layouts.public')

@section('title', 'MATRA - Beranda')

@push('head-scripts')
<script src="{{ asset('assets/js/auth.js') }}" defer></script>
<script src="{{ asset('assets/js/ui.js') }}" defer></script>
<script src="{{ asset('assets/js/pickers.js') }}" defer></script>
<script src="{{ asset('assets/js/rooms.js') }}" defer></script>
@endpush

@section('content')
<main class="wadah">
        <section class="bagian-utama-beranda" aria-labelledby="judul-beranda">
            <div class="teks-utama">
                <h1 id="judul-beranda">Temukan ruang.<span>Pastikan jadwalnya.</span></h1>
                <p class="paragraf-utama">Satu tempat untuk menemukan ruang kuliah, laboratorium komputer, dan layanan
                    kampus dengan informasi jadwal yang lebih pasti.</p>
                <p class="keterangan-utama">Lihat jadwal tanpa login. PJ dan Admin masuk menggunakan email serta password akun yang ditetapkan Admin.</p>

                <div class="tombol-utama-beranda">
                    <a class="tombol-ruang-utama" href="cariRuang&Lab.html">
                        Cari Ruang & Lab
                    </a>
                    <a class="tombol-kalender-utama" href="jadwalRuangan.html">
                        Lihat Kalender
                    </a>
                </div>
            </div>

            <div class="gambar-utama" aria-label="Ilustrasi mahasiswa MATRA">
                <img class="tokoh-utama" src="{{ asset('assets/images/main.webp') }}" alt="#">
            </div>
        </section>

        <section class="mp-home-search-section" id="homeSearch" aria-labelledby="judul-cari-beranda">
            <div class="mp-home-search-head">
                <div>
                    <p class="mp-home-eyebrow">MULAI DARI SINI</p>
                    <h2 class="mp-home-heading" id="judul-cari-beranda">Temukan slot yang sesuai.</h2>
                </div>
                <p class="mp-home-meta"><span class="mp-home-meta-dot" aria-hidden="true"></span>Jadwal dan alokasi sesuai data MATRA (WIB)</p>
            </div>
            <div class="mp-search-panel">
                <form class="mp-search-form" action="cariRuang&Lab.html" method="get" data-home-search>
                    <div class="mp-search-grid mp-search-grid-home">
                        <div class="mp-field">
                            <label class="mp-label" for="home-date">Tanggal</label>
                            <input id="home-date" name="date" type="date" value="{{ now('Asia/Jakarta')->toDateString() }}" required>
                        </div>
                        <div class="mp-field">
                            <label class="mp-label" for="home-start">Waktu mulai</label>
                            <input id="home-start" name="start" type="time" value="09:00" required>
                        </div>
                        <div class="mp-field">
                            <label class="mp-label" for="home-end">Waktu selesai</label>
                            <input id="home-end" name="end" type="time" value="11:00" required>
                        </div>
                        <div class="mp-submit-col">
                            <span class="mp-label">Temukan slot yang sesuai</span>
                            <button class="mp-submit-btn" type="submit">
                                <span data-submit-label>Cari ketersediaan</span>
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
                            </button>
                        </div>
                    </div>
                    <p class="mp-form-alert" role="alert"></p>
                </form>
            </div>
        </section>
    </main>
@endsection
