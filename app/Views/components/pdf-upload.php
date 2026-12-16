<?php
$hasPdf = $pdfAttachment !== null;
$hintId = $pdfFieldId . '-hint';
?>
<section class="panel padded-panel pdf-panel" aria-labelledby="<?= e($pdfFieldId) ?>-title">
    <h2 id="<?= e($pdfFieldId) ?>-title"><?= e($pdfHeading) ?></h2>
    <?php if ($hasPdf): ?>
        <?php $kilobytes = max(1, (int) ceil((int) $pdfAttachment['ukuran_byte'] / 1024)); ?>
        <div class="pdf-file">
            <span class="offer-icon"><?= ui_icon('list') ?></span>
            <div><strong><?= e($pdfAttachment['nama_file']) ?></strong><p><?= e(number_format($kilobytes, 0, ',', '.')) ?> KiB · Diunggah <?= e(wib($pdfAttachment['diunggah_pada'])) ?> WIB</p></div>
            <a class="text-link" href="<?= e(url($pdfPath)) ?>"><?= ui_icon('download') ?><?= e($pdfDownload) ?></a>
        </div>
    <?php else: ?>
        <p><?= e($pdfEmpty) ?></p>
    <?php endif; ?>
    <form class="form-stack" action="<?= e(url($pdfPath)) ?>" method="post" enctype="multipart/form-data"<?= $hasPdf ? ' data-confirm="Ganti PDF yang sekarang tersimpan dengan berkas baru?"' : '' ?>>
        <?= csrf_field() ?>
        <div class="field">
            <label for="<?= e($pdfFieldId) ?>"><?= $hasPdf ? 'Pilih berkas pengganti' : 'Pilih berkas PDF' ?></label>
            <input type="file" id="<?= e($pdfFieldId) ?>" name="pdf" accept=".pdf,application/pdf" required<?= field_state($errors, 'pdf', $pdfFieldId, $hintId) ?>>
            <p class="field-hint" id="<?= e($hintId) ?>">Satu berkas PDF, maksimal 5 MiB.</p>
            <?= field_error($errors, 'pdf', $pdfFieldId) ?>
        </div>
        <button class="button button--primary" type="submit"><?= $hasPdf ? 'Ganti PDF' : 'Unggah PDF' ?></button>
    </form>
</section>
