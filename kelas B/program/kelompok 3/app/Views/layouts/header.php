<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ShelfThree - Sistem Peminjaman Buku Perpustakaan</title>
    <link rel="stylesheet" href="/shelfthree/public/css/style.css">
</head>
<body>
<nav class="navbar">
    <div class="container nav-flex">
        <a href="/shelfthree/public/login" class="brand">ShelfThree</a>
        <?php if (isset($_SESSION['user'])): ?>
            <div class="nav-links">
                <?php if ($_SESSION['user']['role'] === 'mahasiswa'): ?>
                    <a href="/shelfthree/public/books">Katalog Buku</a>
                    <a href="/shelfthree/public/loans">Pinjaman Saya</a>
                <?php else: ?>
                    <a href="/shelfthree/public/petugas/dashboard">Dashboard Petugas</a>
                <?php endif; ?>
                <span class="user-badge">
                    <?= htmlspecialchars($_SESSION['user']['nama']) ?> (<?= strtoupper($_SESSION['user']['role']) ?>)
                </span>
                <a href="/shelfthree/public/logout" class="btn-logout">Logout</a>
            </div>
        <?php endif; ?>
    </div>
</nav>
<main class="container">
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error"><?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
    <?php endif; ?>
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div>
    <?php endif; ?>
