<section class="work-section" aria-labelledby="audit-title">
    <div class="page-heading"><div><h1 id="audit-title">Audit log</h1><p>250 tindakan terbaru. Kredensial dan isi percakapan tidak dicatat di sini.</p></div></div>
    <div class="panel list-panel">
        <?php if (!$entries): ?><div class="empty-state"><?= ui_icon('list') ?><h2>Belum ada tindakan tercatat</h2><p>Tindakan administratif akan tampil setelah digunakan.</p></div><?php else: ?>
        <div class="table-wrap" tabindex="0" role="region" aria-label="Riwayat tindakan administratif"><table class="data-table"><thead><tr><th scope="col">Waktu (WIB)</th><th scope="col">Aktor</th><th scope="col">Tindakan</th><th scope="col">Objek</th><th scope="col">Metadata</th></tr></thead><tbody>
        <?php foreach ($entries as $entry): ?>
            <tr><td><?= e(wib($entry['dibuat_pada'])) ?></td><td><?= e($entry['aktor_nama'] ?? 'Registrasi publik') ?></td><td><?= e(str_replace('_', ' ', $entry['aksi'])) ?></td><td><?= e($entry['objek']) ?><?= $entry['objek_id'] !== null ? ' #' . (int) $entry['objek_id'] : '' ?></td><td>
                <small><?= e($entry['detail'] ?? '—') ?></small>
                <?php if ($entry['objek'] === 'honor' && isset($honorProofIds[$entry['objek_id']])): ?>
                    <br><a class="text-link" href="<?= e(url('/honor/' . (int) $entry['objek_id'] . '/bukti?lihat=1')) ?>">Lihat bukti saat ini</a>
                <?php endif; ?>
            </td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
        <?php endif; ?>
    </div>
</section>
