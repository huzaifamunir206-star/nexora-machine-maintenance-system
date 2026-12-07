<?php
$authUser = $authUser ?? null;
$currentPath = $currentPath ?? '/';
$unreadCount = $unreadCount ?? 0;
$appName = config('app.name', 'NEXORA');
$navSections = [
    'Workspace' => [
        ['label' => 'Dashboard', 'icon' => 'bi-grid-1x2', 'href' => '/dashboard', 'match' => '/dashboard'],
        ['label' => 'Alerts', 'icon' => 'bi-exclamation-diamond', 'href' => '/alerts', 'match' => '/alerts'],
    ],
    'Assets' => [
        ['label' => 'Plants', 'icon' => 'bi-buildings', 'href' => '/plants', 'match' => '/plants'],
        ['label' => 'Machines', 'icon' => 'bi-cpu', 'href' => '/machines', 'match' => '/machines'],
        ['label' => 'Machine types', 'icon' => 'bi-diagram-3', 'href' => '/machine-types', 'match' => '/machine-types'],
    ],
    'Maintenance' => [
        ['label' => 'Schedules', 'icon' => 'bi-calendar2-week', 'href' => '/schedules', 'match' => '/schedules'],
        ['label' => 'Work orders', 'icon' => 'bi-clipboard2-check', 'href' => '/work-orders', 'match' => '/work-orders'],
        ['label' => 'History', 'icon' => 'bi-clock-history', 'href' => '/history', 'match' => '/history'],
        ['label' => 'Maintenance types', 'icon' => 'bi-sliders2', 'href' => '/maintenance-types', 'match' => '/maintenance-types'],
    ],
    'Insight' => [
        ['label' => 'Reports', 'icon' => 'bi-bar-chart-line', 'href' => '/reports', 'match' => '/reports'],
    ],
];
if (has_role('ADMIN')) {
    $navSections['Administration'] = [
        ['label' => 'User accounts', 'icon' => 'bi-people', 'href' => '/users', 'match' => '/users'],
    ];
}
?>
<div class="sidebar-inner">
    <a class="brand" href="/dashboard" aria-label="<?= e($appName) ?> dashboard" title="<?= e($appName) ?> dashboard">
        <span class="brand-mark" aria-hidden="true">
            <svg viewBox="0 0 44 44" fill="none">
                <path d="M22 3.5 38.2 12.7v18.6L22 40.5 5.8 31.3V12.7L22 3.5Z" stroke="currentColor" stroke-width="1.6"/>
                <path d="M14.2 28.5V15.5h3.1l6.1 8.2v-8.2h3.4v13h-3l-6.2-8.1v8.1h-3.4Z" fill="currentColor"/>
                <path d="M22 3.5V9M38.2 12.7l-4.8 2.8M38.2 31.3l-4.8-2.8M22 40.5v-5.6M5.8 31.3l4.8-2.8M5.8 12.7l4.8 2.8" stroke="currentColor" stroke-width="1.2" opacity=".45"/>
            </svg>
        </span>
        <span class="brand-copy">
            <strong><?= e($appName) ?></strong>
            <small>Alert maintenance system</small>
        </span>
    </a>

    <div class="sidebar-signal" title="Operational data is loaded from MySQL">
        <span class="signal-dot"></span>
        <span>Live operations</span>
    </div>

    <nav class="sidebar-nav" aria-label="Primary navigation">
        <?php foreach ($navSections as $section => $items): ?>
            <div class="nav-section">
                <span class="nav-section-label"><?= e($section) ?></span>
                <?php foreach ($items as $item): ?>
                    <?php $active = current_path_is($item['match']); ?>
                    <a class="nav-link <?= $active ? 'is-active' : '' ?>" href="<?= e($item['href']) ?>" title="<?= e($item['label']) ?>" <?= $active ? 'aria-current="page"' : '' ?>>
                        <span class="nav-icon"><i class="bi <?= e($item['icon']) ?>"></i></span>
                        <span><?= e($item['label']) ?></span>
                        <?php if ($active): ?><span class="nav-active-mark"></span><?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-foot">
        <a class="sidebar-notifications" href="/notifications" title="Notifications">
            <span class="sidebar-notification-icon"><i class="bi bi-bell"></i></span>
            <span>
                <strong>Notifications</strong>
                <small><?= $unreadCount > 0 ? (int) $unreadCount . ' unread update' . ($unreadCount === 1 ? '' : 's') : 'You are all caught up' ?></small>
            </span>
            <?php if ($unreadCount > 0): ?><span class="badge-count"><?= (int) $unreadCount ?></span><?php endif; ?>
        </a>

        <div class="sidebar-user">
            <span class="avatar"><?= e(initials($authUser['full_name'] ?? 'NX')) ?></span>
            <div class="sidebar-user-copy">
                <strong><?= e($authUser['full_name'] ?? 'User') ?></strong>
                <small><?= e(role_label($authUser['role'] ?? '')) ?></small>
            </div>
            <form method="post" action="/logout" data-confirm="Sign out of your account?">
                <?= csrf_field() ?>
                <button class="icon-btn icon-btn-sm" type="submit" title="Sign out" aria-label="Sign out"><i class="bi bi-box-arrow-right"></i></button>
            </form>
        </div>
    </div>
</div>

