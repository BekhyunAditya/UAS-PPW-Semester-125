<?php
$selectedType = $old['jenis_layanan'] ?? ($defaultType ?? 'KONSULTASI');
$selectedModule = (string) ($old['modul_id'] ?? ($defaultModule ?? ''));
?>
<section class="work-section" aria-labelledby="new-request-title">
    <a class="text-link back-link" href="<?= e(url('/pengajuan')) ?>"><?= ui_icon('back') ?>Pengajuan saya</a>
    <div class="page-heading"><div><h1 id="new-request-title">Pengajuan layanan</h1><p>Pilih jenis layanan dan jelaskan topik yang ingin Anda pelajari.</p><a class="text-link help-link" href="<?= e(url('/bantuan#pengajuan')) ?>"><?= ui_icon('help') ?>Panduan mengajukan layanan</a></div></div>
    <form class="panel form-stack form-panel" action="<?= e(url('/pengajuan')) ?>" method="post" data-application-form>
        <?= csrf_field() ?>
        <div class="field"><label for="jenis_layanan">Jenis layanan</label><select id="jenis_layanan" name="jenis_layanan" required<?= field_state($errors, 'jenis_layanan') ?>><?php foreach (['KONSULTASI', 'TUTORING', 'PAKET_MODUL'] as $service): ?><option value="<?= e($service) ?>"<?= $selectedType === $service ? ' selected' : '' ?>><?= e(label_service($service)) ?></option><?php endforeach; ?></select><?= field_error($errors, 'jenis_layanan') ?></div>
        <div class="field"><label for="topik">Topik belajar</label><input id="topik" name="topik" maxlength="120" placeholder="Mis. Normalisasi basis data" required value="<?= e($old['topik'] ?? '') ?>"<?= field_state($errors, 'topik') ?>><?= field_error($errors, 'topik') ?></div>
        <div class="field"><label for="catatan">Catatan <span class="muted">(opsional)</span></label><textarea id="catatan" name="catatan" rows="4" maxlength="1000"<?= field_state($errors, 'catatan') ?>><?= e($old['catatan'] ?? '') ?></textarea><?= field_error($errors, 'catatan') ?></div>
        <fieldset class="package-fields" data-package-fields>
            <legend>Modul cetak</legend>
            <p class="field-hint">Isi bagian ini jika Anda memilih paket modul.</p>
            <div class="fields-row">
                <div class="field"><label for="modul_id">Judul modul</label><select id="modul_id" name="modul_id" data-package-required<?= field_state($errors, 'modul_id') ?>><option value="">Pilih modul</option><?php foreach ($modules as $formModule): ?><option value="<?= (int) $formModule['id'] ?>"<?= $selectedModule === (string) $formModule['id'] ? ' selected' : '' ?>><?= e($formModule['judul']) ?> (<?= e((string) $formModule['stok_tersedia']) ?> tersedia)</option><?php endforeach; ?></select><?= field_error($errors, 'modul_id') ?></div>
                <div class="field"><label for="jumlah_modul">Jumlah</label><input type="number" id="jumlah_modul" name="jumlah_modul" min="1" max="65535" data-package-required value="<?= e((string) ($old['jumlah_modul'] ?? '')) ?>"<?= field_state($errors, 'jumlah_modul') ?>><?= field_error($errors, 'jumlah_modul') ?></div>
            </div>
        </fieldset>
        <div class="actions"><button type="submit" class="button button--primary">Kirim pengajuan<?= ui_icon('arrow') ?></button><a class="button button--secondary" href="<?= e(url('/pengajuan')) ?>">Kembali</a></div>
    </form>
</section>
