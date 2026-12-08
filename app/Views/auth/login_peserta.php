
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Mengambil pesan dari session
$error = $_SESSION['error'] ?? '';
$success = $_SESSION['success'] ?? '';

unset($_SESSION['error'], $_SESSION['success']);

$user = $_SESSION['user'] ?? null;
$oldEmail = $_SESSION['old_email'] ?? '';
$oldRole = $_SESSION['old_role'] ?? 'peserta';

unset($_SESSION['old_email'], $_SESSION['old_role']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Halaman Login - SIPENA</title>

    <link href="https://fonts.googleapis.com/css2?family=Bevan&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@fontsource/open-sauce-sans@5.3.0/400.css" rel="stylesheet">

    <link rel="stylesheet" href="/seminar-information-website/SIPENA/public/css/login_peserta.css">
</head>

<body>

<header class="navbar">

    <div class="logo">
        <img src="/seminar-information-website/SIPENA/public/assets/sipena.png" alt="Logo SIPENA">
    </div>

    <nav class="nav-menu">
        <a href="index.php?page=beranda" class="active">Beranda</a>
        <a href="index.php?page=seminars">Seminar</a>
        <a href="index.php?page=status_saya">Status Saya</a>
    </nav>

    <div class="nav-button">
        <?php if ($user): ?>
            <a href="index.php?page=logout" class="btn-daftar">Keluar</a>
        <?php else: ?>
            <a href="index.php?page=login" class="btn-masuk">Masuk</a>
            <a href="index.php?page=register" class="btn-daftar">Daftar</a>
        <?php endif; ?>
    </div>

</header>

<main>

    <section class="informasi">

        <h1>SIPENA</h1>

        <p><b>Sistem Informasi Pendaftaran Seminar</b></p>

        <div class="garis"></div>

        <p>
            <b>
                Daftar seminar dengan mudah, pantau
                status pendaftaran, dan dapatkan
                informasi terbaru seputar seminar.
            </b>
        </p>

        <img src="/seminar-information-website/SIPENA/public/assets/logo-laptop.png" alt="Logo laptop">

    </section>

    <section class="login">

        <h1>Login ke SIPENA</h1>

        <h2 class="subjudul-login">
            Pilih jenis akun dan masuk ke sistem
        </h2>

        <?php if ($success !== ''): ?>
            <div style="color:#166534;background:#dcfce7;padding:10px 14px;border-radius:8px;margin-bottom:12px;font-size:14px;">
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div style="color:#b91c1c;background:#fee2e2;padding:10px 14px;border-radius:8px;margin-bottom:12px;font-size:14px;">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form action="index.php" method="POST">

            <input type="hidden" name="action" value="login">

            <div class="pilihan-akun">

                <label class="opsi-akun <?= $oldRole === 'peserta' ? 'aktif' : '' ?>">

                    <input
                        type="radio"
                        name="role"
                        value="peserta"
                        <?= $oldRole === 'peserta' ? 'checked' : '' ?>
                        required
                    >

                    <img src="/seminar-information-website/SIPENA/public/assets/logo-peserta.png" alt="Logo Peserta">

                    Peserta

                </label>

                <label class="opsi-akun <?= $oldRole === 'penyelenggara' ? 'aktif' : '' ?>">

                    <input
                        type="radio"
                        name="role"
                        value="penyelenggara"
                        <?= $oldRole === 'penyelenggara' ? 'checked' : '' ?>
                    >

                    <img src="/seminar-information-website/SIPENA/public/assets/logo-penyelenggara.png" alt="Logo Penyelenggara">

                    Penyelenggara

                </label>

            </div>

            <div class="input-box">

                <img src="/seminar-information-website/SIPENA/public/assets/logo-email.png" alt="Ikon Email">

                <input
                    type="email"
                    name="email"
                    placeholder="Masukkan email"
                    value="<?= htmlspecialchars($oldEmail) ?>"
                    required
                >

            </div>

            <div class="input-box">

                <img src="/seminar-information-website/SIPENA/public/assets/logo-gembok.jpeg" alt="Ikon Gembok">

                <input
                    type="password"
                    name="password"
                    placeholder="Masukkan password"
                    required
                >

            </div>

            <a href="index.php?page=pemulihan_akun" class="lupa-password">Lupa password?</a>

            <button type="submit" class="tombol-masuk">

                Masuk

                <img src="/seminar-information-website/SIPENA/public/assets/logo-panah-kanan.png" alt="Panah">

            </button>

        </form>

        <div class="atau">
            <span></span>
            <p>atau</p>
            <span></span>
        </div>

        <a href="index.php?page=register" class="daftar-akun">

            <img src="/seminar-information-website/SIPENA/public/assets/logo-daftarakun.png" alt="Ikon Daftar Akun">

            Daftar Akun Baru

        </a>

        <div class="kembali">

            <a href="index.php?page=landing_page">

                <img src="/seminar-information-website/SIPENA/public/assets/logo-panah.png" alt="Logo panah">

                Kembali ke Beranda

            </a>

        </div>

    </section>

</main>

<script>

    const pilihanAkun = document.querySelectorAll('.opsi-akun');

    pilihanAkun.forEach(opsi => {

        opsi.addEventListener('click', function() {

            pilihanAkun.forEach(item => {
                item.classList.remove('aktif');
            });

            this.classList.add('aktif');

            this.querySelector('input').checked = true;

        });

    });

</script>

</body>
</html>
