<?php if (!empty($flash)): ?>
    <div class="flash-stack" aria-live="polite">
        <?php foreach ($flash as $item): ?>
            <?php $type = $item['type'] ?? 'info'; ?>
            <div class="alert alert-<?= e($type) ?> alert-dismissible fade show app-alert" role="alert">
                <i class="bi <?= e(flash_icon($type)) ?>"></i>
                <span><?= e($item['message'] ?? '') ?></span>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
