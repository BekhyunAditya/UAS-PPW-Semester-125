<form method="post" class="kartu status-card">
    <?= csrfField() ?>
    <h3>Perbarui status</h3>
    <p class="pilih">Pilih tahap penanganan laporan.</p>
    <?php foreach (statusList() as $status): ?>
    <label class="opsi"><input type="radio" name="status" value="<?= e($status) ?>" <?= $laporan['status'] === $status ? 'checked' : '' ?> required><?= e($status) ?></label>
    <?php endforeach; ?>
    <button type="submit" class="btn-kirim">Simpan pembaruan</button>
</form>
