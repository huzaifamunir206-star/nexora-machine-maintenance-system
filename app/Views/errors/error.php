<?php
$status = $status ?? 404;
$message = $message ?? 'The page could not be found.';
?>
<div class="error-page">
    <div class="error-code"><?= (int) $status ?></div>
    <span class="eyebrow">Request interrupted</span>
    <h1><?= $status === 404 ? 'Page not found' : ($status === 403 ? 'Access denied' : ($status === 419 ? 'Session expired' : 'Something went wrong')) ?></h1>
    <p><?= e($message) ?></p>
    <div class="error-actions">
        <?php if (($authUser ?? null) !== null): ?>
            <a href="/dashboard" class="btn btn-primary"><i class="bi bi-grid-1x2"></i> Return to dashboard</a>
        <?php else: ?>
            <a href="/login" class="btn btn-primary"><i class="bi bi-box-arrow-in-right"></i> Return to sign in</a>
        <?php endif; ?>
    </div>
</div>
