<section class="work-section" aria-labelledby="honors-title">
    <div class="page-heading"><div><h1 id="honors-title">Honor mentor</h1><p>Tinjau honor dari sesi yang telah ditutup dan catat pencairan simulasi.</p></div></div>
    <section class="panel list-panel" aria-label="Daftar honor">
        <form class="filter-row" action="<?= e(url('/honor')) ?>" method="get">
            <div class="field"><label for="status">Status pencairan</label><select id="status" name="status"><option value="">Semua status</option><?php foreach (['BELUM_DICAIRKAN', 'DICAIRKAN'] as $filterStatus): ?><option value="<?= e($filterStatus) ?>"<?= ($status ?? '') === $filterStatus ? ' selected' : '' ?>><?= e(label_status($filterStatus)) ?></option><?php endforeach; ?></select></div>
            <button type="submit" class="button button--secondary">Saring</button><?php if (!empty($status)): ?><a class="button button--text" href="<?= e(url('/honor')) ?>">Hapus saringan</a><?php endif; ?>
        </form>
        <?php $honorRows = $honors; require __DIR__ . '/components/honor-table.php'; ?>
    </section>
</section>
