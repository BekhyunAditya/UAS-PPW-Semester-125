<section class="error-section <?= $actor ? '' : 'wrap' ?>" aria-labelledby="error-title">
    <p class="error-code"><?= (int) $statusCode ?></p>
    <h1 id="error-title"><?= e(match ((int) $statusCode) { 403 => 'Akses dibatasi', 404 => 'Halaman tidak ditemukan', 401 => 'Masuk diperlukan', default => 'Terjadi gangguan' }) ?></h1>
    <p><?= e($message) ?></p>
    <a class="button button--primary" href="<?= e(url($actor ? '/dashboard' : '/beranda')) ?>"><?= $actor ? 'Buka ruang kerja' : 'Kembali ke beranda' ?><?= ui_icon('arrow') ?></a>
</section>
