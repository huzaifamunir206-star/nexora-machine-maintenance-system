<?php
$title = $title ?? 'NEXORA';
$authUser = $authUser ?? null;
$unreadCount = $unreadCount ?? 0;
$recentNotifications = $recentNotifications ?? [];
$currentPath = $currentPath ?? '/';
$printMode = $printMode ?? false;
$flash = $flash ?? [];
$pageTitle = $pageTitle ?? ($title ?? 'NEXORA');
$pageSubtitle = $pageSubtitle ?? '';
$bodyClass = $printMode ? 'print-mode' : '';
$appName = config('app.name', 'NEXORA');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#060b15">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($title) ?> · <?= e($appName) ?></title>
    <link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('vendor/bootstrap/css/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('vendor/bootstrap-icons/font/bootstrap-icons.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="app-body <?= e($bodyClass) ?>">
<div class="ambient ambient-a"></div>
<div class="ambient ambient-b"></div>

<div class="app-shell">
    <aside class="app-sidebar d-none d-lg-flex">
        <?php \App\Core\View::partial('partials/sidebar-nav', ['authUser' => $authUser, 'currentPath' => $currentPath, 'unreadCount' => $unreadCount]); ?>
    </aside>

    <div class="app-main">
        <header class="app-topbar">
            <div class="topbar-left">
                <button class="icon-btn d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileNav" aria-controls="mobileNav" aria-label="Open navigation">
                    <i class="bi bi-list"></i>
                </button>
                <div class="topbar-context">
                    <span class="topbar-kicker"><?= e($appName) ?> / Maintenance operations</span>
                    <span class="topbar-date"><i class="bi bi-calendar3"></i> <?= e(date('D, d M Y')) ?></span>
                </div>
            </div>

            <div class="topbar-actions">
                <div class="dropdown">
                    <button class="icon-btn notification-trigger" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Notifications">
                        <i class="bi bi-bell"></i>
                        <span class="notification-dot <?= $unreadCount > 0 ? '' : 'is-hidden' ?>" data-notification-dot></span>
                        <span class="notification-count <?= $unreadCount > 0 ? '' : 'is-hidden' ?>" data-notification-count><?= (int) $unreadCount ?></span>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end notification-menu">
                        <div class="notification-menu-head">
                            <div>
                                <span class="eyebrow">Inbox</span>
                                <strong>Notifications</strong>
                            </div>
                            <a href="/notifications" class="text-link">View all</a>
                        </div>
                        <div class="notification-list" data-notification-list>
                            <?php if ($recentNotifications === []): ?>
                                <div class="notification-empty">
                                    <i class="bi bi-bell-slash"></i>
                                    <span>No notifications yet.</span>
                                </div>
                            <?php else: ?>
                                <?php foreach ($recentNotifications as $notification): ?>
                                    <?php
                                    $target = '/notifications';
                                    if (!empty($notification['alert_id'])) {
                                        $target = '/alerts/' . (int) $notification['alert_id'];
                                    } elseif (!empty($notification['work_order_id'])) {
                                        $target = '/work-orders/' . (int) $notification['work_order_id'];
                                    }
                                    ?>
                                    <a class="notification-item <?= (int) $notification['is_read'] === 0 ? 'is-unread' : '' ?>" href="<?= e($target) ?>">
                                        <span class="notification-item-icon"><i class="bi bi-activity"></i></span>
                                        <span class="notification-item-body">
                                            <strong><?= e($notification['title']) ?></strong>
                                            <span><?= e(truncate_text($notification['message'], 90)) ?></span>
                                            <small><?= e(time_ago($notification['created_at'])) ?></small>
                                        </span>
                                    </a>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <div class="notification-menu-foot">
                            <form method="post" action="/notifications/read-all">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-link btn-sm text-link p-0">Mark all as read</button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="dropdown">
                    <button class="profile-trigger" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="avatar"><?= e(initials($authUser['full_name'] ?? 'NX')) ?></span>
                        <span class="profile-trigger-copy d-none d-md-flex">
                            <strong><?= e($authUser['full_name'] ?? 'User') ?></strong>
                            <small><?= e(role_label($authUser['role'] ?? '')) ?></small>
                        </span>
                        <i class="bi bi-chevron-down d-none d-md-inline"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end profile-menu">
                        <li class="profile-menu-head">
                            <span class="avatar avatar-lg"><?= e(initials($authUser['full_name'] ?? 'NX')) ?></span>
                            <div>
                                <strong><?= e($authUser['full_name'] ?? 'User') ?></strong>
                                <small><?= e($authUser['email'] ?? '') ?></small>
                            </div>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="/profile"><i class="bi bi-person"></i> My profile</a></li>
                        <li><a class="dropdown-item" href="/notifications"><i class="bi bi-bell"></i> Notifications <span class="badge-soft ms-auto"><?= (int) $unreadCount ?></span></a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="post" action="/logout">
                                <?= csrf_field() ?>
                                <button type="submit" class="dropdown-item dropdown-item-danger"><i class="bi bi-box-arrow-right"></i> Sign out</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="app-content">
            <?php \App\Core\View::partial('partials/flash', ['flash' => $flash]); ?>
            <?= $content ?>
        </main>

        <footer class="app-footer">
            <span>© <?= e(date('Y')) ?> <?= e($appName) ?> <span class="footer-sep">/</span> Machine Maintenance Alert Management</span>
            <span class="footer-meta"><i class="bi bi-shield-check"></i> Authenticated workspace</span>
        </footer>
    </div>
</div>

<div class="offcanvas offcanvas-start mobile-sidebar" tabindex="-1" id="mobileNav" aria-labelledby="mobileNavLabel">
    <div class="offcanvas-header">
        <span class="offcanvas-title visually-hidden" id="mobileNavLabel">Navigation</span>
        <button type="button" class="icon-btn ms-auto" data-bs-dismiss="offcanvas" aria-label="Close">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>
    <div class="offcanvas-body p-0">
        <?php \App\Core\View::partial('partials/sidebar-nav', ['authUser' => $authUser, 'currentPath' => $currentPath, 'mobile' => true, 'unreadCount' => $unreadCount]); ?>
    </div>
</div>

<script src="<?= e(asset('vendor/bootstrap/js/bootstrap.bundle.min.js')) ?>"></script>
<?php if (str_starts_with($currentPath, '/dashboard') || str_starts_with($currentPath, '/reports')): ?>
    <script src="<?= e(asset('vendor/chartjs/chart.umd.min.js')) ?>"></script>
<?php endif; ?>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<?php if (str_starts_with($currentPath, '/dashboard')): ?>
    <script src="<?= e(asset('js/dashboard.js')) ?>"></script>
<?php endif; ?>
<?php if (str_starts_with($currentPath, '/reports')): ?>
    <script src="<?= e(asset('js/reports.js')) ?>"></script>
<?php endif; ?>
</body>
</html>
