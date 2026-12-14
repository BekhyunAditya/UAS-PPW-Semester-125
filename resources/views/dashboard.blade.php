@extends('layouts.app')

@section('title', 'Dashboard - KuyFokus')
@section('page-title', 'Dashboard')

@section('content')
    @php
        use Carbon\Carbon;
        $namaPengguna = $pengguna['name'] ?? auth()->user()->name;
    @endphp

    <!-- ==================== BANNER SAMBUTAN ==================== -->
    <div class="dash-banner anim-masuk delay-1">
        <div>
            <h2>Halo, {{ $namaPengguna }}!</h2>
            <p>
                Kamu memiliki <strong>{{ $ringkasanTugas['aktif'] }}</strong> tugas aktif
                dan sudah fokus selama <strong>{{ $menitFokusHariIni }} menit</strong> hari ini.
            </p>
        </div>

        <div class="dash-banner-badge">
            Total Fokus: {{ $totalMenitFokus }} menit
        </div>
    </div>

    <!-- ==================== 4 KARTU RINGKASAN ==================== -->
    <section class="stats-grid">

        <!-- Kartu 1: Tugas Aktif -->
        <div class="stat-card anim-masuk delay-2">
            <div>
                <div class="stat-label">Tugas Aktif</div>
                <div class="stat-value">{{ $ringkasanTugas['aktif'] }}</div>
                <div class="stat-sub">Dari {{ $ringkasanTugas['total'] }} total tugas</div>
            </div>
            <div class="stat-icon icon-indigo">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M9 11l3 3L22 4"></path>
                    <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
                </svg>
            </div>
        </div>

        <!-- Kartu 2: Tugas Selesai -->
        <div class="stat-card anim-masuk delay-3">
            <div>
                <div class="stat-label">Tugas Selesai</div>
                <div class="stat-value">{{ $ringkasanTugas['selesai'] }}</div>
                <div class="stat-sub">Berhasil dituntaskan</div>
            </div>
            <div class="stat-icon icon-green">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="9"></circle>
                    <path d="M9 12l2 2 4-4"></path>
                </svg>
            </div>
        </div>

        <!-- Kartu 3: Tugas Berisiko -->
        <div class="stat-card {{ $ringkasanTugas['berisiko'] > 0 ? 'stat-danger' : '' }} anim-masuk delay-4">
            <div>
                <div class="stat-label">Berisiko Terlambat</div>
                <div class="stat-value">{{ $ringkasanTugas['berisiko'] }}</div>
                <div class="stat-sub">
                    {{ $ringkasanTugas['berisiko'] > 0 ? 'Perlu segera dikerjakan' : 'Semua masih aman' }}
                </div>
            </div>
            <div class="stat-icon icon-red">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                    <line x1="12" y1="9" x2="12" y2="13"></line>
                    <line x1="12" y1="17" x2="12.01" y2="17"></line>
                </svg>
            </div>
        </div>

        <!-- Kartu 4: Fokus Hari Ini -->
        <div class="stat-card anim-masuk delay-5">
            <div>
                <div class="stat-label">Fokus Hari Ini</div>
                <div class="stat-value">{{ $menitFokusHariIni }} mnt</div>
                <div class="stat-sub">{{ $jumlahSesiFokusHariIni }} sesi Pomodoro selesai</div>
            </div>
            <div class="stat-icon icon-violet">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="9"></circle>
                    <path d="M12 7v5l3 3"></path>
                </svg>
            </div>
        </div>

    </section>

    <!-- ==================== JADWAL TERDEKAT & PERINGATAN BERISIKO ==================== -->
    <section class="dash-grid">

        <!-- Kolom Kiri: Daftar Jadwal Terdekat -->
        <div class="card anim-masuk delay-6">
            <div class="section-header">
                <h3 class="section-title">Jadwal Terdekat</h3>
                <span class="badge badge-indigo">{{ count($jadwalMendatang) }} Jadwal</span>
            </div>

            @if (count($jadwalMendatang) > 0)
                <div class="item-list">
                    @foreach ($jadwalMendatang as $jadwal)
                        @php
                            $mulai = Carbon::parse($jadwal['start_time']);
                            $selesai = Carbon::parse($jadwal['end_time']);
                        @endphp

                        <div class="schedule-item">
                            <div>
                                <div class="schedule-title">{{ $jadwal['task_title'] ?? 'Tugas Tanpa Judul' }}</div>
                                <div class="schedule-time">
                                    {{ $mulai->translatedFormat('l, d M Y') }} &middot;
                                    {{ $mulai->format('H:i') }} - {{ $selesai->format('H:i') }}
                                </div>
                            </div>

                            <span class="badge {{ $jadwal['block_status'] === 'Berjalan' ? 'badge-green' : 'badge-indigo' }}">
                                {{ $jadwal['block_status'] }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="empty-state">
                    Belum ada jadwal terdekat saat ini. Tambahkan tugas dan atur waktu luangmu agar jadwal otomatis tersusun.
                </div>
            @endif
        </div>

        <!-- Kolom Kanan: Peringatan Tugas Berisiko Terlambat -->
        <div class="card anim-masuk delay-7">
            <div class="section-header">
                <h3 class="section-title">Peringatan Tugas Berisiko</h3>
                <span class="badge {{ count($tugasBerisiko) > 0 ? 'badge-red' : 'badge-green' }}">
                    {{ count($tugasBerisiko) }} Tugas
                </span>
            </div>

            @if (count($tugasBerisiko) > 0)
                <div class="item-list">
                    @foreach ($tugasBerisiko as $tugas)
                        <div class="risk-item">
                            <div class="risk-top">
                                <div class="risk-title">{{ $tugas['title'] }}</div>
                                <span class="badge {{ $tugas['priority'] === 'Tinggi' ? 'badge-red' : 'badge-amber' }}">
                                    Prioritas {{ $tugas['priority'] }}
                                </span>
                            </div>

                            <div class="risk-meta">
                                <span>{{ $tugas['course_name'] }}</span>
                                <span>&middot;</span>
                                <span>Sisa {{ $tugas['remaining_minutes'] }} menit</span>
                                @if (!empty($tugas['deadline']))
                                    <span>&middot;</span>
                                    <span class="risk-deadline">
                                        Deadline: {{ Carbon::parse($tugas['deadline'])->translatedFormat('d M Y, H:i') }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="empty-state empty-state-safe">
                    Aman! Tidak ada tugas yang berisiko terlambat saat ini.
                </div>
            @endif
        </div>

    </section>
@endsection
