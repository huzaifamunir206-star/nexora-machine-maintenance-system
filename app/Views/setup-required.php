<?php
$appName = config('app.name', 'NEXORA');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Setup required · <?= e($appName) ?></title>
    <link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('vendor/bootstrap/css/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('vendor/bootstrap-icons/font/bootstrap-icons.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/theme-v2.css')) ?>">
</head>
<body class="auth-body">
<div class="ambient ambient-a"></div>
<div class="ambient ambient-b"></div>
<main class="auth-shell" style="grid-template-columns:1fr;">
    <section class="auth-panel">
        <div class="auth-card" style="max-width:620px;">
            <div class="d-flex align-items-center gap-3 mb-4">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 44 44" fill="none">
                        <path d="M22 3.5 38.2 12.7v18.6L22 40.5 5.8 31.3V12.7L22 3.5Z" stroke="currentColor" stroke-width="1.6"/>
                        <path d="M14.2 28.5V15.5h3.1l6.1 8.2v-8.2h3.4v13h-3l-6.2-8.1v8.1h-3.4Z" fill="currentColor"/>
                    </svg>
                </span>
                <div class="brand-copy"><strong><?= e($appName) ?></strong><small>Machine maintenance control</small></div>
            </div>
            <span class="eyebrow">Installation required</span>
            <h1 style="font-size:2rem;font-weight:500;letter-spacing:-.04em;">Connect the database first.</h1>
            <p class="mt-3">The application is installed, but the local MySQL credentials are still a placeholder. Run the interactive installer once from the project folder.</p>
            <div class="form-section my-4">
                <div class="section-title"><i class="bi bi-terminal"></i> Run in PowerShell</div>
                <code style="display:block;color:#c9f8ff;font-size:.82rem;">php bin\setup.php</code>
            </div>
            <p class="mb-2">The installer will:</p>
            <ul style="color:#8fa0b8;font-size:.8rem;line-height:1.8;padding-left:1.1rem;">
                <li>Create or update the <strong>machine_maintenance_alerts</strong> database.</li>
                <li>Apply the non-destructive schema, views and reference data.</li>
                <li>Create a least-privilege MySQL application user.</li>
                <li>Write <code>config/config.local.php</code> and create the first administrator.</li>
            </ul>
            <div class="context-banner mt-4 mb-0"><i class="bi bi-shield-check"></i><span>Existing tables and records are never dropped by the installer.</span></div>
        </div>
    </section>
</main>
</body>
</html>
