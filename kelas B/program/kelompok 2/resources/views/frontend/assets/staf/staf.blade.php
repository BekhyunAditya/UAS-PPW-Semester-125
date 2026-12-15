@extends('layouts.dashboard-staf')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Staf | BEMP Ilmu Komputer</title>

    <!-- Gunakan satu file CSS bersama untuk seluruh halaman website -->
    <!-- Font Poppins -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/frontend/style.css?v=2">
@endsection

@section('body-attributes')
class="staf-page"
@endsection

@section('header')
<x-frontend.dashboard-header logo-alt="Logo BEMP" />
@endsection

@section('content')
<!-- HEADER -->


    <!-- NAVBAR -->


    <!-- LAYOUT DASHBOARD -->
    <div class="staf-layout">

        <!-- SIDEBAR -->
        <x-frontend.dashboard-sidebar active="dashboard" />

        <!-- MAIN CONTENT -->
        <main class="staf-main">

            <!-- JUDUL HALAMAN -->
            <section class="staf-title">
                <h1>Selamat Datang, {{ auth()->user()?->name ?? 'Pengguna' }}</h1>
                <p>Beranda › Dashboard › Dashboard</p>
            </section>

            <section class="staf-content">

                <!-- KALENDER DAN INFORMASI HARI INI -->
                <div class="staf-top-grid">

                    <!-- KALENDER -->
                    <div class="staf-panel staf-calendar-panel">
                        <h3>Kalender Rapat</h3>
                        <div class="staf-calendar-head">
                            <button class="staf-calendar-nav" type="button" id="staf-calendar-prev" aria-label="Bulan sebelumnya">‹</button>
                            <strong id="staf-calendar-title">Memuat...</strong>
                            <button class="staf-calendar-nav" type="button" id="staf-calendar-next" aria-label="Bulan berikutnya">›</button>
                        </div>

                        <div class="staf-calendar" id="staf-calendar">
                            <span class="day-name">Sen</span>
                            <span class="day-name">Sel</span>
                            <span class="day-name">Rab</span>
                            <span class="day-name">Kam</span>
                            <span class="day-name">Jum</span>
                            <span class="day-name">Sab</span>
                            <span class="day-name">Min</span>

                            <span></span><span></span><span>1</span><span>2</span><span>3</span><span>4</span><span>5</span>
                            <span>6</span><span>7</span><span>8</span><span>9</span><span>10</span><span>11</span><span>12</span>
                            <span>13</span><span>14</span><span class="today">15</span><span>16</span><span>17</span><span>18</span><span>19</span>
                            <span>20</span><span>21</span><span>22</span><span>23</span><span>24</span><span>25</span><span>26</span>
                            <span>27</span><span>28</span><span>29</span><span>30</span><span>31</span><span></span><span></span>
                        </div>
                    </div>

                    <!-- KEGIATAN HARI INI -->
                    <div class="staf-panel">
                        <h3>Berikut Kegiatan Hari Ini</h3>

                        <div id="staf-today-events">
                            <div class="staf-event">
                                <div class="staf-event-icon"></div>
                                <div>
                                    <strong>Memuat kegiatan...</strong>
                                </div>
                            </div>
                        </div>

                        <h4 class="staf-announcement-title">3 Pengumuman Terbaru</h4>

                        <div id="staf-announcement-widget">
                            <div class="staf-announcement">
                                <span>Memuat pengumuman...</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- RINGKASAN INFORMASI -->
                <div class="staf-summary-grid">

                    <div class="staf-summary-card">
                        <p>Rapat Mendatang</p>
                        <h2 id="staf-card-meetings">–</h2>
                        <a href="/dashboard/staf/jadwal">Lihat Detail →</a>
                    </div>

                    <div class="staf-summary-card">
                        <p>Saldo Kas</p>
                        <h2 id="staf-card-saldo">–</h2>
                        <a href="/dashboard/staf/laporan-keuangan">Lihat Detail →</a>
                    </div>

                    <div class="staf-summary-card">
                        <p>Total Anggota</p>
                        <h2 id="staf-card-members">–</h2>
                        <a href="/dashboard/staf/anggota">Lihat Detail →</a>
                    </div>

                </div>

                <!-- AKSI CEPAT -->
                <div class="staf-quick-actions">
                    <span>Aksi Cepat (Staf):</span>
                    @if (auth()->user() && in_array(auth()->user()->role, ['SEKRETARIS', 'ADMIN'], true))
                        <a href="/dashboard/sekretaris/absensi">Lihat Absensi</a>
                    @endif
                    <a href="/dashboard/staf/laporan-keuangan">Lihat Laporan</a>
                </div>

            </section>
        </main>
    </div>

    <!-- FOOTER -->
@endsection

@section('scripts')
<script src="/frontend/assets/js/pengumuman-management.js" defer></script>
<script src="/frontend/assets/js/staf-dashboard.js" defer></script>
@endsection
