<?php if (!empty($flash['message'])): ?>
    <?php $isError = in_array($flash['type'] ?? '', ['error', 'danger'], true); ?>
    <div class="notice <?= $isError ? 'notice--error' : 'notice--success' ?>" role="<?= $isError ? 'alert' : 'status' ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>
