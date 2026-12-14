@extends('layouts.app')

@section('title', 'Daftar Tugas - KuyFokus')
@section('page-title', 'Daftar Tugas')

@section('content')
    <!-- ==================== HEADER HALAMAN ==================== -->
    <div class="page-header-row anim-masuk delay-1">
        <div>
            <p>Kelola tugas kuliah, filter berdasarkan status atau jenis pekerjaan, dan pantau prioritas otomatis.</p>
        </div>
        <button type="button" class="btn btn-primary" onclick="bukaFormTambah()">
            + Tambah Tugas
        </button>
    </div>

    <!-- ==================== FORM TAMBAH / EDIT TUGAS ==================== -->
    <div class="card form-panel hidden anim-masuk" id="panelFormTugas">
        <div class="section-header">
            <h3 class="section-title" id="judulFormTugas">Tambah Tugas Baru</h3>
            <button type="button" class="btn btn-secondary btn-sm" onclick="tutupForm()">Tutup</button>
        </div>

        <form id="formTugas" onsubmit="simpanTugas(event)">
            <!-- ID tugas disimpan di sini saat mode Edit -->
            <input type="hidden" id="task_id">

            <div class="form-grid">
                <div class="form-group">
                    <label for="title" class="form-label">Judul Tugas</label>
                    <input type="text" id="title" class="form-input" placeholder="Contoh: Laporan Basis Data" required>
                </div>

                <div class="form-group">
                    <label for="course_name" class="form-label">Mata Kuliah</label>
                    <input type="text" id="course_name" class="form-input" placeholder="Contoh: Basis Data" required>
                </div>

                <div class="form-group">
                    <label for="deadline" class="form-label">Deadline</label>
                    <input type="datetime-local" id="deadline" class="form-input" required>
                </div>

                <div class="form-group">
                    <label for="estimated_minutes" class="form-label">Estimasi Waktu (Menit)</label>
                    <input type="number" id="estimated_minutes" class="form-input" min="1" placeholder="Contoh: 120" required>
                </div>

                <div class="form-group">
                    <label for="work_type" class="form-label">Jenis Pekerjaan</label>
                    <select id="work_type" class="form-input" required>
                        <option value="Flexible">Flexible (Bisa dicicil beberapa sesi)</option>
                        <option value="Sprint">Sprint (Dikerjakan dalam 1 blok utuh)</option>
                    </select>
                </div>

                <div class="form-group form-grid-full">
                    <label for="notes" class="form-label">Catatan (Opsional)</label>
                    <textarea id="notes" rows="2" class="form-input" placeholder="Catatan tambahan tentang tugas..."></textarea>
                </div>
            </div>

            <div class="form-footer">
                <button type="button" class="btn btn-secondary" onclick="tutupForm()">Batal</button>
                <button type="submit" class="btn btn-primary" id="tombolSimpan">Simpan Tugas</button>
            </div>
        </form>
    </div>

    <!-- ==================== BAR FILTER TUGAS ==================== -->
    <div class="card anim-masuk delay-2" style="margin-bottom: 20px;">
        <div class="filter-bar" style="margin-bottom: 0;">
            <div>
                <label for="filterSearch" class="form-label">Cari Tugas</label>
                <input type="text" id="filterSearch" class="form-input" placeholder="Cari judul atau catatan...">
            </div>

            <div>
                <label for="filterStatus" class="form-label">Status</label>
                <select id="filterStatus" class="form-input">
                    <option value="">Semua Status</option>
                    <option value="Belum Terjadwal">Belum Terjadwal</option>
                    <option value="Terjadwal">Terjadwal</option>
                    <option value="Berisiko">Berisiko</option>
                    <option value="Terlewat">Terlewat</option>
                    <option value="Selesai">Selesai</option>
                </select>
            </div>

            <div>
                <label for="filterMatkul" class="form-label">Mata Kuliah</label>
                <input type="text" id="filterMatkul" class="form-input" placeholder="Contoh: Basis Data">
            </div>

            <div>
                <label for="filterWorkType" class="form-label">Jenis Pekerjaan</label>
                <select id="filterWorkType" class="form-input">
                    <option value="">Semua Jenis</option>
                    <option value="Sprint">Sprint</option>
                    <option value="Flexible">Flexible</option>
                </select>
            </div>

            <div class="filter-actions">
                <button type="button" class="btn btn-primary" onclick="muatTugas()">Filter</button>
                <button type="button" class="btn btn-secondary" onclick="resetFilter()">Reset</button>
            </div>
        </div>
    </div>

    <!-- ==================== DAFTAR KARTU TUGAS ==================== -->
    <div class="anim-masuk delay-3">
        <div class="section-header" style="border-bottom: none; padding-bottom: 0;">
            <h3 class="section-title">Semua Tugas</h3>
            <span class="badge badge-indigo" id="jumlahTugas">0 Tugas</span>
        </div>

        <div class="task-grid" id="daftarTugas">
            <div class="empty-state" style="grid-column: 1 / -1;">
                Memuat daftar tugas...
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    let semuaDataTugas = [];

    // 1. Ambil daftar tugas dari backend (menggunakan endpoint /tasks/filter)
    async function muatTugas() {
        const params = new URLSearchParams();

        const search = document.getElementById('filterSearch').value.trim();
        const status = document.getElementById('filterStatus').value;
        const matkul = document.getElementById('filterMatkul').value.trim();
        const workType = document.getElementById('filterWorkType').value;

        if (search) params.append('search', search);
        if (status) params.append('status', status);
        if (matkul) params.append('course_name', matkul);
        if (workType) params.append('work_type', workType);

        try {
            const url = '{{ route("tasks.filter") }}' + (params.toString() ? '?' + params.toString() : '');
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const hasil = await res.json();

            semuaDataTugas = hasil.data || [];
            tampilkanDaftarTugas(semuaDataTugas);
        } catch (err) {
            tampilkanNotifikasi('Gagal memuat daftar tugas.', 'error');
        }
    }

    // 2. Tampilkan daftar tugas ke dalam kartu HTML
    function tampilkanDaftarTugas(daftar) {
        const wadah = document.getElementById('daftarTugas');
        document.getElementById('jumlahTugas').textContent = daftar.length + ' Tugas';

        if (daftar.length === 0) {
            wadah.innerHTML = `
                <div class="empty-state" style="grid-column: 1 / -1;">
                    Belum ada tugas yang sesuai. Klik <strong>+ Tambah Tugas</strong> untuk membuat tugas baru.
                </div>
            `;
            return;
        }

        wadah.innerHTML = daftar.map(function (tugas) {
            const badgeStatus = warnaStatus(tugas.status);
            const badgePrioritas = warnaPrioritas(tugas.priority);
            const kelasKartu = tugas.status === 'Selesai'
                ? 'is-done'
                : (tugas.status === 'Berisiko' || tugas.status === 'Terlewat' ? 'is-risk' : '');

            return `
                <div class="task-card ${kelasKartu}">
                    <div class="task-card-top">
                        <div>
                            <div class="task-title">${amanHtml(tugas.title)}</div>
                            <div class="task-course">${amanHtml(tugas.course_name)}</div>
                        </div>
                        <span class="badge ${badgeStatus}">${amanHtml(tugas.status)}</span>
                    </div>

                    <div class="task-badges">
                        <span class="badge ${badgePrioritas}">Prioritas ${amanHtml(tugas.priority)}</span>
                        <span class="badge badge-gray">${amanHtml(tugas.work_type)}</span>
                    </div>

                    <div class="task-info">
                        <span>Deadline: <strong>${formatTanggal(tugas.deadline)}</strong></span>
                        <span>Sisa: <strong>${tugas.remaining_minutes} / ${tugas.estimated_minutes} mnt</strong></span>
                    </div>

                    ${tugas.notes ? `<div class="task-notes">${amanHtml(tugas.notes)}</div>` : ''}

                    <div class="task-actions">
                        ${tugas.status !== 'Selesai'
                            ? `<button type="button" class="btn btn-success btn-sm" onclick="tandaiSelesai(${tugas.id})">Tandai Selesai</button>`
                            : ''}
                        <button type="button" class="btn btn-secondary btn-sm" onclick="bukaFormEdit(${tugas.id})">Edit</button>
                        <button type="button" class="btn btn-danger btn-sm" onclick="hapusTugas(${tugas.id})">Hapus</button>
                    </div>
                </div>
            `;
        }).join('');
    }

    // 3. Buka form mode Tambah
    function bukaFormTambah() {
        document.getElementById('formTugas').reset();
        document.getElementById('task_id').value = '';
        document.getElementById('judulFormTugas').textContent = 'Tambah Tugas Baru';
        document.getElementById('tombolSimpan').textContent = 'Simpan Tugas';
        document.getElementById('panelFormTugas').classList.remove('hidden');
        document.getElementById('title').focus();
    }

    // 4. Buka form mode Edit dan isi data tugas yang dipilih
    function bukaFormEdit(id) {
        const tugas = semuaDataTugas.find(item => item.id === id);
        if (!tugas) return;

        document.getElementById('task_id').value = tugas.id;
        document.getElementById('title').value = tugas.title || '';
        document.getElementById('course_name').value = tugas.course_name || '';
        document.getElementById('deadline').value = tugas.deadline ? tugas.deadline.replace(' ', 'T').slice(0, 16) : '';
        document.getElementById('estimated_minutes').value = tugas.estimated_minutes || 60;
        document.getElementById('work_type').value = tugas.work_type || 'Flexible';
        document.getElementById('notes').value = tugas.notes || '';

        document.getElementById('judulFormTugas').textContent = 'Edit Tugas';
        document.getElementById('tombolSimpan').textContent = 'Simpan Perubahan';
        document.getElementById('panelFormTugas').classList.remove('hidden');
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function tutupForm() {
        document.getElementById('panelFormTugas').classList.add('hidden');
    }

    // 5. Simpan tugas baru (POST) atau perubahan tugas (PATCH)
    async function simpanTugas(event) {
        event.preventDefault();

        const id = document.getElementById('task_id').value;
        const payload = {
            title: document.getElementById('title').value.trim(),
            course_name: document.getElementById('course_name').value.trim(),
            deadline: document.getElementById('deadline').value,
            estimated_minutes: parseInt(document.getElementById('estimated_minutes').value, 10),
            work_type: document.getElementById('work_type').value,
            notes: document.getElementById('notes').value.trim(),
        };

        const url = id ? `/tasks/${id}` : '{{ route("tasks.store") }}';
        const method = id ? 'PATCH' : 'POST';

        try {
            const res = await fetch(url, {
                method: method,
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(payload),
            });

            const hasil = await res.json();

            if (!res.ok) {
                tampilkanNotifikasi(hasil.message || 'Periksa kembali data tugas.', 'error');
                return;
            }

            tampilkanNotifikasi(hasil.message || 'Tugas berhasil disimpan.', 'success');
            tutupForm();
            muatTugas();
        } catch (err) {
            tampilkanNotifikasi('Terjadi kesalahan saat menyimpan tugas.', 'error');
        }
    }

    // 6. Tandai tugas selesai
    async function tandaiSelesai(id) {
        try {
            const res = await fetch(`/tasks/${id}/complete`, {
                method: 'PATCH',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
            });

            const hasil = await res.json();
            tampilkanNotifikasi(hasil.message || 'Tugas ditandai selesai.', res.ok ? 'success' : 'error');
            muatTugas();
        } catch (err) {
            tampilkanNotifikasi('Gagal menandai tugas selesai.', 'error');
        }
    }

    // 7. Hapus tugas
    async function hapusTugas(id) {
        if (!confirm('Yakin ingin menghapus tugas ini?')) return;

        try {
            const res = await fetch(`/tasks/${id}`, {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
            });

            const hasil = await res.json();
            tampilkanNotifikasi(hasil.message || 'Tugas berhasil dihapus.', res.ok ? 'success' : 'error');
            muatTugas();
        } catch (err) {
            tampilkanNotifikasi('Gagal menghapus tugas.', 'error');
        }
    }

    // 8. Reset filter
    function resetFilter() {
        document.getElementById('filterSearch').value = '';
        document.getElementById('filterStatus').value = '';
        document.getElementById('filterMatkul').value = '';
        document.getElementById('filterWorkType').value = '';
        muatTugas();
    }

    // Helper warna badge & format teks
    function warnaStatus(status) {
        if (status === 'Selesai') return 'badge-green';
        if (status === 'Berisiko' || status === 'Terlewat') return 'badge-red';
        if (status === 'Terjadwal') return 'badge-indigo';
        return 'badge-gray';
    }

    function warnaPrioritas(prioritas) {
        if (prioritas === 'Tinggi') return 'badge-red';
        if (prioritas === 'Sedang') return 'badge-amber';
        return 'badge-green';
    }

    function formatTanggal(teks) {
        if (!teks) return '-';
        const tgl = new Date(teks.replace(' ', 'T'));
        return tgl.toLocaleString('id-ID', {
            day: '2-digit', month: 'short', year: 'numeric',
            hour: '2-digit', minute: '2-digit'
        });
    }

    function amanHtml(teks) {
        const div = document.createElement('div');
        div.textContent = teks ?? '';
        return div.innerHTML;
    }

    // Muat data otomatis saat halaman dibuka
    document.addEventListener('DOMContentLoaded', muatTugas);
</script>
@endpush
