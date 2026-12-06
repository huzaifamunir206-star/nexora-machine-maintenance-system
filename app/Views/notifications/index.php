<?php
$pageActions = '';
if ($unread > 0) {
    $pageActions = '<form method="post" action="/notifications/read-all">' . csrf_field() . '<button class="btn btn-ghost" type="submit"><i class="bi bi-check2-all"></i> Mark all read</button></form>';
}
?>
<?php \App\Core\View::partial('partials/page-header', ['pageTitle' => $pageTitle, 'pageSubtitle' => $pageSubtitle, 'pageActions' => $pageActions]); ?>

<div class="d-flex align-items-center justify-content-between gap-3 mb-3 flex-wrap">
    <div class="app-tabs">
        <a class="<?= $filter === 'all' ? 'is-active' : '' ?>" href="/notifications?filter=all"><i class="bi bi-inbox"></i> All</a>
        <a class="<?= $filter === 'unread' ? 'is-active' : '' ?>" href="/notifications?filter=unread"><i class="bi bi-dot"></i> Unread <?= $unread > 0 ? '(' . (int) $unread . ')' : '' ?></a>
        <a class="<?= $filter === 'read' ? 'is-active' : '' ?>" href="/notifications?filter=read"><i class="bi bi-check2"></i> Read</a>
    </div>
    <span class="text-muted-soft small">Showing <?= (int) ($pagination['total'] ?? 0) ?> notification<?= (int) ($pagination['total'] ?? 0) === 1 ? '' : 's' ?></span>
</div>

<section class="panel">
    <?php if ($notifications === []): ?>
        <?php \App\Core\View::partial('partials/empty-state', [
            'icon' => 'bi-bell-slash',
            'title' => 'No notifications',
            'message' => $filter === 'unread' ? 'You have no unread notifications.' : 'Notifications will appear here when alerts are generated or work is assigned.',
        ]); ?>
    <?php else: ?>
        <div class="notification-page-list">
            <?php foreach ($notifications as $notification): ?>
                <?php
                $target = null;
                if (!empty($notification['alert_id'])) {
                    $target = '/alerts/' . (int) $notification['alert_id'];
                } elseif (!empty($notification['work_order_id'])) {
                    $target = '/work-orders/' . (int) $notification['work_order_id'];
                }
                $isUnread = (int) $notification['is_read'] === 0;
                ?>
                <article class="notification-page-item <?= $isUnread ? 'is-unread' : '' ?>">
                    <span class="notification-item-icon"><i class="bi <?= $isUnread ? 'bi-bell' : 'bi-check2' ?>"></i></span>
                    <div class="notification-page-copy">
                        <div class="notification-page-head">
                            <strong><?= e($notification['title']) ?></strong>
                            <span><?= e(time_ago($notification['created_at'])) ?></span>
                        </div>
                        <p><?= e($notification['message']) ?></p>
                        <div class="notification-page-meta">
                            <span><?= e(format_datetime($notification['created_at'])) ?></span>
                            <?php if ($target !== null): ?><a href="<?= e($target) ?>">Open related record <i class="bi bi-arrow-up-right"></i></a><?php endif; ?>
                        </div>
                    </div>
                    <?php if ($isUnread): ?>
                        <form method="post" action="/notifications/<?= (int) $notification['notification_id'] ?>/read" class="ms-auto">
                            <?= csrf_field() ?>
                            <button class="btn btn-ghost btn-sm btn-icon" type="submit" title="Mark as read"><i class="bi bi-check2"></i></button>
                        </form>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
        <?php \App\Core\View::partial('partials/pagination', ['pagination' => $pagination]); ?>
    <?php endif; ?>
</section>
