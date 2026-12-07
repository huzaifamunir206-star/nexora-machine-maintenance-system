<?php
$title = $title ?? 'Sign in';
$errors = $errors ?? [];
$old = $old ?? [];
$flash = $flash ?? [];
$appName = config('app.name', 'NEXORA');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#07110c">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($title) ?> · <?= e($appName) ?></title>
    <link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('vendor/bootstrap/css/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('vendor/bootstrap-icons/font/bootstrap-icons.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/theme-v2.css')) ?>">
</head>
<body class="auth-body">
<div class="ambient ambient-a"></div>
<div class="ambient ambient-b"></div>
<main class="auth-shell">
    <section class="auth-visual">
        <div class="auth-visual-grid"></div>
        <a class="brand brand-auth" href="/">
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

        <div class="auth-visual-copy">
            <span class="eyebrow eyebrow-light">Industrial maintenance operations</span>
            <h1>Every asset.<br>Every due date.<br><span>Under control.</span></h1>
            <p>A focused command surface for maintenance teams — schedules, alerts, work orders and history in one operational system.</p>
        </div>

        <div class="auth-feature-list">
            <div class="auth-feature">
                <span class="feature-icon"><i class="bi bi-calendar2-check"></i></span>
                <div><strong>Schedule intelligence</strong><small>Upcoming, due and overdue maintenance tracked automatically.</small></div>
            </div>
            <div class="auth-feature">
                <span class="feature-icon"><i class="bi bi-exclamation-diamond"></i></span>
                <div><strong>Actionable alerts</strong><small>Acknowledge, assign and resolve without losing the audit trail.</small></div>
            </div>
            <div class="auth-feature">
                <span class="feature-icon"><i class="bi bi-people"></i></span>
                <div><strong>Role-based execution</strong><small>Managers plan, technicians execute, viewers observe.</small></div>
            </div>
        </div>

        <div class="auth-visual-foot">
            <span class="status-pulse"><span></span> Local MySQL workspace</span>
            <span>v<?= e(config('app.version', '1.0.0')) ?></span>
        </div>
    </section>

    <section class="auth-panel">
        <?php if (!empty($flash)): ?>
            <div class="auth-flash">
                <?php \App\Core\View::partial('partials/flash', ['flash' => $flash]); ?>
            </div>
        <?php endif; ?>
        <div class="auth-card">
            <?= $content ?>
        </div>
        <p class="auth-copyright">© <?= e(date('Y')) ?> <?= e($appName) ?> · Machine Maintenance Alert Management System</p>
    </section>
</main>
<script src="<?= e(asset('vendor/bootstrap/js/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
