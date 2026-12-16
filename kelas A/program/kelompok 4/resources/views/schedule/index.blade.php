@extends('layouts.app')

@section('title', 'Jadwal Otomatis - KuyFokus')
@section('page-title', 'Jadwal Otomatis')

@section('content')
    <div class="page-header-row anim-masuk delay-1">
        <div>
            <p>Jadwal belajar disusun otomatis dari daftar tugas aktif dan slot waktu luangmu.</p>
        </div>
        <div class="filter-actions">
            <a href="{{ route('focus-sessions.page') }}" class="btn btn-secondary">
                Buka Sesi Pomodoro
            </a>
            <button type="button" class="btn btn-primary" onclick="susunUlangJadwal()">
                Susun Ulang Jadwal
            </button>
        </div>
    </div>

    <section class="stats-grid anim-masuk delay-2" style="grid-template-columns: repeat(3, 1fr);">
        <div class="stat-card">
            <div>
                <div class="stat-label">Total Blok Jadwal</div>
                <div class="stat-value" id="statTotalBlok">0</div>
                <div class="stat-sub">Semua blok yang tersusun</div>
            </div>
            <div class="stat-icon icon-indigo">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="4" width="18" height="18" rx="2"></rect>
                    <path d="M16 2v4M8 2v4M3 10h18"></path>
                </svg>
            </div>
        </div>

        <div class="stat-card">
            <div>
                <div class="stat-label">Siap Dikerjakan</div>
                <div class="stat-value" id="statAktifBlok">0</div>
                <div class="stat-sub">Status Terjadwal / Berjalan</div>
            </div>
            <div class="stat-icon icon-violet">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polygon points="6 4 20 12 6 20 6 4"></polygon>
                </svg>
            </div>
        </div>

        <div class="stat-card">
            <div>
                <div class="stat-label">Blok Selesai</div>
                <div class="stat-value" id="statSelesaiBlok">0</div>
                <div class="stat-sub">Berhasil diselesaikan</div>
            </div>
            <div class="stat-icon icon-green">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="9"></circle>
                    <path d="M9 12l2 2 4-4"></path>
                </svg>
            </div>
        </div>
    </section>

    <div class="card anim-masuk delay-3">
        <div class="section-header">
            <h3 class="section-title">Daftar Blok Jadwal Belajar</h3>
            <span class="badge badge-indigo" id="jumlahJadwal">0 Blok</span>
        </div>

        <div class="item-list" id="daftarJadwal">
            <div class="empty-state">Memuat jadwal belajar...</div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const urlPomodoro = '{{ route("focus-sessions.page") }}';

    async function muatJadwal() {
        try {
            const res = await fetch('{{ route("schedule.index") }}', {
                headers: { 'Accept': 'application/json' }
            });
            const hasil = await res.json();
            tampilkanJadwal(hasil.data || []);
        } catch (err) {
            tampilkanNotifikasi('Gagal memuat jadwal belajar.', 'error');
        }
    }

    function tampilkanJadwal(daftar) {
        const wadah = document.getElementById('daftarJadwal');
        document.getElementById('jumlahJadwal').textContent = daftar.length + ' Blok';

        const aktif = daftar.filter(b => b.block_status === 'Terjadwal' || b.block_status === 'Berjalan').length;
        const selesai = daftar.filter(b => b.block_status === 'Selesai').length;
        document.getElementById('statTotalBlok').textContent = daftar.length;
        document.getElementById('statAktifBlok').textContent = aktif;
        document.getElementById('statSelesaiBlok').textContent = selesai;

        if (daftar.length === 0) {
            wadah.innerHTML = `
                <div class="empty-state">
                    Belum ada jadwal tersusun. Pastikan kamu sudah menambahkan tugas dan waktu luang, lalu klik <strong>Susun Ulang Jadwal</strong>.
                </div>
            `;
            return;
        }

        wadah.innerHTML = daftar.map(function (blok) {
            const badge = warnaStatusBlok(blok.block_status);
            const bisaFokus = blok.block_status === 'Terjadwal' || blok.block_status === 'Berjalan';
            const bisaHapus = blok.block_status === 'Terlewat';

            return `
                <div class="schedule-item">
                    <div>
                        <div class="schedule-title">${amanHtml(blok.task_title || 'Tugas')}</div>
                        <div class="schedule-time">
                            ${formatRentangWaktu(blok.start_time, blok.end_time)}
                        </div>
                    </div>
                    <div class="filter-actions" style="align-items: center;">
                        <span class="badge ${badge}">${amanHtml(blok.block_status)}</span>
                        ${bisaFokus
                            ? `<a href="${urlPomodoro}?block_id=${blok.id}" class="btn btn-primary btn-sm">Mulai Fokus &rarr;</a>`
                            : ''}
                        ${bisaHapus
                            ? `<button type="button" class="btn btn-danger btn-sm" onclick="hapusBlokTerlewat(${blok.id})">Hapus</button>`
                            : ''}
                    </div>
                </div>
            `;
        }).join('');
    }

    async function susunUlangJadwal() {
        try {
            const res = await fetch('{{ route("schedule.rebuild") }}', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
            });
            const hasil = await res.json();

            if (!res.ok) {
                tampilkanNotifikasi(hasil.message || 'Gagal menyusun ulang jadwal.', 'error');
                return;
            }

            tampilkanNotifikasi(hasil.message || 'Jadwal berhasil disusun ulang.', 'success');
            tampilkanJadwal(hasil.data || []);
        } catch (err) {
            tampilkanNotifikasi('Terjadi kesalahan saat menyusun ulang jadwal.', 'error');
        }
    }

    async function hapusBlokTerlewat(id) {
        if (!confirm('Hapus blok jadwal yang terlewat ini?')) return;

        try {
            const res = await fetch(`/schedule/${id}`, {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
            });
            const hasil = await res.json();

            if (!res.ok) {
                tampilkanNotifikasi(hasil.message || 'Gagal menghapus blok jadwal.', 'error');
                return;
            }

            tampilkanNotifikasi(hasil.message || 'Blok jadwal terlewat berhasil dihapus.', 'success');
            muatJadwal();
        } catch (err) {
            tampilkanNotifikasi('Terjadi kesalahan saat menghapus blok jadwal.', 'error');
        }
    }

    function warnaStatusBlok(status) {
        if (status === 'Selesai') return 'badge-green';
        if (status === 'Berjalan') return 'badge-amber';
        if (status === 'Terlewat') return 'badge-red';
        return 'badge-indigo';
    }

    function formatRentangWaktu(mulaiStr, selesaiStr) {
        if (!mulaiStr || !selesaiStr) return '-';
        const mulai = new Date(mulaiStr.replace(' ', 'T'));
        const selesai = new Date(selesaiStr.replace(' ', 'T'));
        const tgl = mulai.toLocaleDateString('id-ID', { weekday: 'short', day: '2-digit', month: 'short', year: 'numeric' });
        const jamMulai = mulai.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        const jamSelesai = selesai.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        return `${tgl} · ${jamMulai} – ${jamSelesai}`;
    }

    function amanHtml(teks) {
        const div = document.createElement('div');
        div.textContent = teks ?? '';
        return div.innerHTML;
    }

    document.addEventListener('DOMContentLoaded', muatJadwal);
</script>
@endpush
