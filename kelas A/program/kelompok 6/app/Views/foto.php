<?php foreach ($laporan['foto'] as $foto): ?>
<a href="index.php?page=foto&amp;id=<?= (int) $laporan['id_laporan'] ?>&amp;foto=<?= (int) $foto['id_foto'] ?>" target="_blank" rel="noopener"><img class="foto" src="index.php?page=foto&amp;id=<?= (int) $laporan['id_laporan'] ?>&amp;foto=<?= (int) $foto['id_foto'] ?>" alt="Foto pendukung laporan"></a>
<?php endforeach; ?>
<?php if (!$laporan['foto']): ?><p>Tidak ada foto pendukung.</p><?php endif; ?>
