(function () {
    const page = document.body;
    const isKasPage = page.classList.contains('bendahara-page');
    const isKategoriPage = page.classList.contains('kategori-page');
    const isLaporanPage = Boolean(document.querySelector('.staf-money-grid'));

    if (!isKasPage && !isKategoriPage && !isLaporanPage) return;

    const rupiah = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID');
    const escapeHtml = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;',
    }[c]));

    const formatTanggal = (iso) => {
        if (!iso) return '-';
        const d = new Date(String(iso).slice(0, 10) + 'T00:00:00');
        return Number.isNaN(d.getTime())
            ? String(iso).slice(0, 10)
            : d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
    };

    const api = (url, options = {}) => window.WebBempAuth.apiRequest(url, options);

    // 1. KELOLA CATATAN KAS (/dashboard/bendahara)
    if (isKasPage) {
        let filterAktif = 'Semua';
        let daftarTransaksi = [];
        let daftarKategori = [];

        const renderTransaksi = () => {
            const tbody = document.getElementById('transactionBody');
            const keyword = (document.getElementById('searchTransaction')?.value || '').toLowerCase();
            if (!tbody) return;

            const filtered = daftarTransaksi.filter((item) => {
                const jenisLabel = item.jenis === 'MASUK' ? 'Pemasukan' : 'Pengeluaran';
                const cocokJenis = filterAktif === 'Semua' || jenisLabel === filterAktif;
                const teks = `${formatTanggal(item.tanggal)} ${item.kategori?.nama_kategori || ''} ${item.keterangan || ''} ${jenisLabel}`.toLowerCase();
                return cocokJenis && teks.includes(keyword);
            });

            if (filtered.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;">Belum ada transaksi kas.</td></tr>';
                return;
            }

            tbody.innerHTML = filtered.map((item) => {
                const jenisLabel = item.jenis === 'MASUK' ? 'Pemasukan' : 'Pengeluaran';
                const namaKat = escapeHtml(item.kategori?.nama_kategori || '-');
                const ket = escapeHtml(item.keterangan || '');
                return `
                    <tr data-id="${item.id_kas}" data-type="${jenisLabel}">
                        <td>${escapeHtml(formatTanggal(item.tanggal))}</td>
                        <td><strong>${namaKat}</strong>${ket ? `<br><small style="color:#666;">${ket}</small>` : ''}</td>
                        <td>${jenisLabel}</td>
                        <td>${rupiah(item.jumlah)}</td>
                        <td>
                            <button class="action-btn" onclick="editTransaksi(${item.id_kas})">Edit</button>
                            <button class="action-btn delete" onclick="hapusTransaksi(${item.id_kas})">Hapus</button>
                        </td>
                    </tr>
                `;
            }).join('');
        };

        const loadData = async () => {
            try {
                const [kasRes, katRes] = await Promise.all([
                    api('/api/kas'),
                    api('/api/kategori-kas'),
                ]);
                daftarTransaksi = kasRes.data?.transaksi || [];
                daftarKategori = katRes.data || [];
                renderTransaksi();
            } catch (err) {
                alert(err.message || 'Gagal memuat data kas.');
            }
        };

        const pilihKategoriPrompt = (defaultId = null) => {
            if (daftarKategori.length === 0) {
                alert('Belum ada kategori kas. Silakan tambahkan di menu Kelola Kategori Kas terlebih dahulu.');
                return null;
            }
            const listTeks = daftarKategori
                .map((k, idx) => `${idx + 1}. ${k.nama_kategori} (${k.jenis === 'MASUK' ? 'Pemasukan' : k.jenis === 'KELUAR' ? 'Pengeluaran' : 'Umum'})`)
                .join('\n');
            const defaultIdx = defaultId ? (daftarKategori.findIndex((k) => Number(k.id_kategori) === Number(defaultId)) + 1) : 1;
            const input = prompt(`Pilih nomor kategori:\n${listTeks}`, String(defaultIdx || 1));
            if (input === null) return null;
            const chosen = daftarKategori[Number(input.trim()) - 1];
            if (!chosen) {
                alert('Nomor kategori tidak valid.');
                return null;
            }
            return chosen;
        };

        window.filterTransaksi = (jenis, tombol) => {
            filterAktif = jenis;
            document.querySelectorAll('.filter-btn').forEach((btn) => btn.classList.remove('active'));
            if (tombol) tombol.classList.add('active');
            renderTransaksi();
        };

        window.cariTransaksi = () => renderTransaksi();

        window.tambahTransaksi = async () => {
            const today = new Date().toISOString().slice(0, 10);
            const tanggal = prompt('Masukkan tanggal transaksi (YYYY-MM-DD):', today);
            if (!tanggal) return;

            const kat = pilihKategoriPrompt();
            if (!kat) return;

            const defaultJenis = kat.jenis === 'KELUAR' ? 'Pengeluaran' : 'Pemasukan';
            const jenisInput = prompt('Jenis transaksi (Pemasukan/Pengeluaran):', defaultJenis);
            if (!jenisInput) return;
            const jenisClean = jenisInput.trim().toLowerCase();
            if (!['pemasukan', 'pengeluaran'].includes(jenisClean)) {
                alert('Jenis transaksi harus Pemasukan atau Pengeluaran.');
                return;
            }

            const keterangan = prompt('Masukkan keterangan transaksi:');
            if (!keterangan || !keterangan.trim()) return;

            const nominal = prompt('Masukkan nominal angka (tanpa titik/Rp):');
            if (!nominal || Number.isNaN(Number(nominal)) || Number(nominal) <= 0) {
                alert('Nominal tidak valid.');
                return;
            }

            try {
                await api('/api/kas', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        tanggal: tanggal.trim(),
                        id_kategori: kat.id_kategori,
                        jenis: jenisClean === 'pemasukan' ? 'MASUK' : 'KELUAR',
                        keterangan: keterangan.trim(),
                        jumlah: Math.round(Number(nominal)),
                    }),
                });
                await loadData();
                alert('Transaksi kas berhasil ditambahkan!');
            } catch (err) {
                alert(err.message || 'Gagal menambah transaksi kas.');
            }
        };

        window.editTransaksi = async (id) => {
            const item = daftarTransaksi.find((t) => Number(t.id_kas) === Number(id));
            if (!item) return;

            const tanggal = prompt('Edit tanggal (YYYY-MM-DD):', String(item.tanggal).slice(0, 10));
            if (tanggal === null) return;

            const kat = pilihKategoriPrompt(item.id_kategori);
            if (!kat) return;

            const jenisLama = item.jenis === 'MASUK' ? 'Pemasukan' : 'Pengeluaran';
            const jenisInput = prompt('Edit jenis (Pemasukan/Pengeluaran):', jenisLama);
            if (jenisInput === null) return;
            const jenisClean = jenisInput.trim().toLowerCase();
            if (!['pemasukan', 'pengeluaran'].includes(jenisClean)) {
                alert('Jenis tidak valid.');
                return;
            }

            const keterangan = prompt('Edit keterangan:', item.keterangan || '');
            if (keterangan === null || !keterangan.trim()) return;

            const nominal = prompt('Edit nominal angka:', String(Math.round(Number(item.jumlah))));
            if (nominal === null || Number.isNaN(Number(nominal)) || Number(nominal) <= 0) {
                alert('Nominal tidak valid.');
                return;
            }

            try {
                await api(`/api/kas/${id}`, {
                    method: 'PATCH',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        tanggal: tanggal.trim(),
                        id_kategori: kat.id_kategori,
                        jenis: jenisClean === 'pemasukan' ? 'MASUK' : 'KELUAR',
                        keterangan: keterangan.trim(),
                        jumlah: Math.round(Number(nominal)),
                    }),
                });
                await loadData();
                alert('Transaksi kas berhasil diperbarui!');
            } catch (err) {
                alert(err.message || 'Gagal memperbarui transaksi kas.');
            }
        };

        window.hapusTransaksi = async (id) => {
            if (!confirm('Yakin ingin menghapus transaksi ini?')) return;
            try {
                await api(`/api/kas/${id}`, { method: 'DELETE' });
                await loadData();
                alert('Transaksi kas berhasil dihapus!');
            } catch (err) {
                alert(err.message || 'Gagal menghapus transaksi kas.');
            }
        };

        document.addEventListener('DOMContentLoaded', loadData);
    }

    // 2. KELOLA KATEGORI KAS (/dashboard/bendahara/kategori-kas)
    if (isKategoriPage) {
        let daftarKategori = [];

        const renderKategori = () => {
            const tbody = document.getElementById('kategoriTable');
            if (!tbody) return;

            if (daftarKategori.length === 0) {
                tbody.innerHTML = '<tr><td colspan="3" style="text-align:center;">Belum ada kategori kas.</td></tr>';
                return;
            }

            tbody.innerHTML = daftarKategori.map((kat) => {
                const isKeluar = kat.jenis === 'KELUAR';
                const label = kat.jenis === 'MASUK' ? 'Pemasukan' : (kat.jenis === 'KELUAR' ? 'Pengeluaran' : 'Umum');
                const kelas = isKeluar ? 'pengeluaran' : 'pemasukan';
                return `
                    <tr>
                        <td>${escapeHtml(kat.nama_kategori)}</td>
                        <td><span class="jenis-badge ${kelas}">${label}</span></td>
                        <td>
                            <button class="kategori-edit-btn" onclick="editKategori(${kat.id_kategori})">Edit</button>
                            <button class="kategori-delete-btn" onclick="hapusKategori(${kat.id_kategori})">Hapus</button>
                        </td>
                    </tr>
                `;
            }).join('');
        };

        const loadKategori = async () => {
            try {
                const res = await api('/api/kategori-kas');
                daftarKategori = res.data || [];
                renderKategori();
            } catch (err) {
                alert(err.message || 'Gagal memuat kategori kas.');
            }
        };

        window.tambahKategori = async () => {
            const nama = prompt('Masukkan nama kategori:');
            if (!nama || !nama.trim()) return;

            const jenis = prompt('Pilih jenis kategori:\n1. Pemasukan\n2. Pengeluaran');
            if (jenis === null) return;
            if (!['1', '2'].includes(jenis.trim())) {
                alert('Pilihan jenis tidak valid!');
                return;
            }

            try {
                await api('/api/kategori-kas', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        nama_kategori: nama.trim(),
                        jenis: jenis.trim() === '1' ? 'MASUK' : 'KELUAR',
                    }),
                });
                await loadKategori();
                alert('Kategori berhasil ditambahkan!');
            } catch (err) {
                alert(err.message || 'Gagal menambah kategori.');
            }
        };

        window.editKategori = async (id) => {
            const kat = daftarKategori.find((k) => Number(k.id_kategori) === Number(id));
            if (!kat) return;

            const namaBaru = prompt('Ubah nama kategori:', kat.nama_kategori);
            if (!namaBaru || !namaBaru.trim()) return;

            const pilihan = prompt('Pilih jenis:\n1. Pemasukan\n2. Pengeluaran', kat.jenis === 'KELUAR' ? '2' : '1');
            if (pilihan === null) return;
            if (!['1', '2'].includes(pilihan.trim())) {
                alert('Pilihan jenis tidak valid!');
                return;
            }

            try {
                await api(`/api/kategori-kas/${id}`, {
                    method: 'PATCH',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        nama_kategori: namaBaru.trim(),
                        jenis: pilihan.trim() === '1' ? 'MASUK' : 'KELUAR',
                    }),
                });
                await loadKategori();
                alert('Kategori berhasil diperbarui!');
            } catch (err) {
                alert(err.message || 'Gagal memperbarui kategori.');
            }
        };

        window.hapusKategori = async (id) => {
            if (!confirm('Apakah kamu yakin ingin menghapus kategori ini?')) return;
            try {
                await api(`/api/kategori-kas/${id}`, { method: 'DELETE' });
                await loadKategori();
                alert('Kategori berhasil dihapus!');
            } catch (err) {
                alert(err.message || 'Gagal menghapus kategori.');
            }
        };

        document.addEventListener('DOMContentLoaded', loadKategori);
    }

    // 3. LAPORAN KEUANGAN STAF (/dashboard/staf/laporan-keuangan)
    if (isLaporanPage) {
        document.addEventListener('DOMContentLoaded', async () => {
            try {
                const res = await api('/api/kas');
                const ringkasan = res.data?.ringkasan || {};
                const transaksi = res.data?.transaksi || [];

                const cards = document.querySelectorAll('.staf-money-card h3');
                if (cards[0]) cards[0].textContent = rupiah(ringkasan.total_masuk);
                if (cards[1]) cards[1].textContent = rupiah(ringkasan.total_keluar);
                if (cards[2]) cards[2].textContent = rupiah(ringkasan.saldo);

                const tbody = document.querySelector('.staf-table tbody');
                if (tbody) {
                    tbody.innerHTML = transaksi.length === 0
                        ? '<tr><td colspan="4" style="text-align:center;">Belum ada riwayat kas.</td></tr>'
                        : transaksi.map((t) => `
                            <tr>
                                <td>${escapeHtml(formatTanggal(t.tanggal))}</td>
                                <td>${escapeHtml(t.kategori?.nama_kategori || '-')}</td>
                                <td>${escapeHtml(t.keterangan || '-')}</td>
                                <td>${t.jenis === 'KELUAR' ? '- ' : '+ '}${rupiah(t.jumlah)}</td>
                            </tr>
                        `).join('');
                }
            } catch (err) {
                if (window.WebBempAuth?.showPageError) {
                    window.WebBempAuth.showPageError(err.message || 'Gagal memuat laporan keuangan.');
                }
            }
        });
    }
})();
