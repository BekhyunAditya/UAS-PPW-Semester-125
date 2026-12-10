<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin | Kleanly</title>
    <link rel="stylesheet" href="<?= e(url('/css/bootstrap.min.css')) ?>">
    <link rel="icon" type="image/x-icon" href="<?= e(url('/img/Logo_Kleanly.png')) ?>">
</head>
<body class="bg-light">
    <div class="container py-5 text-center">
        <img src="<?= e(url('/img/Logo_Kleanly.png')) ?>" alt="Kleanly" height="70" class="mb-3">
        <h1 class="h3">Dashboard Admin</h1>
        <p class="text-muted">Halo, <?= e($pengguna['nama'] ?? '') ?>. Halaman admin sedang dalam pengembangan.</p>
        <form method="post" action="<?= e(url('/keluar')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-outline-primary">Keluar</button>
        </form>
    </div>
</body>
</html>
