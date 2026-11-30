@extends('layouts.app')

@section('title', 'Jadwal & Pomodoro - KuyFokus')
@section('page-title', 'Jadwal & Sesi Pomodoro')

@section('content')
    <!-- ==================== HEADER HALAMAN ==================== -->
    <div class="page-header-row anim-masuk delay-1">
        <div>
            <p>Lihat blok jadwal belajar otomatis yang disusun sistem dan jalankan sesi fokus Pomodoro.</p>
        </div>
        <button type="button" class="btn btn-primary" onclick="susunUlangJadwal()">
            Susun Ulang Jadwal
        </button>
    </div>

    <!-- ==================== 2 KOLOM: JADWAL & TIMER POMODORO ==================== -->
    <div class="dash-grid" style="margin-bottom: 24px;">

        <!-- ==================== KOLOM KIRI: DAFTAR JADWAL OTOMATIS ==================== -->
        <div class="card anim-masuk delay-2">
            <div class="section-header">
                <h3 class="section-title">Blok Jadwal Belajar</h3>
                <span class="badge badge-indigo" id="jumlahJadwal">0 Blok</span>
            </div>

            <div class="item-list" id="daftarJadwal">
                <div class="empty-state">Memuat jadwal belajar...</div>
            </div>
        </div>

        <!-- ==================== KOLOM KANAN: TIMER POMODORO ==================== -->
        <div class="card anim-masuk delay-3" id="pomodoro">
            <div class="section-header">
                <h3 class="section-title">Timer Pomodoro</h3>
                <span class="badge badge-green" id="labelModeTimer">Mode Fokus</span>
            </div>

            <!-- Pilihan Metode Pomodoro (sesuai SesiPomodoroService di backend) -->
            <div class="form-group">
                <label for="metodePomodoro" class="form-label">Metode Pomodoro</label>
                <select id="metodePomodoro" class="form-input" onchange="gantiMetode()">
                    <option value="Klasik" selected>Klasik — 25 menit fokus / 5 menit istirahat</option>
                    <option value="Micro">Micro — 15 menit fokus / 5 menit istirahat</option>
                    <option value="Akademik">Akademik — 45 menit fokus / 15 menit istirahat</option>
                    <option value="JamEfektif">JamEfektif — 50 menit fokus / 10 menit istirahat</option>
                    <option value="DeskTime">DeskTime — 52 menit fokus / 17 menit istirahat</option>
                    <option value="DeepWork">DeepWork — 90 menit fokus / 25 menit istirahat</option>
                </select>
            </div>

            <!-- Banner Sesi Aktif (muncul jika sesi tercatat di backend) -->
            <div class="session-active-bar" id="barSesiAktif">
                <div>
                    <strong>Sesi Fokus Tercatat:</strong>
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
                <div class="timer-target" id="infoBlokTerpilih">
                    Belum memilih blok jadwal (Timer tetap bisa dijalankan bebas)
                </div>
                <div id="infoSisaMenit" style="display: none; font-size: 13px; color: #a5b4fc; font-weight: 600; margin-top: -12px; margin-bottom: 18px;"></div>

                <div class="timer-controls">
                    <button type="button" class="btn-timer-start" id="tombolMulai" onclick="mulaiTimer()">Start</button>
                    <button type="button" class="btn-timer-ghost" onclick="jedaTimer()">Pause</button>
                    <button type="button" class="btn-timer-ghost" onclick="resetTimer()">Reset</button>
                    <button type="button" class="btn-timer-ghost" onclick="bukaModeMengambang()" title="Tampilkan timer mengambang di atas tab atau aplikasi lain">
                        Mode Mengambang
                    </button>
                </div>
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

    // Daftar durasi metode sesuai SesiPomodoroService di backend
    const DAFTAR_METODE = {
        Klasik:     { fokus: 25, istirahat: 5 },
        Micro:      { fokus: 15, istirahat: 5 },
        Akademik:   { fokus: 45, istirahat: 15 },
        JamEfektif: { fokus: 50, istirahat: 10 },
        DeskTime:   { fokus: 52, istirahat: 17 },
        DeepWork:   { fokus: 90, istirahat: 25 },
    };

    // State sederhana untuk Timer & Sesi
    let modeTimer = 'fokus';
    let sisaDetik = 25 * 60;
    let intervalTimer = null;
    let blokTerpilih = null;
    let sesiAktifId = null;
    let jendelaPip = null;
    let kanvasPip = null;
    let videoPip = null;

    // ==================== 1. JADWAL OTOMATIS ====================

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

        if (daftar.length === 0) {
            wadah.innerHTML = `
                <div class="empty-state">
                    Belum ada jadwal tersusun. Pastikan kamu sudah menambahkan tugas & waktu luang, lalu klik <strong>Susun Ulang Jadwal</strong>.
                </div>
            `;
            return;
        }

        wadah.innerHTML = daftar.map(function (blok) {
            const badge = warnaStatusBlok(blok.block_status);
            const bisaFokus = blok.block_status === 'Terjadwal' || blok.block_status === 'Berjalan';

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
                            ? `<button type="button" class="btn btn-primary btn-sm" onclick='pilihBlokUntukFokus(${JSON.stringify(blok)})'>Fokus</button>`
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

    // ==================== 2. TIMER POMODORO ====================

    async function pilihBlokUntukFokus(blok) {
        blokTerpilih = blok;
        document.getElementById('infoBlokTerpilih').textContent =
            'Tugas terpilih: ' + (blok.task_title || 'Tugas') + ' (' + formatRentangWaktu(blok.start_time, blok.end_time) + ')';
        pilihMode('fokus');
        await muatSisaMenitTugas(blok.task_id);
        tampilkanNotifikasi('Blok jadwal dipilih. Klik Start untuk memulai sesi fokus.', 'success');
    }

    async function muatSisaMenitTugas(taskId) {
        if (!taskId) return;
        try {
            const res = await fetch(`/tasks/${taskId}`, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const hasil = await res.json();
            tampilkanSisaMenit(hasil.data);
        } catch (err) {
            // Abaikan jika gagal ambil detail tugas
        }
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

    function ambilDurasiMenit() {
        const metode = document.getElementById('metodePomodoro').value;
        const aturan = DAFTAR_METODE[metode] || DAFTAR_METODE.Klasik;
        return modeTimer === 'fokus' ? aturan.fokus : aturan.istirahat;
    }

    function gantiMetode() {
        resetTimer();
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

        // Ikut perbarui jendela mengambang (Picture-in-Picture) jika sedang terbuka
        if (jendelaPip && !jendelaPip.closed) {
            const jamPip = jendelaPip.document.getElementById('pipJam');
            const modePip = jendelaPip.document.getElementById('pipMode');
            if (jamPip) jamPip.textContent = teksJam;
            if (modePip) modePip.textContent = modeTimer === 'fokus' ? 'Mode Fokus' : 'Mode Istirahat';
        }

        if (kanvasPip) {
            gambarKanvasPip(teksJam);
        }
    }

    // ==================== MODE MENGAMBANG (PICTURE-IN-PICTURE) ====================
    // Tetap terlihat di atas situs lain / aplikasi lain saat pindah tab

    async function bukaModeMengambang() {
        const menit = String(Math.floor(sisaDetik / 60)).padStart(2, '0');
        const detik = String(sisaDetik % 60).padStart(2, '0');
        const teksJam = `${menit}:${detik}`;
        const labelMode = modeTimer === 'fokus' ? 'Mode Fokus' : 'Mode Istirahat';
        const judulTugas = blokTerpilih ? (blokTerpilih.task_title || 'KuyFokus') : 'KuyFokus Pomodoro';

        // Cara 1: Document Picture-in-Picture (Chrome / Edge terbaru — bisa ada tombol langsung)
        if ('documentPictureInPicture' in window) {
            try {
                jendelaPip = await window.documentPictureInPicture.requestWindow({
                    width: 280,
                    height: 155,
                });

                jendelaPip.document.body.style.cssText =
                    'margin:0;height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:center;' +
                    'background:#0f172a;color:#fff;font-family:system-ui,sans-serif;text-align:center;padding:12px;box-sizing:border-box;';

                jendelaPip.document.body.innerHTML = `
                    <div id="pipMode" style="font-size:11px;color:#94a3b8;text-transform:uppercase;letter-spacing:0.08em;">${labelMode}</div>
                    <div id="pipJam" style="font-size:44px;font-weight:700;letter-spacing:0.04em;margin:4px 0;">${teksJam}</div>
                    <div style="font-size:12px;color:#cbd5e1;margin-bottom:10px;max-width:240px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${amanHtml(judulTugas)}</div>
                    <div style="display:flex;gap:8px;">
                        <button id="pipStart" style="padding:6px 14px;border-radius:8px;border:none;background:#fff;color:#0f172a;font-weight:700;cursor:pointer;">Start</button>
                        <button id="pipPause" style="padding:6px 14px;border-radius:8px;border:1px solid rgba(255,255,255,0.25);background:transparent;color:#fff;font-weight:600;cursor:pointer;">Pause</button>
                    </div>
                `;

                jendelaPip.document.getElementById('pipStart').onclick = () => mulaiTimer();
                jendelaPip.document.getElementById('pipPause').onclick = () => jedaTimer();
                return;
            } catch (err) {
                // Lanjut ke cara cadangan jika ditolak
            }
        }

        // Cara 2 (Cadangan): Video Picture-in-Picture dari Canvas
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
            } catch (err) {
                tampilkanNotifikasi('Gagal membuka jendela mengambang.', 'error');
                return;
            }
        }

        tampilkanNotifikasi('Browser ini belum mendukung Mode Mengambang. Gunakan Chrome atau Edge.', 'error');
    }

    function gambarKanvasPip(teksJam) {
        const ctx = kanvasPip.getContext('2d');
        ctx.fillStyle = '#0f172a';
        ctx.fillRect(0, 0, 320, 180);

        ctx.fillStyle = '#94a3b8';
        ctx.font = '600 14px sans-serif';
        ctx.textAlign = 'center';
        ctx.fillText(modeTimer === 'fokus' ? 'MODE FOKUS' : 'MODE ISTIRAHAT', 160, 48);

        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 58px sans-serif';
        ctx.fillText(teksJam, 160, 118);

        ctx.fillStyle = '#818cf8';
        ctx.font = '600 13px sans-serif';
        ctx.fillText('KuyFokus Pomodoro', 160, 152);
    }

    function simpanStatusTimer(berjalan) {
        const data = {
            berjalan: berjalan,
            mode: modeTimer,
            metode: document.getElementById('metodePomodoro').value,
            judul: blokTerpilih ? (blokTerpilih.task_title || 'Tugas') : '',
            sisaDetik: sisaDetik,
            selesaiPada: berjalan ? Date.now() + (sisaDetik * 1000) : null,
        };
        localStorage.setItem('kuyfokus_pomodoro', JSON.stringify(data));
    }

    function jalankanHitungMundur() {
        document.getElementById('tombolMulai').textContent = 'Berjalan...';
        intervalTimer = setInterval(async function () {
            if (sisaDetik <= 0) {
                clearInterval(intervalTimer);
                intervalTimer = null;
                document.getElementById('tombolMulai').textContent = 'Start';
                localStorage.removeItem('kuyfokus_pomodoro');

                // Saat waktu fokus habis (00:00), otomatis selesaikan sesi ke server & perbarui sisa menit
                if (modeTimer === 'fokus' && sesiAktifId) {
                    await selesaikanSesiBackend(true);
                    pilihMode('istirahat');
                    return;
                }

                tampilkanNotifikasi(
                    modeTimer === 'fokus'
                        ? 'Waktu fokus selesai! Saatnya istirahat sejenak.'
                        : 'Waktu istirahat selesai! Siap lanjut fokus lagi.',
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

        // Jika user memilih blok jadwal & sedang mode fokus & belum ada sesi di backend, catat sesi ke server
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
            document.getElementById('infoBlokTerpilih').textContent = 'Tugas terpilih: ' + data.judul;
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

    // ==================== 3. INTEGRASI SESI FOKUS BACKEND ====================

    async function muatRiwayatSesi() {
        try {
            const res = await fetch('{{ route("focus-sessions.index") }}', {
                headers: { 'Accept': 'application/json' }
            });
            if (!res.ok) return;

            const hasil = await res.json();
            tampilkanRiwayat(hasil.data || []);

            if (hasil.active_session) {
                setSesiAktifUI(hasil.active_session);
            } else {
                hapusSesiAktifUI();
            }
        } catch (err) {
            document.getElementById('daftarRiwayat').innerHTML =
                '<div class="empty-state">Riwayat sesi belum tersedia.</div>';
        }
    }

    async function mulaiSesiBackend() {
        try {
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
                tampilkanNotifikasi(hasil.message || 'Gagal memulai sesi fokus di server.', 'error');
                return false;
            }

            setSesiAktifUI(hasil.data);
            tampilkanNotifikasi(hasil.message || 'Sesi fokus dimulai.', 'success');
            muatJadwal();
            return true;
        } catch (err) {
            tampilkanNotifikasi('Gagal terhubung ke server sesi fokus.', 'error');
            return false;
        }
    }

    async function selesaikanSesiBackend(otomatis = false) {
        if (!sesiAktifId) return;
        jedaTimer();

        const res = await fetch(`/focus-sessions/${sesiAktifId}/complete`, {
            method: 'PATCH',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
        });

        const hasil = await res.json();

        if (!res.ok) {
            tampilkanNotifikasi(hasil.message || 'Gagal menyelesaikan sesi fokus.', 'error');
            return;
        }

        // Perbarui tampilan sisa menit tugas di layar dari response backend
        const tugasTerbaru = hasil.data?.task;
        const durasi = hasil.data?.duration_minutes ?? 0;
        if (tugasTerbaru) {
            tampilkanSisaMenit(tugasTerbaru);
        }

        const pesanSukses = tugasTerbaru
            ? `Sesi selesai (+${durasi} mnt). Sisa estimasi "${tugasTerbaru.title}": ${tugasTerbaru.remaining_minutes} menit.`
            : (hasil.message || 'Sesi fokus selesai.');

        tampilkanNotifikasi(pesanSukses, 'success');
        hapusSesiAktifUI();
        if (!otomatis) resetTimer();
        muatJadwal();
        muatRiwayatSesi();
    }

    async function batalkanSesiBackend() {
        if (!sesiAktifId) return;
        if (!confirm('Yakin ingin membatalkan sesi fokus yang sedang berjalan?')) return;
        jedaTimer();

        const res = await fetch(`/focus-sessions/${sesiAktifId}/cancel`, {
            method: 'PATCH',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
        });

        const hasil = await res.json();
        tampilkanNotifikasi(hasil.message || 'Sesi fokus dibatalkan.', res.ok ? 'success' : 'error');
        if (res.ok) {
            hapusSesiAktifUI();
            resetTimer();
            muatJadwal();
            muatRiwayatSesi();
        }
    }

    async function hapusRiwayatSesi(id) {
        if (!confirm('Hapus riwayat sesi fokus ini?')) return;

        const res = await fetch(`/focus-sessions/${id}`, {
            method: 'DELETE',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
        });

        const hasil = await res.json();
        tampilkanNotifikasi(hasil.message || 'Riwayat sesi dihapus.', res.ok ? 'success' : 'error');
        muatRiwayatSesi();
        muatJadwal();
    }

    function setSesiAktifUI(sesi) {
        sesiAktifId = sesi.id;
        document.getElementById('teksSesiAktif').textContent =
            (sesi.task_title || 'Tugas') + ' (' + sesi.method + ')';
        document.getElementById('barSesiAktif').classList.add('show');
        if (sesi.task_id) {
            muatSisaMenitTugas(sesi.task_id);
        }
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
                        <div class="schedule-time">
                            Metode ${amanHtml(sesi.method)} &middot; ${sesi.duration_minutes || 0} menit
                        </div>
                    </div>
                    <div class="filter-actions" style="align-items: center;">
                        <span class="badge ${badge}">${amanHtml(sesi.session_status)}</span>
                        <button type="button" class="btn btn-danger btn-sm" onclick="hapusRiwayatSesi(${sesi.id})">Hapus</button>
                    </div>
                </div>
            `;
        }).join('');
    }

    // ==================== HELPER ====================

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

    // Inisialisasi saat halaman dibuka
    document.addEventListener('DOMContentLoaded', function () {
        pulihkanTimerDariPenyimpanan();
        muatJadwal();
        muatRiwayatSesi();
    });
</script>
@endpush
