<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<?php if ($isSuspended): ?>
    <div class="alert alert-suspend">
        <strong>AKUN DISUSPEND SEMENTARA:</strong> Anda memiliki buku yang melewati tanggal jatuh tempo. 
        Silakan kembalikan buku fisik ke petugas perpustakaan agar akun Anda aktif kembali.
    </div>
<?php endif; ?>

<div class="page-header">
    <h2>Katalog Buku Perpustakaan</h2>
    <form action="/shelfthree/public/books" method="GET" class="search-form">
        <input type="text" name="search" placeholder="Cari judul, penulis, atau kategori..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
        <button type="submit" class="btn btn-primary">Cari</button>
    </form>
</div>

<div class="book-grid">
    <?php foreach ($books as $book): ?>
        <div class="book-card">
            <div>
                <span class="badge-category"><?= htmlspecialchars($book['kategori']) ?></span>
                <h3><?= htmlspecialchars($book['judul']) ?></h3>
                <p class="author">Penulis: <?= htmlspecialchars($book['penulis']) ?></p>
            </div>
            <div>
                <div class="book-meta">
                    <span>Lokasi: <strong><?= htmlspecialchars($book['kode_rak']) ?></strong></span>
                    <span>Stok: <strong><?= (int)$book['stok'] ?></strong></span>
                </div>

                <?php if ($isSuspended): ?>
                    <button class="btn btn-disabled btn-block" disabled>Akun Disuspend</button>
                <?php elseif ($book['stok'] > 0): ?>
                    <form action="/shelfthree/public/loans/borrow" method="POST" onsubmit="return confirmPinjam('<?= htmlspecialchars($book['judul']) ?>', '<?= htmlspecialchars($book['kode_rak']) ?>')">
                        <input type="hidden" name="book_id" value="<?= $book['book_id'] ?>">
                        <button type="submit" class="btn btn-primary btn-block">Pinjam Buku</button>
                    </form>
                <?php else: ?>
                    <button class="btn btn-disabled btn-block" disabled>Stok Habis</button>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
