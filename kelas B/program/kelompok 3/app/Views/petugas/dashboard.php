<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<h2>Dashboard Petugas Perpustakaan</h2>
<p class="subtitle">Kelola konfirmasi pengembalian buku mahasiswa dan penambahan stok koleksi buku.</p>

<div class="section-box">
    <h3>1. Daftar Peminjaman Berlangsung & Terlambat</h3>
    <table class="data-table">
        <thead>
            <tr>
                <th>Mahasiswa</th>
                <th>Judul Buku</th>
                <th>Tgl Pinjam</th>
                <th>Jatuh Tempo</th>
                <th>Status</th>
                <th>Aksi Petugas</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($activeLoans)): ?>
                <tr><td colspan="6" style="text-align:center;">Tidak ada buku yang sedang dipinjam saat ini.</td></tr>
            <?php else: ?>
                <?php foreach ($activeLoans as $loan): ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($loan['nama_mahasiswa']) ?></strong><br>
                            <small>NIM: <?= htmlspecialchars($loan['nim_username']) ?></small>
                        </td>
                        <td><?= htmlspecialchars($loan['judul']) ?> (<?= htmlspecialchars($loan['kode_rak']) ?>)</td>
                        <td><?= htmlspecialchars($loan['tanggal_pinjam']) ?></td>
                        <td><?= htmlspecialchars($loan['jatuh_tempo']) ?></td>
                        <td>
                            <?php if ($loan['is_terlambat']): ?>
                                <span class="status-badge status-late">TERLAMBAT (SUSPEND)</span>
                            <?php else: ?>
                                <span class="status-badge status-active">DIPINJAM</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form action="/shelfthree/public/petugas/return" method="POST" onsubmit="return confirmReturn('<?= htmlspecialchars($loan['nama_mahasiswa']) ?>', '<?= htmlspecialchars($loan['judul']) ?>')">
                                <input type="hidden" name="loan_id" value="<?= $loan['id'] ?>">
                                <button type="submit" class="btn btn-success">Konfirmasi Pengembalian</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="section-box" style="margin-top: 35px;">
    <h3>2. Tambah Koleksi Buku Baru & Kelola Stok</h3>
    <form action="/shelfthree/public/petugas/books/store" method="POST" class="add-book-form">
        <input type="text" name="judul" placeholder="Judul Buku" required>
        <input type="text" name="penulis" placeholder="Penulis" required>
        <input type="text" name="kategori" placeholder="Kategori (mis. Basis Data)" required>
        <input type="text" name="kode_rak" placeholder="Kode Rak (mis. Rak A-1)" required>
        <input type="number" name="stok" placeholder="Stok" min="1" required style="width: 90px;">
        <button type="submit" class="btn btn-primary">+ Simpan Buku</button>
    </form>

    <table class="data-table">
        <thead>
            <tr>
                <th>Judul Buku</th>
                <th>Penulis</th>
                <th>Kategori</th>
                <th>Lokasi Rak</th>
                <th>Stok Tersedia</th>
                <th>Tambah Stok</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($books as $book): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($book['judul']) ?></strong></td>
                    <td><?= htmlspecialchars($book['penulis']) ?></td>
                    <td><?= htmlspecialchars($book['kategori']) ?></td>
                    <td><?= htmlspecialchars($book['kode_rak']) ?></td>
                    <td><strong><?= (int)$book['stok'] ?></strong></td>
                    <td>
                        <form action="/shelfthree/public/petugas/books/add-stock" method="POST">
                            <input type="hidden" name="book_id" value="<?= $book['book_id'] ?>">
                            <button type="submit" class="btn btn-primary btn-sm">+1 Stok</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
