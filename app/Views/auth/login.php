<?php
$errors = $errors ?? [];
$old = $old ?? [];
?>
<div class="auth-form-head">
    <span class="eyebrow">Secure workspace</span>
    <h2>Welcome back.</h2>
    <p>Sign in to manage maintenance schedules, alerts and work orders.</p>
</div>

<?php if (!empty($errors['login'])): ?>
    <div class="alert alert-danger app-alert mb-4" role="alert">
        <i class="bi bi-exclamation-octagon"></i>
        <span><?= e($errors['login']) ?></span>
    </div>
<?php endif; ?>

<form method="post" action="/login" class="auth-form" autocomplete="on" novalidate>
    <?= csrf_field() ?>

    <div class="form-field">
        <label for="login" class="form-label">Username or email</label>
        <div class="input-shell <?= isset($errors['login']) ? 'is-invalid' : '' ?>">
            <i class="bi bi-person"></i>
            <input type="text" class="form-control" id="login" name="login" value="<?= e(old('login')) ?>" placeholder="you@company.local" autocomplete="username" autofocus required>
        </div>
        <?php if (!empty($errors['login'])): ?><div class="field-error"><?= e($errors['login']) ?></div><?php endif; ?>
    </div>

    <div class="form-field">
        <div class="d-flex justify-content-between align-items-center">
            <label for="password" class="form-label">Password</label>
            <span class="field-hint">Protected by server-side hashing</span>
        </div>
        <div class="input-shell <?= isset($errors['password']) ? 'is-invalid' : '' ?>">
            <i class="bi bi-shield-lock"></i>
            <input type="password" class="form-control" id="password" name="password" placeholder="Enter your password" autocomplete="current-password" required>
            <button class="input-action" type="button" data-action="toggle-password" data-target="#password" aria-label="Show password"><i class="bi bi-eye"></i></button>
        </div>
        <?php if (!empty($errors['password'])): ?><div class="field-error"><?= e($errors['password']) ?></div><?php endif; ?>
    </div>

    <button type="submit" class="btn btn-primary btn-auth">
        <span>Enter workspace</span>
        <i class="bi bi-arrow-right"></i>
    </button>
</form>

<div class="auth-meta">
    <span><i class="bi bi-lock"></i> Session-protected access</span>
    <span><i class="bi bi-database"></i> MySQL 8.0</span>
</div>

<p class="auth-help">Need an account? Contact your system administrator.</p>
