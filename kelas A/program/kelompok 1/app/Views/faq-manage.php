<?php
$isAdmin = $actor['peran'] === 'ADMIN_MASTER';
$faqOld = ($old['_scope'] ?? '') === 'faq' ? $old : [];
$formFaq = array_replace($editing ?? ['kategori_id'=>'','pertanyaan'=>'','jawaban'=>'','status'=>'DRAFT','urutan'=>0],$faqOld);
$formErrors = ($old['_scope'] ?? '') === 'faq' ? $errors : [];
$formPath = $editing ? '/kelola-faq/'.(int)$editing['id'] : '/kelola-faq';
?>
<section class="work-section" aria-labelledby="faq-manage-title">
    <div class="page-heading"><div><h1 id="faq-manage-title">Manajemen FAQ</h1><p><?= $isAdmin ? 'Kelola jawaban publik, kategori, dan arsip FAQ.' : 'Tulis dan perbarui jawaban yang Anda buat untuk mahasiswa.' ?></p></div><a class="button button--secondary" href="<?= e(url('/faq')) ?>">Lihat FAQ publik</a></div>
    <section class="panel padded-panel" aria-labelledby="faq-editor-title">
        <h2 id="faq-editor-title"><?= $editing ? 'Ubah FAQ' : 'Tambah FAQ' ?></h2>
        <?php if ($categories === []): ?><p class="empty-state">Belum ada kategori. Admin Master perlu menambahkan kategori FAQ terlebih dahulu.</p><?php else: ?>
        <form class="form-stack form-panel" action="<?= e(url($formPath)) ?>" method="post">
            <?= csrf_field() ?>
            <div class="field"><label for="faq-question">Pertanyaan</label><input id="faq-question" name="pertanyaan" maxlength="255" required value="<?= e($formFaq['pertanyaan']) ?>"<?= field_state($formErrors,'pertanyaan','faq-question') ?>><?= field_error($formErrors,'pertanyaan','faq-question') ?></div>
            <div class="field"><label for="faq-answer">Jawaban</label><textarea id="faq-answer" name="jawaban" rows="6" maxlength="15000" required<?= field_state($formErrors,'jawaban','faq-answer','faq-plain-text') ?>><?= e($formFaq['jawaban']) ?></textarea><span class="field-hint" id="faq-plain-text">Gunakan teks biasa. Tag HTML akan tampil sebagai teks.</span><?= field_error($formErrors,'jawaban','faq-answer') ?></div>
            <div class="fields-row">
                <div class="field"><label for="faq-kategori-id">Kategori</label><select id="faq-kategori-id" name="kategori_id" required<?= field_state($formErrors,'kategori_id','faq-kategori-id') ?>><option value="">Pilih kategori</option><?php foreach ($categories as $item): ?><option value="<?= (int)$item['id'] ?>"<?= (string)$formFaq['kategori_id'] === (string)$item['id'] ? ' selected' : '' ?>><?= e($item['nama']) ?></option><?php endforeach; ?></select><?= field_error($formErrors,'kategori_id','faq-kategori-id') ?></div>
                <div class="field"><label for="faq-status">Publikasi</label><select id="faq-status" name="status"<?= field_state($formErrors,'status','faq-status') ?>><option value="DRAFT"<?= $formFaq['status'] === 'DRAFT' ? ' selected' : '' ?>>Draft / arsip</option><option value="PUBLIK"<?= $formFaq['status'] === 'PUBLIK' ? ' selected' : '' ?>>Dipublikasikan</option></select><?= field_error($formErrors,'status','faq-status') ?></div>
                <div class="field"><label for="faq-order">Urutan tampilan</label><input type="number" id="faq-order" name="urutan" min="0" max="9999" required value="<?= e($formFaq['urutan']) ?>"<?= field_state($formErrors,'urutan','faq-order') ?>><?= field_error($formErrors,'urutan','faq-order') ?></div>
            </div>
            <div class="actions"><button class="button button--primary" type="submit"><?= $editing ? 'Simpan perubahan' : 'Tambah FAQ' ?></button><?php if ($editing): ?><a class="button button--text" href="<?= e(url('/kelola-faq')) ?>">Batal mengubah</a><?php endif; ?></div>
        </form><?php endif; ?>
    </section>
    <section class="panel list-panel" aria-labelledby="faq-list-title"><div class="panel-heading"><h2 id="faq-list-title"><?= $isAdmin ? 'Seluruh FAQ' : 'FAQ saya' ?></h2></div>
        <?php if ($faqs === []): ?><div class="empty-state"><p>Belum ada FAQ. Tulis jawaban pertama melalui formulir di atas.</p></div><?php else: ?><div class="table-wrap" tabindex="0" role="region" aria-label="Daftar data"><table class="data-table"><thead><tr><th scope="col">Pertanyaan</th><th scope="col">Kategori</th><th scope="col">Status</th><th scope="col">Pengelola</th><th scope="col">Tindakan</th></tr></thead><tbody><?php foreach ($faqs as $item): ?><tr><td><strong><?= e($item['pertanyaan']) ?></strong><small>Urutan <?= (int)$item['urutan'] ?></small></td><td><?= e($item['kategori_nama']) ?></td><td><?= status_badge($item['status']) ?></td><td><?= e($item['pembuat_nama']) ?><small>Diperbarui: <?= e($item['pengubah_nama']) ?> · <?= e(wib($item['diperbarui_pada'])) ?></small></td><td><a class="text-link" href="<?= e(url('/kelola-faq?edit='.(int)$item['id'])) ?>">Ubah</a><?php if ($isAdmin && $item['status'] === 'PUBLIK'): ?><form class="inline-form" action="<?= e(url('/kelola-faq/'.(int)$item['id'])) ?>" method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="ARSIPKAN"><button class="button button--text" type="submit">Arsipkan</button></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
    </section>
    <?php if ($isAdmin): ?>
    <section class="panel padded-panel" id="faq-categories" aria-labelledby="faq-categories-title"><h2 id="faq-categories-title">Kategori FAQ</h2><p>Kategori yang sudah digunakan tetap terhubung saat namanya diperbarui.</p>
        <?php foreach ($categories as $item): $categoryError = ($old['_scope'] ?? '') === 'category' && (string)($old['id'] ?? '') === (string)$item['id'] ? $errors : []; ?>
        <form class="filter-row" action="<?= e(url('/kelola-faq/kategori')) ?>" method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$item['id'] ?>"><div class="field"><label for="category-<?= (int)$item['id'] ?>">Nama kategori</label><input id="category-<?= (int)$item['id'] ?>" name="nama" maxlength="80" required value="<?= e($categoryError ? ($old['nama'] ?? $item['nama']) : $item['nama']) ?>"<?= field_state($categoryError,'nama','category-'.(int)$item['id']) ?>><?= field_error($categoryError,'nama','category-'.(int)$item['id']) ?></div><button class="button button--secondary" type="submit">Simpan kategori</button></form>
        <?php endforeach; $categoryError = ($old['_scope'] ?? '') === 'category' && empty($old['id']) ? $errors : []; ?>
        <form class="filter-row" action="<?= e(url('/kelola-faq/kategori')) ?>" method="post"><?= csrf_field() ?><div class="field"><label for="new-category">Kategori baru</label><input id="new-category" name="nama" maxlength="80" required value="<?= e($categoryError ? ($old['nama'] ?? '') : '') ?>"<?= field_state($categoryError,'nama','new-category') ?>><?= field_error($categoryError,'nama','new-category') ?></div><button class="button button--primary" type="submit">Tambah kategori</button></form>
    </section><?php endif; ?>
</section>
