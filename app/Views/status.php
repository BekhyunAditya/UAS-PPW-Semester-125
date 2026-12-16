<h4>Status saat ini: <?= e($laporan['status']) ?></h4>
<div class="timeline">
<?php foreach (statusList() as $status): ?>
<div class="step <?= $status === $laporan['status'] ? 'active' : '' ?>"><strong><?= e($status) ?></strong></div>
<?php endforeach; ?>
</div>
