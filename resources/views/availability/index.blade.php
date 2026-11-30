@extends('layouts.app')

@section('title', 'Waktu Luang - KuyFokus')
@section('page-title', 'Waktu Luang')

@section('content')
    <!-- ==================== HEADER HALAMAN ==================== -->
    <div class="page-header-row anim-masuk delay-1">
        <div>
            <p>Atur jadwal waktu luang mingguan dan pengecualian tanggal tertentu. Setiap perubahan otomatis menyusun ulang jadwal belajarmu.</p>
        </div>
    </div>

    <!-- ==================== 2 KOLOM: MINGGUAN & PENGECUALIAN ==================== -->
    <div class="dash-grid">

        <!-- ==================== PANEL KIRI: JADWAL LUANG MINGGUAN ==================== -->
        <div class="card anim-masuk delay-2">
            <div class="section-header">
                <h3 class="section-title" id="judulFormMingguan">Jadwal Luang Mingguan</h3>
                <span class="badge badge-indigo" id="jumlahMingguan">0 Slot</span>
            </div>

            <!-- Form Input / Edit Jadwal Mingguan -->
            <form id="formMingguan" onsubmit="simpanMingguan(event)" style="margin-bottom: 22px;">
                <input type="hidden" id="weekly_id">

                <div class="form-group">
                    <label for="day_of_week" class="form-label">Hari</label>
                    <select id="day_of_week" class="form-input" required>
                        <option value="Senin">Senin</option>
                        <option value="Selasa">Selasa</option>
                        <option value="Rabu">Rabu</option>
                        <option value="Kamis">Kamis</option>
                        <option value="Jumat">Jumat</option>
                        <option value="Sabtu">Sabtu</option>
                        <option value="Minggu">Minggu</option>
                    </select>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="weekly_start" class="form-label">Jam Mulai</label>
                        <input type="time" id="weekly_start" class="form-input" required>
                    </div>

                    <div class="form-group">
                        <label for="weekly_end" class="form-label">Jam Selesai</label>
                        <input type="time" id="weekly_end" class="form-input" required>
                    </div>
                </div>

                <div class="form-footer">
                    <button type="button" class="btn btn-secondary btn-sm" id="batalEditMingguan" onclick="resetFormMingguan()" style="display: none;">
                        Batal Edit
                    </button>
                    <button type="submit" class="btn btn-primary btn-sm" id="tombolSimpanMingguan">
                        + Tambah Slot Mingguan
                    </button>
                </div>
            </form>

            <!-- Daftar Slot Mingguan -->
            <div class="item-list" id="daftarMingguan">
                <div class="empty-state">Memuat jadwal mingguan...</div>
            </div>
        </div>

        <!-- ==================== PANEL KANAN: PENGECUALIAN TANGGAL ==================== -->
        <div class="card anim-masuk delay-3">
            <div class="section-header">
                <h3 class="section-title" id="judulFormPengecualian">Pengecualian Tanggal</h3>
                <span class="badge badge-amber" id="jumlahPengecualian">0 Pengecualian</span>
            </div>

            <!-- Form Input / Edit Pengecualian Tanggal -->
            <form id="formPengecualian" onsubmit="simpanPengecualian(event)" style="margin-bottom: 22px;">
                <input type="hidden" id="exception_id">

                <div class="form-grid">
                    <div class="form-group">
                        <label for="exception_date" class="form-label">Tanggal</label>
                        <input type="date" id="exception_date" class="form-input" required>
                    </div>

                    <div class="form-group">
                        <label for="is_available" class="form-label">Status Tanggal Ini</label>
                        <select id="is_available" class="form-input" onchange="aturTampilanJamPengecualian()">
                            <option value="0">Tidak Tersedia (Sibuk / Libur)</option>
                            <option value="1">Tersedia dengan Jam Khusus</option>
                        </select>
                    </div>
                </div>

                <!-- Jam khusus hanya tampil jika status = Tersedia (1) -->
                <div class="form-grid" id="grupJamPengecualian" style="display: none;">
                    <div class="form-group">
                        <label for="exception_start" class="form-label">Jam Mulai Khusus</label>
                        <input type="time" id="exception_start" class="form-input">
                    </div>

                    <div class="form-group">
                        <label for="exception_end" class="form-label">Jam Selesai Khusus</label>
                        <input type="time" id="exception_end" class="form-input">
                    </div>
                </div>

                <div class="form-group">
                    <label for="reason" class="form-label">Alasan (Opsional)</label>
                    <input type="text" id="reason" class="form-input" placeholder="Contoh: Ujian Tengah Semester atau Acara Keluarga">
                </div>

                <div class="form-footer">
                    <button type="button" class="btn btn-secondary btn-sm" id="batalEditPengecualian" onclick="resetFormPengecualian()" style="display: none;">
                        Batal Edit
                    </button>
                    <button type="submit" class="btn btn-primary btn-sm" id="tombolSimpanPengecualian">
                        + Simpan Pengecualian
                    </button>
                </div>
            </form>

            <!-- Daftar Pengecualian Tanggal -->
            <div class="item-list" id="daftarPengecualian">
                <div class="empty-state">Memuat data pengecualian...</div>
            </div>
        </div>

    </div>
@endsection

@push('scripts')
<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    let dataMingguan = [];
    let dataPengecualian = [];

    // 1. Ambil seluruh data ketersediaan (mingguan + pengecualian)
    async function muatKetersediaan() {
        try {
            const res = await fetch('{{ route("availability.index") }}', {
                headers: { 'Accept': 'application/json' }
            });
            const hasil = await res.json();

            dataMingguan = hasil.data?.weekly || [];
            dataPengecualian = hasil.data?.exceptions || [];

            tampilkanMingguan();
            tampilkanPengecualian();
        } catch (err) {
            tampilkanNotifikasi('Gagal memuat data waktu luang.', 'error');
        }
    }

    // 2. Render daftar jadwal mingguan
    function tampilkanMingguan() {
        const wadah = document.getElementById('daftarMingguan');
        document.getElementById('jumlahMingguan').textContent = dataMingguan.length + ' Slot';

        if (dataMingguan.length === 0) {
            wadah.innerHTML = '<div class="empty-state">Belum ada slot waktu luang mingguan.</div>';
            return;
        }

        wadah.innerHTML = dataMingguan.map(function (slot) {
            const mulai = potongJam(slot.start_time);
            const selesai = potongJam(slot.end_time);

            return `
                <div class="schedule-item">
                    <div>
                        <div class="schedule-title">${amanHtml(slot.day_of_week)}</div>
                        <div class="schedule-time">${mulai} – ${selesai}</div>
                    </div>
                    <div class="filter-actions">
                        <button type="button" class="btn btn-secondary btn-sm" onclick="editMingguan(${slot.id})">Edit</button>
                        <button type="button" class="btn btn-danger btn-sm" onclick="hapusMingguan(${slot.id})">Hapus</button>
                    </div>
                </div>
            `;
        }).join('');
    }

    // 3. Render daftar pengecualian tanggal
    function tampilkanPengecualian() {
        const wadah = document.getElementById('daftarPengecualian');
        document.getElementById('jumlahPengecualian').textContent = dataPengecualian.length + ' Pengecualian';

        if (dataPengecualian.length === 0) {
            wadah.innerHTML = '<div class="empty-state">Belum ada pengecualian tanggal khusus.</div>';
            return;
        }

        wadah.innerHTML = dataPengecualian.map(function (item) {
            const tersedia = Boolean(item.is_available);
            const badge = tersedia
                ? '<span class="badge badge-green">Jam Khusus</span>'
                : '<span class="badge badge-red">Tidak Tersedia</span>';

            const infoJam = tersedia && item.start_time && item.end_time
                ? `${potongJam(item.start_time)} – ${potongJam(item.end_time)}`
                : 'Seharian tidak tersedia';

            return `
                <div class="schedule-item">
                    <div>
                        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 4px;">
                            <span class="schedule-title" style="margin-bottom: 0;">${formatTanggal(item.exception_date)}</span>
                            ${badge}
                        </div>
                        <div class="schedule-time">
                            ${infoJam}${item.reason ? ' &middot; ' + amanHtml(item.reason) : ''}
                        </div>
                    </div>
                    <div class="filter-actions">
                        <button type="button" class="btn btn-secondary btn-sm" onclick="editPengecualian(${item.id})">Edit</button>
                        <button type="button" class="btn btn-danger btn-sm" onclick="hapusPengecualian(${item.id})">Hapus</button>
                    </div>
                </div>
            `;
        }).join('');
    }

    // 4. Simpan (tambah / update) slot mingguan
    async function simpanMingguan(event) {
        event.preventDefault();

        const id = document.getElementById('weekly_id').value;
        const payload = {
            day_of_week: document.getElementById('day_of_week').value,
            start_time: document.getElementById('weekly_start').value,
            end_time: document.getElementById('weekly_end').value,
        };

        const url = id ? `/availability/weekly/${id}` : '{{ route("availability.weekly.store") }}';
        const method = id ? 'PATCH' : 'POST';

        await kirimRequest(url, method, payload, function () {
            resetFormMingguan();
            muatKetersediaan();
        });
    }

    function editMingguan(id) {
        const slot = dataMingguan.find(item => item.id === id);
        if (!slot) return;

        document.getElementById('weekly_id').value = slot.id;
        document.getElementById('day_of_week').value = slot.day_of_week;
        document.getElementById('weekly_start').value = potongJam(slot.start_time);
        document.getElementById('weekly_end').value = potongJam(slot.end_time);

        document.getElementById('tombolSimpanMingguan').textContent = 'Simpan Perubahan';
        document.getElementById('batalEditMingguan').style.display = 'inline-flex';
    }

    function resetFormMingguan() {
        document.getElementById('formMingguan').reset();
        document.getElementById('weekly_id').value = '';
        document.getElementById('tombolSimpanMingguan').textContent = '+ Tambah Slot Mingguan';
        document.getElementById('batalEditMingguan').style.display = 'none';
    }

    async function hapusMingguan(id) {
        if (!confirm('Hapus slot waktu luang ini?')) return;
        await kirimRequest(`/availability/weekly/${id}`, 'DELETE', null, muatKetersediaan);
    }

    // 5. Simpan (tambah / update) pengecualian tanggal
    function aturTampilanJamPengecualian() {
        const tersedia = document.getElementById('is_available').value === '1';
        const grupJam = document.getElementById('grupJamPengecualian');
        const inputMulai = document.getElementById('exception_start');
        const inputSelesai = document.getElementById('exception_end');

        grupJam.style.display = tersedia ? 'grid' : 'none';
        inputMulai.required = tersedia;
        inputSelesai.required = tersedia;

        if (!tersedia) {
            inputMulai.value = '';
            inputSelesai.value = '';
        }
    }

    async function simpanPengecualian(event) {
        event.preventDefault();

        const id = document.getElementById('exception_id').value;
        const tersedia = document.getElementById('is_available').value === '1';

        const payload = {
            exception_date: document.getElementById('exception_date').value,
            is_available: tersedia ? 1 : 0,
            start_time: tersedia ? document.getElementById('exception_start').value : null,
            end_time: tersedia ? document.getElementById('exception_end').value : null,
            reason: document.getElementById('reason').value.trim() || null,
        };

        const url = id ? `/availability/exceptions/${id}` : '{{ route("availability.exceptions.store") }}';
        const method = id ? 'PATCH' : 'POST';

        await kirimRequest(url, method, payload, function () {
            resetFormPengecualian();
            muatKetersediaan();
        });
    }

    function editPengecualian(id) {
        const item = dataPengecualian.find(p => p.id === id);
        if (!item) return;

        document.getElementById('exception_id').value = item.id;
        document.getElementById('exception_date').value = String(item.exception_date).slice(0, 10);
        document.getElementById('is_available').value = item.is_available ? '1' : '0';
        aturTampilanJamPengecualian();

        if (item.is_available) {
            document.getElementById('exception_start').value = potongJam(item.start_time);
            document.getElementById('exception_end').value = potongJam(item.end_time);
        }

        document.getElementById('reason').value = item.reason || '';
        document.getElementById('tombolSimpanPengecualian').textContent = 'Simpan Perubahan';
        document.getElementById('batalEditPengecualian').style.display = 'inline-flex';
    }

    function resetFormPengecualian() {
        document.getElementById('formPengecualian').reset();
        document.getElementById('exception_id').value = '';
        aturTampilanJamPengecualian();
        document.getElementById('tombolSimpanPengecualian').textContent = '+ Simpan Pengecualian';
        document.getElementById('batalEditPengecualian').style.display = 'none';
    }

    async function hapusPengecualian(id) {
        if (!confirm('Hapus pengecualian tanggal ini?')) return;
        await kirimRequest(`/availability/exceptions/${id}`, 'DELETE', null, muatKetersediaan);
    }

    // Helper kirim request fetch ke backend
    async function kirimRequest(url, method, payload, onSukses) {
        try {
            const opsi = {
                method: method,
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
            };

            if (payload !== null) {
                opsi.headers['Content-Type'] = 'application/json';
                opsi.body = JSON.stringify(payload);
            }

            const res = await fetch(url, opsi);
            const hasil = await res.json();

            if (!res.ok) {
                tampilkanNotifikasi(hasil.message || 'Periksa kembali data yang dimasukkan.', 'error');
                return;
            }

            tampilkanNotifikasi(hasil.message || 'Berhasil disimpan.', 'success');
            if (onSukses) onSukses();
        } catch (err) {
            tampilkanNotifikasi('Terjadi kesalahan koneksi ke server.', 'error');
        }
    }

    // Helper format jam & tanggal
    function potongJam(waktu) {
        return waktu ? String(waktu).slice(0, 5) : '';
    }

    function formatTanggal(teks) {
        if (!teks) return '-';
        const tgl = new Date(String(teks).slice(0, 10) + 'T00:00:00');
        return tgl.toLocaleDateString('id-ID', {
            weekday: 'short', day: '2-digit', month: 'short', year: 'numeric'
        });
    }

    function amanHtml(teks) {
        const div = document.createElement('div');
        div.textContent = teks ?? '';
        return div.innerHTML;
    }

    // Muat data otomatis saat halaman dibuka
    document.addEventListener('DOMContentLoaded', muatKetersediaan);
</script>
@endpush
