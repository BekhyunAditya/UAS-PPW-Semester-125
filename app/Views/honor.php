<?php $honorId = (int) $honor['id']; ?>
<section class="work-section" aria-labelledby="honor-title">
    <a class="text-link back-link" href="<?= e(url('/honor')) ?>"><?= ui_icon('back') ?>Daftar honor</a>
    <div class="page-heading"><div><h1 id="honor-title">Honor <?= e($honor['mentor_nama']) ?></h1><p>Honor #<?= $honorId ?> · Sesi #<?= (int) $honor['sesi_id'] ?></p></div><?= status_badge($honor['status']) ?></div>
    <div class="detail-grid">
        <section class="panel padded-panel" aria-labelledby="honor-details"><h2 id="honor-details">Rincian sesi dan tarif</h2>
            <dl class="key-values">
                <div><dt>Topik</dt><dd><?= e($honor['topik']) ?></dd></div>
                <div><dt>Jenis layanan</dt><dd><?= e(label_service($honor['jenis_layanan'])) ?></dd></div>
                <div><dt>Jadwal sesi</dt><dd><?= e(wib($honor['jadwal_mulai'] ?? null)) ?></dd></div>
                <div><dt>Durasi aktual</dt><dd><?= (int) $honor['durasi_aktual_menit'] ?> menit</dd></div>
                <div><dt>Tarif per jam</dt><dd><?= e(rupiah((int) $honor['tarif_snapshot'])) ?></dd></div>
                <div><dt>Faktor kesulitan</dt><dd><?= e(number_format((float) $honor['faktor_snapshot'], 2, ',', '.')) ?></dd></div>
                <div><dt>Honor tercatat</dt><dd><?= e(wib($honor['dibuat_pada'] ?? null)) ?></dd></div>
            </dl>
        </section>
        <section class="panel padded-panel" aria-labelledby="disbursement-title"><h2 id="disbursement-title">Pencairan simulasi</h2><p class="payout-amount"><?= e(rupiah((int) $honor['nominal_rupiah'])) ?></p>
            <?php if ($honor['status'] === 'BELUM_DICAIRKAN'): ?>
                <form action="<?= e(url('/honor/' . $honorId . '/cairkan')) ?>" method="post" data-confirm="Tandai honor mentor ini sebagai dicairkan dalam simulasi?"><?= csrf_field() ?><button type="submit" class="button button--primary">Tandai dicairkan<?= ui_icon('check') ?></button></form>
            <?php else: ?>
                <dl class="key-values"><div><dt>Tanggal pencairan</dt><dd><?= e(wib($honor['dicairkan_pada'] ?? null)) ?></dd></div><div><dt>Petugas</dt><dd><?= e($honor['dicairkan_oleh_nama'] ?? '—') ?></dd></div></dl>
            <?php endif; ?>
            <a class="text-link help-link" href="<?= e(url('/bantuan#honor')) ?>"><?= ui_icon('help') ?>Panduan pencairan dan bukti bayar</a>
        </section>
    </div>
    <?php if (($actor['peran'] ?? '') === 'ADMIN_KEUANGAN'): ?>
        <?php
        $pdfAttachment = $receiptPdf ?? null;
        $pdfFieldId = 'receipt-pdf';
        $pdfHeading = 'Bukti bayar honor (PDF)';
        $pdfDownload = 'Unduh bukti bayar';
        $pdfEmpty = 'Bukti bayar belum diunggah. Status pencairan dicatat melalui tombol Tandai dicairkan.';
        $pdfPath = '/honor/' . $honorId . '/bukti-pdf';
        require __DIR__ . '/components/pdf-upload.php';
        ?>
    <?php endif; ?>
</section>
