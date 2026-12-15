<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<?php if ($isSuspended): ?>
    <div class="alert alert-suspend">
        <strong>AKUN DISUSPEND SEMENTARA:</strong> Segera serahkan buku yang berstatus <strong>TERLAMBAT</strong> kepada petugas perpustakaan untuk mengaktifkan kembali hak pinjam Anda.
    </div>
<?php endif; ?>

<h2>Daftar Pinjaman & Riwayat Saya</h2>
<p class="subtitle">Untuk mengembalikan buku, silakan serahkan buku fisik kepada petugas perpustakaan agar dikonfirmasi melalui sistem.</p>

<table class="data-table">
    <thead>
        <tr>
            <th>Judul Buku</th>
            <th>Lokasi Rak</th>
            <th>Tgl Pinjam</th>
            <th>Jatuh Tempo</th>
            <th>Status</th>
            <th>Keterangan</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($loans)): ?>
            <tr><td colspan="6" style="text-align:center;">Belum ada riwayat peminjaman buku.</td></tr>
        <?php else: ?>
            <?php foreach ($loans as $loan): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($loan['judul']) ?></strong><br><small><?= htmlspecialchars($loan['penulis']) ?></small></td>
                    <td><?= htmlspecialchars($loan['kode_rak']) ?></td>
                    <td><?= htmlspecialchars($loan['tanggal_pinjam']) ?></td>
                    <td><?= htmlspecialchars($loan['jatuh_tempo']) ?></td>
                    <td>
                        <?php if ($loan['status'] === 'dikembalikan'): ?>
                            <span class="status-badge status-done">DIKEMBALIKAN</span>
                        <?php elseif ($loan['is_terlambat']): ?>
                            <span class="status-badge status-late">TERLAMBAT (SUSPEND)</span>
                        <?php else: ?>
                            <span class="status-badge status-active">DIPINJAM</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($loan['status'] === 'dikembalikan'): ?>
                            <small>Dikembalikan tgl <?= htmlspecialchars($loan['tanggal_kembali']) ?></small>
                        <?php else: ?>
                            <small>Serahkan ke petugas untuk pengembalian</small>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
