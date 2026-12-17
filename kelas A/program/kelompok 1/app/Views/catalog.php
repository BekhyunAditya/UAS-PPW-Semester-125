<?php $canApply = ($actor['peran'] ?? '') === 'MAHASISWA'; $filters=$filters??[]; $semesters=$semesters??[]; $courses=$courses??[]; ?>
<section class="<?= $actor ? 'work-section' : 'public-section wrap' ?>" aria-labelledby="catalog-title">
    <div class="page-heading"><div><h1 id="catalog-title">Katalog modul</h1><p>Temukan materi belajar menurut semester dan mata kuliah. Semua permintaan modul mahasiswa gratis.</p></div></div>
    <form class="panel padded-panel form-stack" action="<?= e(url('/katalog-modul')) ?>" method="get" aria-label="Filter katalog modul">
        <div class="fields-row">
            <div class="field"><label for="catalog-semester">Semester</label><select id="catalog-semester" name="semester_id"><option value="">Semua semester</option><?php foreach($semesters as $semester): ?><option value="<?= (int)$semester['id'] ?>"<?= (string)($filters['semester_id']??'')===(string)$semester['id']?' selected':'' ?>><?= e($semester['nama']) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label for="catalog-course">Mata kuliah</label><select id="catalog-course" name="mata_kuliah_id"><option value="">Semua mata kuliah</option><?php foreach($courses as $course): ?><option value="<?= (int)$course['id'] ?>"<?= (string)($filters['mata_kuliah_id']??'')===(string)$course['id']?' selected':'' ?>><?= e($course['nama']) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label for="catalog-search">Cari materi</label><input id="catalog-search" name="q" maxlength="120" value="<?= e($filters['q']??'') ?>" placeholder="Judul, kode, atau topik"></div>
        </div><div class="action-form"><button class="button button--primary" type="submit">Tampilkan modul</button> <a class="text-link" href="<?= e(url('/katalog-modul')) ?>">Reset filter</a></div>
    </form>
    <?php if($courses): ?><section aria-label="Mata kuliah"><div class="page-heading"><div><h2>Mata kuliah</h2><p>Pilih mata kuliah untuk melihat materi yang tersedia.</p></div></div><div class="catalog-grid"><?php foreach($courses as $course): ?><article class="panel padded-panel"><p class="eyebrow"><?= e($course['semester_nama']) ?></p><h3><a class="text-link" href="<?= e(url('/katalog-modul?semester_id='.(int)$course['semester_id'].'&mata_kuliah_id='.(int)$course['id'])) ?>"><?= e($course['nama']) ?></a></h3><p><?= (int)$course['jumlah_modul'] ?> modul aktif</p></article><?php endforeach; ?></div></section><?php endif; ?>
    <div class="page-heading"><div><h2>Modul pembelajaran</h2><p><?= count($modules) ?> modul sesuai pilihan Anda.</p></div></div>
    <?php if (empty($modules)): ?>
        <div class="empty-state"><?= ui_icon('book') ?><h2>Belum ada modul yang sesuai</h2><p>Coba kata pencarian atau kategori lain. Pengelola akan memperbarui materi secara berkala.</p></div>
    <?php else: ?>
        <div class="catalog-grid">
        <?php foreach ($modules as $catalogModule): ?>
            <article class="panel catalog-item"><div class="book-plate"><span><?= e($catalogModule['kode']) ?></span><?= ui_icon('book') ?></div><div class="catalog-text"><div><p><?= e($catalogModule['semester_nama'].' / '.$catalogModule['mata_kuliah_nama']) ?></p><h3><?= e($catalogModule['judul']) ?></h3><p><?= (int)$catalogModule['stok_tersedia'] ?> unit tersedia · Gratis</p></div>
                <div class="catalog-actions">
                    <a class="text-link" href="<?= e(url('/katalog-modul/'.(int)$catalogModule['id'])) ?>">Lihat materi<?= ui_icon('arrow') ?></a>
                    <?php if (isset($modulePdfIds[$catalogModule['id']])): ?>
                        <a class="text-link" href="<?= e(url('/katalog-modul/'.(int)$catalogModule['id'].'/pdf?lihat=1')) ?>">Lihat PDF modul</a>
                    <?php endif; ?>
                </div>
            </div></article>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
