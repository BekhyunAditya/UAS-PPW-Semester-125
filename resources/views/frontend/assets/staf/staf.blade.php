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
                            <button class="staf-calendar-nav" type="button" aria-label="Bulan sebelumnya">‹</button>
                            <strong>Juli 2026</strong>
                            <button class="staf-calendar-nav" type="button" aria-label="Bulan berikutnya">›</button>
                        </div>

                        <div class="staf-calendar">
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

                        <div class="staf-event">
                            <div class="staf-event-icon"></div>
                            <div>
                                <strong>Rapat Evaluasi Program Kerja</strong>
                                <small>15 Jul 2026 · 14.00</small>
                            </div>
                        </div>

                        <div class="staf-event">
                            <div class="staf-event-icon"></div>
                            <div>
                                <strong>Kegiatan Bakti Sosial</strong>
                                <small>5 Jul 2026</small>
                            </div>
                        </div>

                        <h4 class="staf-announcement-title">3 Pengumuman Terbaru</h4>

                        <div class="staf-announcement">
                            <span>Pembukaan Open Recruitment Kabinet BEMP 2026</span>
                            <span>15 Jun 2026</span>
                        </div>
                        <div class="staf-announcement">
                            <span>Jadwal Rapat Pengurus Periode 2026</span>
                            <span>10 Jun 2026</span>
                        </div>
                        <div class="staf-announcement">
                            <span>Pengumuman Kegiatan Bakti Sosial BEMP</span>
                            <span>5 Jun 2026</span>
                        </div>
                    </div>
                </div>

                <!-- RINGKASAN INFORMASI -->
                <div class="staf-summary-grid">

                    <div class="staf-summary-card">
                        <p>Rapat Mendatang</p>
                        <h2>2</h2>
                        <a href="/dashboard/staf/jadwal">Lihat Detail →</a>
                    </div>

                    <div class="staf-summary-card">
                        <p>Saldo Kas</p>
                        <h2>26.000.000</h2>
                        <a href="/dashboard/staf/laporan-keuangan">Lihat Detail →</a>
                    </div>

                    <div class="staf-summary-card">
                        <p>Total Anggota</p>
                        <h2>36</h2>
                        <a href="/dashboard/staf/anggota">Lihat Detail →</a>
                    </div>

                </div>

                <!-- AKSI CEPAT -->
                <div class="staf-quick-actions">
                    <span>Aksi Cepat (Staf):</span>
                    <a href="/dashboard/sekretaris/absensi">Lihat Absensi</a>
                    <a href="/dashboard/staf/laporan-keuangan">Lihat Laporan</a>
                </div>

            </section>
        </main>
    </div>

    <!-- FOOTER -->
@endsection
