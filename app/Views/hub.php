<?php $canApply = ($actor['peran'] ?? '') === 'MAHASISWA'; ?>
<section class="<?= $actor ? 'work-section' : 'public-section wrap' ?>" aria-labelledby="hub-title">
    <div class="page-heading"><div><h1 id="hub-title">Mentoring Hub</h1><p>Ajukan sesi individual sesuai kebutuhan belajar Anda.</p></div></div>
    <div class="hub-options">
        <article class="panel hub-panel" id="konsultasi"><span class="offer-icon"><?= ui_icon('people') ?></span><h2>Konsultasi akademik</h2><p>Bahas kesulitan belajar, susun prioritas materi, atau diskusikan strategi menghadapi tugas dan ujian.</p><?php if (!$actor || $canApply): ?><a class="button button--secondary" href="<?= e(url($canApply ? '/pengajuan/buat?jenis=KONSULTASI' : '/masuk')) ?>">Ajukan konsultasi<?= ui_icon('arrow') ?></a><?php endif; ?></article>
        <article class="panel hub-panel" id="tutoring"><span class="offer-icon"><?= ui_icon('calendar') ?></span><h2>Tutoring</h2><p>Pelajari materi kuliah dan kerjakan latihan terarah bersama dosen atau tutor.</p><?php if (!$actor || $canApply): ?><a class="button button--secondary" href="<?= e(url($canApply ? '/pengajuan/buat?jenis=TUTORING' : '/masuk')) ?>">Ajukan tutoring<?= ui_icon('arrow') ?></a><?php endif; ?></article>
    </div>
    <p class="muted">Jadwal dikonfirmasi oleh Admin Master. Waktu sesi ditampilkan dalam WIB.</p>
</section>
