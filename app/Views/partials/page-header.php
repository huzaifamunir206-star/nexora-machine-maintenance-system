<?php
$pageTitle = $pageTitle ?? 'Page';
$pageSubtitle = $pageSubtitle ?? '';
$pageActions = $pageActions ?? '';
?>
<div class="page-heading">
    <div class="page-heading-copy">
        <span class="eyebrow">Maintenance operations</span>
        <h1><?= e($pageTitle) ?></h1>
        <?php if ($pageSubtitle !== ''): ?>
            <p><?= e($pageSubtitle) ?></p>
        <?php endif; ?>
    </div>
    <?php if ($pageActions !== ''): ?>
        <div class="page-heading-actions"><?= $pageActions ?></div>
    <?php endif; ?>
</div>
