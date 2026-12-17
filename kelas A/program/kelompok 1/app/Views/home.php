<?php
$student = ($actor['peran'] ?? '') === 'MAHASISWA';
$requestLink = $student ? '/pengajuan/buat' : ($actor ? '/dashboard' : '/masuk');
?>
<section class="home-hero" aria-labelledby="welcome-title">
    <div class="wrap hero-grid">
        <div class="hero-copy">
            <h1 id="welcome-title">Pendampingan belajar <em>mahasiswa.</em></h1>
            <p>Ajukan konsultasi, belajar dengan dosen atau tutor, dan ajukan modul cetak dalam satu layanan gratis untuk mahasiswa Ilmu Komputer UNJ.</p>
            <div class="actions hero-actions"><a class="button button--primary" href="<?= e(url($requestLink)) ?>"><?= $actor && !$student ? 'Buka ruang kerja' : 'Ajukan layanan' ?><?= ui_icon('arrow') ?></a><a class="button button--secondary" href="<?= e(url('/mentoring-hub')) ?>">Lihat Mentoring Hub</a></div>
        </div>
        <div class="hero-collage" aria-label="Pratinjau katalog modul">
            <div class="preview-window">
                <div class="preview-bar"><span class="preview-dots" aria-hidden="true"><i></i><i></i><i></i></span><span>Katalog modul</span></div>
                <div class="preview-content">
                    <h2>Modul cetak</h2>
                    <?php if (empty($modules)): ?><p>Belum ada modul aktif.</p><?php endif; ?>
                    <?php foreach (array_slice($modules ?? [], 0, 3) as $previewModule): ?>
                        <div class="preview-item"><span class="preview-icon"><?= ui_icon('book') ?></span><div><strong><?= e($previewModule['judul']) ?></strong><small><?= e($previewModule['kode']) ?></small></div><span class="status <?= $previewModule['stok_tersedia'] > 0 ? 'status--success' : 'status--warning' ?>"><?= e((string) $previewModule['stok_tersedia']) ?> tersedia</span></div>
                    <?php endforeach; ?>
                    <a class="text-link" href="<?= e(url('/katalog-modul')) ?>">Lihat katalog<?= ui_icon('arrow') ?></a>
                </div>
            </div>
            <div class="preview-note"><span class="preview-icon"><?= ui_icon('calendar') ?></span><div><strong>Konsultasi dan tutoring</strong><small>Jadwal dan status di Sesi Saya</small></div></div>
        </div>
    </div>
</section>
<section class="public-section service-section" aria-labelledby="services-title">
    <div class="wrap public-split">
        <div><h2 id="services-title">Layanan belajar</h2><p>Pilih bantuan sesuai topik yang ingin Anda pelajari.</p></div>
        <div class="offer-list">
            <a href="<?= e(url('/mentoring-hub#konsultasi')) ?>"><span class="offer-icon"><?= ui_icon('people') ?></span><div><h3>Konsultasi akademik</h3><p>Diskusikan kesulitan dan susun strategi belajar bersama dosen atau tutor.</p></div><?= ui_icon('arrow', 'offer-arrow') ?></a>
            <a href="<?= e(url('/mentoring-hub#tutoring')) ?>"><span class="offer-icon"><?= ui_icon('calendar') ?></span><div><h3>Tutoring</h3><p>Bahas konsep dan latihan dari materi kuliah dalam sesi individual.</p></div><?= ui_icon('arrow', 'offer-arrow') ?></a>
            <a href="<?= e(url('/katalog-modul')) ?>"><span class="offer-icon"><?= ui_icon('book') ?></span><div><h3>Paket modul</h3><p>Cek ketersediaan materi cetak dan ajukan judul yang Anda perlukan.</p></div><?= ui_icon('arrow', 'offer-arrow') ?></a>
        </div>
    </div>
</section>
<section class="public-section steps-section" aria-labelledby="steps-title">
    <div class="wrap public-split">
        <div><h2 id="steps-title">Cara mengajukan layanan</h2><p>Pantau setiap perubahan status melalui ruang kerja mahasiswa.</p><a class="button button--primary" href="<?= e(url($requestLink)) ?>"><?= $actor && !$student ? 'Buka ruang kerja' : 'Ajukan layanan' ?><?= ui_icon('arrow') ?></a></div>
        <ol class="step-list">
            <li><strong>Isi topik dan pilih layanan</strong><p>Masuk dengan akun mahasiswa, lalu kirim pengajuan dari Mentoring Hub atau katalog.</p></li>
            <li><strong>Cek tindak lanjut</strong><p>Admin akan menetapkan dosen dan jadwal, atau mereservasi modul sesuai stok.</p></li>
            <li><strong>Ikuti layanan</strong><p>Hadiri sesi sesuai jadwal atau ambil modul setelah pengajuan tereservasi.</p></li>
        </ol>
    </div>
</section>
