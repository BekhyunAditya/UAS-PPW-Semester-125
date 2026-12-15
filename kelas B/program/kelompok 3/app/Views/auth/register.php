<?php $hideSiteFooter = true; ?>
<?php require_once __DIR__ . '/../layouts/header.php'; ?>
<div class="auth-card">
    <h2>Registrasi Mahasiswa</h2>
    <p class="subtitle">Buat akun untuk meminjam buku perpustakaan</p>
    <form action="/shelfthree/public/register" method="POST">
        <div class="form-group">
            <label>NIM</label>
            <input type="text" name="nim_username" placeholder="Masukkan NIM Anda" required>
        </div>
        <div class="form-group">
            <label>Nama Lengkap</label>
            <input type="text" name="nama" placeholder="Masukkan nama lengkap" required>
        </div>
        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" placeholder="Buat password" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Daftar</button>
    </form>
    <p class="auth-footer">Sudah punya akun? <a href="/shelfthree/public/login">Login di sini</a></p>
</div>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
