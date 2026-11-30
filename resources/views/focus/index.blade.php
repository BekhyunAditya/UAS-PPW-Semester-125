@extends('layouts.app')

@section('title', 'Sesi Pomodoro - KuyFokus')
@section('page-title', 'Sesi Pomodoro')

@section('content')
    <!-- ==================== HEADER HALAMAN ==================== -->
    <div class="page-header-row anim-masuk delay-1">
        <div>
            <p>Pilih blok jadwal atau metode yang direkomendasikan sistem, lalu mulai sesi fokus Pomodoro.</p>
        </div>
        <a href="{{ route('schedule.page') }}" class="btn btn-secondary">
            Lihat Jadwal Otomatis
        </a>
    </div>

    <!-- ==================== 2 KOLOM: TIMER & REKOMENDASI METODE ==================== -->
    <div class="dash-grid" style="margin-bottom: 24px;">

        <!-- ==================== KOLOM KIRI: TIMER POMODORO ==================== -->
        <div class="card anim-masuk delay-2">
            <div class="section-header">
                <h3 class="section-title">Timer Fokus</h3>
                <span class="badge badge-green" id="labelModeTimer">Mode Fokus</span>
            </div>

            <!-- Pilih Blok Jadwal -->
            <div class="form-group">
                <label for="pilihBlok" class="form-label">Blok Jadwal (Opsional untuk catat ke server)</label>
                <select id="pilihBlok" class="form-input" onchange="ubahBlokTerpilih()">
                    <option value="">-- Mode Timer Bebas (Tanpa blok jadwal) --</option>
                </select>
            </div>

            <!-- Pilihan Metode Pomodoro -->
            <div class="form-group">
                <label for="metodePomodoro" class="form-label">Metode Pomodoro</label>
                <select id="metodePomodoro" class="form-input" onchange="resetTimer()">
                    <option value="Klasik" selected>Klasik — 25 menit fokus / 5 menit istirahat</option>
                    <option value="Micro">Micro — 15 menit fokus / 5 menit istirahat</option>
                    <option value="Akademik">Akademik — 45 menit fokus / 15 menit istirahat</option>
                    <option value="JamEfektif">JamEfektif — 50 menit fokus / 10 menit istirahat</option>
                    <option value="DeskTime">DeskTime — 52 menit fokus / 17 menit istirahat</option>
                    <option value="DeepWork">DeepWork — 90 menit fokus / 25 menit istirahat</option>
                </select>
            </div>

            <!-- Banner Sesi Aktif -->
            <div class="session-active-bar" id="barSesiAktif">
                <div>
                    <strong>Sesi Fokus Berjalan:</strong>
                    <span id="teksSesiAktif">-</span>
                </div>
                <div class="filter-actions">
                    <button type="button" class="btn btn-success btn-sm" onclick="selesaikanSesiBackend()">Selesaikan</button>
                    <button type="button" class="btn btn-danger btn-sm" onclick="batalkanSesiBackend()">Batalkan</button>
                </div>
            </div>

            <!-- Kotak Timer Utama -->
            <div class="timer-box">
                <div class="timer-tabs">
                    <button type="button" class="timer-tab active" id="tabFokus" onclick="pilihMode('fokus')">Fokus</button>
                    <button type="button" class="timer-tab" id="tabIstirahat" onclick="pilihMode('istirahat')">Istirahat</button>
                </div>

                <div class="timer-display" id="tampilanJam">25:00</div>
                <div class="timer-target" id="infoBlokTerpilih">Mode Timer Bebas</div>
                <div id="infoSisaMenit" style="display: none; font-size: 13px; color: #a5b4fc; font-weight: 600; margin-top: -12px; margin-bottom: 18px;"></div>

                <div class="timer-controls">
                    <button type="button" class="btn-timer-start" id="tombolMulai" onclick="mulaiTimer()">Start</button>
                    <button type="button" class="btn-timer-ghost" onclick="jedaTimer()">Pause</button>
                    <button type="button" class="btn-timer-ghost" onclick="resetTimer()">Reset</button>
                    <button type="button" class="btn-timer-ghost" onclick="bukaModeMengambang()">Mode Mengambang</button>
                </div>
            </div>
        </div>

        <!-- ==================== KOLOM KANAN: REKOMENDASI METODE ==================== -->
        <div class="card anim-masuk delay-3">
            <div class="section-header">
                <h3 class="section-title">Rekomendasi Metode</h3>
                <span class="badge badge-indigo" id="jumlahRekomendasi">0 Tugas</span>
            </div>

            <div class="item-list" id="daftarRekomendasi">
                <div class="empty-state">Memuat rekomendasi metode Pomodoro...</div>
            </div>
        </div>

    </div>

    <!-- ==================== RIWAYAT SESI FOKUS ==================== -->
    <div class="card anim-masuk delay-4">
        <div class="section-header">
            <h3 class="section-title">Riwayat Sesi Fokus</h3>
            <span class="badge badge-indigo" id="jumlahRiwayat">0 Sesi</span>
        </div>

        <div class="item-list" id="daftarRiwayat">
            <div class="empty-state">Memuat riwayat sesi fokus...</div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    const DAFTAR_METODE = {
        Klasik:     { fokus: 25, istirahat: 5 },
        Micro:      { fokus: 15, istirahat: 5 },
        Akademik:   { fokus: 45, istirahat: 15 },
        JamEfektif: { fokus: 50, istirahat: 10 },
        DeskTime:   { fokus: 52, istirahat: 17 },
        DeepWork:   { fokus: 90, istirahat: 25 },
    };

    let daftarBlok = [];
    let blokTerpilih = null;
    let sesiAktifId = null;
    let modeTimer = 'fokus';
    let sisaDetik = 25 * 60;
    let intervalTimer = null;
    let jendelaPip = null;
    let kanvasPip = null;
    let videoPip = null;

    // ==================== 1. MUAT BLOK JADWAL & REKOMENDASI ====================

    async function muatBlokJadwal() {
        try {
            const res = await fetch('{{ route("schedule.index") }}', { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const hasil = await res.json();

            daftarBlok = (hasil.data || []).filter(b => b.block_status === 'Terjadwal' || b.block_status === 'Berjalan');
            const select = document.getElementById('pilihBlok');

            select.innerHTML = '<option value="">-- Mode Timer Bebas (Tanpa blok jadwal) --</option>' +
                daftarBlok.map(function (b) {
                    return `<option value="${b.id}">${amanHtml(b.task_title || 'Tugas')} (${formatRentangWaktu(b.start_time, b.end_time)})</option>`;
                }).join('');

            // Jika datang dari tombol "Mulai Fokus" di halaman Jadwal (?block_id=...), otomatis pilih bloknya
            const blockIdDariUrl = new URLSearchParams(window.location.search).get('block_id');
            if (blockIdDariUrl && daftarBlok.some(b => String(b.id) === String(blockIdDariUrl))) {
                select.value = blockIdDariUrl;
                await ubahBlokTerpilih();
            }
        } catch (err) {
            // Biarkan opsi default jika gagal
        }
    }

    async function ubahBlokTerpilih() {
        const id = document.getElementById('pilihBlok').value;
        blokTerpilih = daftarBlok.find(b => String(b.id) === String(id)) || null;

        if (!blokTerpilih) {
            document.getElementById('infoBlokTerpilih').textContent = 'Mode Timer Bebas';
            tampilkanSisaMenit(null);
            return;
        }

        document.getElementById('infoBlokTerpilih').textContent =
            'Tugas: ' + (blokTerpilih.task_title || 'Tugas');
        await muatSisaMenitTugas(blokTerpilih.task_id);
    }

    async function muatRekomendasi() {
        try {
            const res = await fetch('{{ route("focus-sessions.recommendations") }}', {
                headers: { 'Accept': 'application/json' }
            });
            if (!res.ok) return;

            const hasil = await res.json();
            const daftar = hasil.data || [];
            const wadah = document.getElementById('daftarRekomendasi');
            document.getElementById('jumlahRekomendasi').textContent = daftar.length + ' Tugas';

            if (daftar.length === 0) {
                wadah.innerHTML = '<div class="empty-state">Belum ada tugas aktif untuk direkomendasikan.</div>';
                return;
            }

            wadah.innerHTML = daftar.map(function (item) {
                const tugas = item.task;
                const tombolMetode = (item.recommended_methods || []).map(function (m) {
                    return `<button type="button" class="btn btn-secondary btn-sm" onclick="pakaiMetode('${m.method}')">
                                ${amanHtml(m.method)} (${m.focus_minutes}/${m.short_break_minutes} mnt)
                            </button>`;
                }).join('');

                return `
                    <div class="schedule-item" style="flex-direction: column; align-items: stretch; gap: 10px;">
                        <div style="display: flex; justify-content: space-between; gap: 8px; align-items: flex-start;">
                            <div>
                                <div class="schedule-title">${amanHtml(tugas.title)}</div>
                                <div class="schedule-time">${amanHtml(tugas.course_name)} &middot; Sisa ${tugas.remaining_minutes} menit &middot; ${amanHtml(tugas.work_type)}</div>
                            </div>
                            <span class="badge ${tugas.priority === 'Tinggi' ? 'badge-red' : 'badge-indigo'}">${amanHtml(tugas.priority)}</span>
                        </div>
                        <div class="task-badges">${tombolMetode}</div>
                    </div>
                `;
            }).join('');
        } catch (err) {
            document.getElementById('daftarRekomendasi').innerHTML =
                '<div class="empty-state">Gagal memuat rekomendasi metode.</div>';
        }
    }

    function pakaiMetode(namaMetode) {
        if (!DAFTAR_METODE[namaMetode]) return;
        document.getElementById('metodePomodoro').value = namaMetode;
        pilihMode('fokus');
        tampilkanNotifikasi('Metode Pomodoro diatur ke ' + namaMetode + '.', 'success');
    }

    // ==================== 2. TIMER POMODORO & LOCALSTORAGE ====================

    function ambilDurasiMenit() {
        const metode = document.getElementById('metodePomodoro').value;
        const aturan = DAFTAR_METODE[metode] || DAFTAR_METODE.Klasik;
        return modeTimer === 'fokus' ? aturan.fokus : aturan.istirahat;
    }

    function pilihMode(mode) {
        modeTimer = mode;
        document.getElementById('tabFokus').classList.toggle('active', mode === 'fokus');
        document.getElementById('tabIstirahat').classList.toggle('active', mode === 'istirahat');
        document.getElementById('labelModeTimer').textContent = mode === 'fokus' ? 'Mode Fokus' : 'Mode Istirahat';
        resetTimer();
    }

    function perbaruiTampilanJam() {
        const menit = String(Math.floor(sisaDetik / 60)).padStart(2, '0');
        const detik = String(sisaDetik % 60).padStart(2, '0');
        const teksJam = `${menit}:${detik}`;
        document.getElementById('tampilanJam').textContent = teksJam;

        if (jendelaPip && !jendelaPip.closed) {
            const jamPip = jendelaPip.document.getElementById('pipJam');
            if (jamPip) jamPip.textContent = teksJam;
        }
        if (kanvasPip) gambarKanvasPip(teksJam);
    }

    function simpanStatusTimer(berjalan) {
        localStorage.setItem('kuyfokus_pomodoro', JSON.stringify({
            berjalan: berjalan,
            mode: modeTimer,
            metode: document.getElementById('metodePomodoro').value,
            judul: blokTerpilih ? (blokTerpilih.task_title || 'Tugas') : '',
            sisaDetik: sisaDetik,
            selesaiPada: berjalan ? Date.now() + (sisaDetik * 1000) : null,
        }));
    }

    function jalankanHitungMundur() {
        document.getElementById('tombolMulai').textContent = 'Berjalan...';
        intervalTimer = setInterval(async function () {
            if (sisaDetik <= 0) {
                clearInterval(intervalTimer);
                intervalTimer = null;
                document.getElementById('tombolMulai').textContent = 'Start';
                localStorage.removeItem('kuyfokus_pomodoro');

                if (modeTimer === 'fokus' && sesiAktifId) {
                    await selesaikanSesiBackend(true);
                    pilihMode('istirahat');
                    return;
                }

                tampilkanNotifikasi(
                    modeTimer === 'fokus' ? 'Waktu fokus selesai! Saatnya istirahat.' : 'Waktu istirahat selesai!',
                    'success'
                );
                return;
            }
            sisaDetik--;
            perbaruiTampilanJam();
        }, 1000);
    }

    async function mulaiTimer() {
        if (intervalTimer !== null) return;

        if (modeTimer === 'fokus' && blokTerpilih && !sesiAktifId) {
            const berhasil = await mulaiSesiBackend();
            if (!berhasil) return;
        }

        simpanStatusTimer(true);
        jalankanHitungMundur();
    }

    function jedaTimer() {
        if (intervalTimer !== null) {
            clearInterval(intervalTimer);
            intervalTimer = null;
            document.getElementById('tombolMulai').textContent = 'Start';
            simpanStatusTimer(false);
        }
    }

    function resetTimer() {
        if (intervalTimer !== null) {
            clearInterval(intervalTimer);
            intervalTimer = null;
            document.getElementById('tombolMulai').textContent = 'Start';
        }
        sisaDetik = ambilDurasiMenit() * 60;
        perbaruiTampilanJam();
        localStorage.removeItem('kuyfokus_pomodoro');
    }

    function pulihkanTimerDariPenyimpanan() {
        const simpanan = localStorage.getItem('kuyfokus_pomodoro');
        if (!simpanan) {
            perbaruiTampilanJam();
            return;
        }

        const data = JSON.parse(simpanan);
        if (data.metode && DAFTAR_METODE[data.metode]) {
            document.getElementById('metodePomodoro').value = data.metode;
        }

        modeTimer = data.mode || 'fokus';
        document.getElementById('tabFokus').classList.toggle('active', modeTimer === 'fokus');
        document.getElementById('tabIstirahat').classList.toggle('active', modeTimer === 'istirahat');
        document.getElementById('labelModeTimer').textContent = modeTimer === 'fokus' ? 'Mode Fokus' : 'Mode Istirahat';

        if (data.judul) {
            document.getElementById('infoBlokTerpilih').textContent = 'Tugas: ' + data.judul;
        }

        if (data.berjalan && data.selesaiPada) {
            sisaDetik = Math.max(0, Math.round((data.selesaiPada - Date.now()) / 1000));
            perbaruiTampilanJam();
            if (sisaDetik > 0) jalankanHitungMundur();
        } else {
            sisaDetik = data.sisaDetik ?? (ambilDurasiMenit() * 60);
            perbaruiTampilanJam();
        }
    }

    // ==================== 3. MODE MENGAMBANG (PICTURE-IN-PICTURE) ====================

    async function bukaModeMengambang() {
        const teksJam = document.getElementById('tampilanJam').textContent;
        const labelMode = modeTimer === 'fokus' ? 'Mode Fokus' : 'Mode Istirahat';
        const judulTugas = blokTerpilih ? (blokTerpilih.task_title || 'KuyFokus') : 'KuyFokus Pomodoro';

        if ('documentPictureInPicture' in window) {
            try {
                jendelaPip = await window.documentPictureInPicture.requestWindow({ width: 280, height: 155 });
                jendelaPip.document.body.style.cssText =
                    'margin:0;height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:center;' +
                    'background:#0f172a;color:#fff;font-family:system-ui,sans-serif;text-align:center;padding:12px;box-sizing:border-box;';
                jendelaPip.document.body.innerHTML = `
                    <div style="font-size:11px;color:#94a3b8;text-transform:uppercase;">${labelMode}</div>
                    <div id="pipJam" style="font-size:44px;font-weight:700;margin:4px 0;">${teksJam}</div>
                    <div style="font-size:12px;color:#cbd5e1;margin-bottom:10px;">${amanHtml(judulTugas)}</div>
                    <div style="display:flex;gap:8px;">
                        <button id="pipStart" style="padding:6px 14px;border-radius:8px;border:none;background:#fff;color:#0f172a;font-weight:700;cursor:pointer;">Start</button>
                        <button id="pipPause" style="padding:6px 14px;border-radius:8px;border:1px solid rgba(255,255,255,0.25);background:transparent;color:#fff;font-weight:600;cursor:pointer;">Pause</button>
                    </div>
                `;
                jendelaPip.document.getElementById('pipStart').onclick = () => mulaiTimer();
                jendelaPip.document.getElementById('pipPause').onclick = () => jedaTimer();
                return;
            } catch (err) {}
        }

        if (document.pictureInPictureEnabled) {
            try {
                if (!kanvasPip) {
                    kanvasPip = document.createElement('canvas');
                    kanvasPip.width = 320;
                    kanvasPip.height = 180;
                    videoPip = document.createElement('video');
                    videoPip.muted = true;
                    videoPip.srcObject = kanvasPip.captureStream(10);
                }
                gambarKanvasPip(teksJam);
                await videoPip.play();
                await videoPip.requestPictureInPicture();
                return;
            } catch (err) {}
        }

        tampilkanNotifikasi('Browser ini belum mendukung Mode Mengambang. Gunakan Chrome atau Edge.', 'error');
    }

    function gambarKanvasPip(teksJam) {
        const ctx = kanvasPip.getContext('2d');
        ctx.fillStyle = '#0f172a';
        ctx.fillRect(0, 0, 320, 180);
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 58px sans-serif';
        ctx.textAlign = 'center';
        ctx.fillText(teksJam, 160, 110);
    }

    // ==================== 4. INTEGRASI SESI FOKUS BACKEND ====================

    async function muatSisaMenitTugas(taskId) {
        if (!taskId) return;
        try {
            const res = await fetch(`/tasks/${taskId}`, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const hasil = await res.json();
            tampilkanSisaMenit(hasil.data);
        } catch (err) {}
    }

    function tampilkanSisaMenit(tugas) {
        const el = document.getElementById('infoSisaMenit');
        if (!tugas) {
            el.style.display = 'none';
            return;
        }
        el.textContent = `Sisa estimasi tugas: ${tugas.remaining_minutes} / ${tugas.estimated_minutes} menit`;
        el.style.display = 'block';
    }

    async function muatRiwayatSesi() {
        try {
            const res = await fetch('{{ route("focus-sessions.index") }}', { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const hasil = await res.json();
            tampilkanRiwayat(hasil.data || []);
            if (hasil.active_session) setSesiAktifUI(hasil.active_session);
            else hapusSesiAktifUI();
        } catch (err) {}
    }

    async function mulaiSesiBackend() {
        const res = await fetch('{{ route("focus-sessions.store") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({
                task_id: blokTerpilih.task_id,
                schedule_block_id: blokTerpilih.id,
                method: document.getElementById('metodePomodoro').value,
            }),
        });

        const hasil = await res.json();
        if (!res.ok) {
            tampilkanNotifikasi(hasil.message || 'Gagal memulai sesi fokus.', 'error');
            return false;
        }

        setSesiAktifUI(hasil.data);
        tampilkanNotifikasi(hasil.message || 'Sesi fokus dimulai.', 'success');
        return true;
    }

    async function selesaikanSesiBackend(otomatis = false) {
        if (!sesiAktifId) return;
        jedaTimer();

        const res = await fetch(`/focus-sessions/${sesiAktifId}/complete`, {
            method: 'PATCH',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
        });
        const hasil = await res.json();
        if (!res.ok) {
            tampilkanNotifikasi(hasil.message || 'Gagal menyelesaikan sesi fokus.', 'error');
            return;
        }

        const tugasTerbaru = hasil.data?.task;
        const durasi = hasil.data?.duration_minutes ?? 0;
        if (tugasTerbaru) tampilkanSisaMenit(tugasTerbaru);

        tampilkanNotifikasi(
            tugasTerbaru
                ? `Sesi selesai (+${durasi} mnt). Sisa estimasi "${tugasTerbaru.title}": ${tugasTerbaru.remaining_minutes} menit.`
                : 'Sesi fokus selesai.',
            'success'
        );
        hapusSesiAktifUI();
        if (!otomatis) resetTimer();
        muatRiwayatSesi();
        muatRekomendasi();
        muatBlokJadwal();
    }

    async function batalkanSesiBackend() {
        if (!sesiAktifId || !confirm('Batalkan sesi fokus yang sedang berjalan?')) return;
        jedaTimer();

        const res = await fetch(`/focus-sessions/${sesiAktifId}/cancel`, {
            method: 'PATCH',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
        });
        const hasil = await res.json();
        tampilkanNotifikasi(hasil.message || 'Sesi fokus dibatalkan.', res.ok ? 'success' : 'error');
        if (res.ok) {
            hapusSesiAktifUI();
            resetTimer();
            muatRiwayatSesi();
        }
    }

    async function hapusRiwayatSesi(id) {
        if (!confirm('Hapus riwayat sesi fokus ini?')) return;
        const res = await fetch(`/focus-sessions/${id}`, {
            method: 'DELETE',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
        });
        const hasil = await res.json();
        tampilkanNotifikasi(hasil.message || 'Riwayat sesi dihapus.', res.ok ? 'success' : 'error');
        muatRiwayatSesi();
        muatRekomendasi();
    }

    function setSesiAktifUI(sesi) {
        sesiAktifId = sesi.id;
        document.getElementById('teksSesiAktif').textContent = (sesi.task_title || 'Tugas') + ' (' + sesi.method + ')';
        document.getElementById('barSesiAktif').classList.add('show');
        if (sesi.task_id) muatSisaMenitTugas(sesi.task_id);
    }

    function hapusSesiAktifUI() {
        sesiAktifId = null;
        document.getElementById('barSesiAktif').classList.remove('show');
    }

    function tampilkanRiwayat(daftar) {
        const wadah = document.getElementById('daftarRiwayat');
        document.getElementById('jumlahRiwayat').textContent = daftar.length + ' Sesi';

        if (daftar.length === 0) {
            wadah.innerHTML = '<div class="empty-state">Belum ada riwayat sesi fokus.</div>';
            return;
        }

        wadah.innerHTML = daftar.map(function (sesi) {
            const badge = sesi.session_status === 'Selesai'
                ? 'badge-green'
                : (sesi.session_status === 'Batal' ? 'badge-red' : 'badge-indigo');

            return `
                <div class="schedule-item">
                    <div>
                        <div class="schedule-title">${amanHtml(sesi.task_title || 'Tugas')}</div>
                        <div class="schedule-time">Metode ${amanHtml(sesi.method)} &middot; ${sesi.duration_minutes || 0} menit</div>
                    </div>
                    <div class="filter-actions" style="align-items: center;">
                        <span class="badge ${badge}">${amanHtml(sesi.session_status)}</span>
                        <button type="button" class="btn btn-danger btn-sm" onclick="hapusRiwayatSesi(${sesi.id})">Hapus</button>
                    </div>
                </div>
            `;
        }).join('');
    }

    function formatRentangWaktu(mulaiStr, selesaiStr) {
        if (!mulaiStr || !selesaiStr) return '-';
        const mulai = new Date(mulaiStr.replace(' ', 'T'));
        const selesai = new Date(selesaiStr.replace(' ', 'T'));
        const tgl = mulai.toLocaleDateString('id-ID', { weekday: 'short', day: '2-digit', month: 'short' });
        const jamMulai = mulai.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        const jamSelesai = selesai.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        return `${tgl} · ${jamMulai} – ${jamSelesai}`;
    }

    function amanHtml(teks) {
        const div = document.createElement('div');
        div.textContent = teks ?? '';
        return div.innerHTML;
    }

    document.addEventListener('DOMContentLoaded', function () {
        pulihkanTimerDariPenyimpanan();
        muatBlokJadwal();
        muatRekomendasi();
        muatRiwayatSesi();
    });
</script>
@endpush
