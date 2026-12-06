<?php
$icon = $icon ?? 'bi-inbox';
$title = $title ?? 'Nothing here yet';
$message = $message ?? 'Records will appear here once they are created.';
$action = $action ?? '';
?>
<div class="empty-state">
    <span class="empty-icon"><i class="bi <?= e($icon) ?>"></i></span>
    <h3><?= e($title) ?></h3>
    <p><?= e($message) ?></p>
    <?= $action ?>
</div>
