<section class="work-section<?= $actor ? '' : ' public-section wrap' ?>" aria-labelledby="faq-title">
    <div class="page-heading"><div><h1 id="faq-title">Pertanyaan yang sering diajukan</h1><p>Temukan jawaban tentang akun, pendampingan, dan modul pembelajaran.</p></div><a class="button button--secondary" href="<?= e(url('/pusat-bantuan')) ?>">Pusat bantuan</a></div>
    <div class="panel list-panel">
        <form class="filter-row" action="<?= e(url('/faq')) ?>" method="get" role="search" aria-label="Cari FAQ">
            <div class="field"><label for="faq-search">Cari pertanyaan atau jawaban</label><input id="faq-search" type="search" name="q" value="<?= e($search ?? '') ?>" maxlength="120" placeholder="Mis. cara mengajukan konsultasi"></div>
            <div class="field"><label for="faq-category">Kategori</label><select id="faq-category" name="kategori_id"><option value="">Semua kategori</option><?php foreach ($categories as $item): ?><option value="<?= (int)$item['id'] ?>"<?= (string)($category ?? '') === (string)$item['id'] ? ' selected' : '' ?>><?= e($item['nama']) ?></option><?php endforeach; ?></select></div>
            <button class="button button--primary" type="submit">Cari jawaban</button>
            <?php if (!empty($search) || !empty($category)): ?><a class="button button--text" href="<?= e(url('/faq')) ?>">Hapus saringan</a><?php endif; ?>
        </form>
        <?php if ($faqs === []): ?><div class="empty-state"><h2>Jawaban belum ditemukan</h2><p>Coba kata kunci lain atau buka pusat bantuan untuk menyampaikan pertanyaan Anda.</p><a class="text-link" href="<?= e(url('/pusat-bantuan')) ?>">Buka pusat bantuan</a></div><?php else: ?>
            <div class="faq-list padded-panel"><?php foreach ($faqs as $item): ?><details class="faq-item"><summary><?= e($item['pertanyaan']) ?></summary><div class="faq-answer"><p class="muted"><?= e($item['kategori_nama'] ?? '') ?></p><p class="preserve-lines"><?= e($item['jawaban']) ?></p></div></details><?php endforeach; ?></div>
        <?php endif; ?>
    </div>
    <section class="panel padded-panel"><h2>Masih perlu bantuan?</h2><p>Mahasiswa yang sudah masuk dapat mengirim tiket dan membaca tanggapan pada halaman bantuan.</p><a class="button button--secondary" href="<?= e(url($actor ? '/bantuan' : '/masuk')) ?>"><?= $actor ? 'Buka tiket bantuan' : 'Masuk untuk mengirim tiket' ?></a></section>
</section>
