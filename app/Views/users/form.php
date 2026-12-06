<?php
$isEdit = $user !== null;
$action = $isEdit ? '/users/' . (int) $user['user_id'] : '/users';
$activeValue = old('is_active', $isEdit ? (int) $user['is_active'] : 1);
?>
<?php \App\Core\View::partial('partials/page-header', [
    'pageTitle' => $pageTitle,
    'pageSubtitle' => $pageSubtitle,
    'pageActions' => '<a href="/users" class="btn btn-ghost"><i class="bi bi-arrow-left"></i> Back</a>',
]); ?>

<div class="row g-4">
    <div class="col-lg-8">
        <section class="panel"><div class="panel-body">
            <form method="post" action="<?= e($action) ?>" novalidate>
                <?= csrf_field() ?>
                <div class="form-section">
                    <div class="form-section-title"><i class="bi bi-person-badge"></i> Account identity</div>
                    <div class="form-grid">
                        <div class="col-span-6">
                            <label class="form-label" for="full_name">Full name</label>
                            <input type="text" class="form-control <?= has_error('full_name') ? 'is-invalid' : '' ?>" id="full_name" name="full_name" value="<?= e(old('full_name', $user['full_name'] ?? '')) ?>" maxlength="120" required>
                            <?php if (has_error('full_name')): ?><div class="field-error"><?= e(error('full_name')) ?></div><?php endif; ?>
                        </div>
                        <div class="col-span-6">
                            <label class="form-label" for="username">Username</label>
                            <input type="text" class="form-control <?= has_error('username') ? 'is-invalid' : '' ?>" id="username" name="username" value="<?= e(old('username', $user['username'] ?? '')) ?>" maxlength="60" required>
                            <?php if (has_error('username')): ?><div class="field-error"><?= e(error('username')) ?></div><?php endif; ?>
                        </div>
                        <div class="col-span-8">
                            <label class="form-label" for="email">Email</label>
                            <input type="email" class="form-control <?= has_error('email') ? 'is-invalid' : '' ?>" id="email" name="email" value="<?= e(old('email', $user['email'] ?? '')) ?>" maxlength="150" required>
                            <?php if (has_error('email')): ?><div class="field-error"><?= e(error('email')) ?></div><?php endif; ?>
                        </div>
                        <div class="col-span-4">
                            <label class="form-label" for="role">Role</label>
                            <select class="form-select <?= has_error('role') ? 'is-invalid' : '' ?>" id="role" name="role">
                                <?php foreach ($roles as $role): ?>
                                    <option value="<?= e($role) ?>"<?= selected($role, old('role', $user['role'] ?? 'VIEWER')) ?>><?= e(role_label($role)) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (has_error('role')): ?><div class="field-error"><?= e(error('role')) ?></div><?php endif; ?>
                        </div>
                        <?php if (!$isEdit): ?>
                            <div class="col-span-6">
                                <label class="form-label" for="password">Initial password</label>
                                <input type="password" class="form-control <?= has_error('password') ? 'is-invalid' : '' ?>" id="password" name="password" minlength="8" autocomplete="new-password" required>
                                <?php if (has_error('password')): ?><div class="field-error"><?= e(error('password')) ?></div><?php endif; ?>
                            </div>
                            <div class="col-span-6">
                                <label class="form-label" for="password_confirmation">Confirm password</label>
                                <input type="password" class="form-control <?= has_error('password_confirmation') ? 'is-invalid' : '' ?>" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
                                <?php if (has_error('password_confirmation')): ?><div class="field-error"><?= e(error('password_confirmation')) ?></div><?php endif; ?>
                            </div>
                        <?php endif; ?>
                        <div class="col-span-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"<?= checked($activeValue) ?>>
                                <label class="form-check-label" for="is_active">Account is active and can sign in</label>
                                <?php if (has_error('is_active')): ?><div class="field-error"><?= e(error('is_active')) ?></div><?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="form-actions">
                    <a href="/users" class="btn btn-ghost">Cancel</a>
                    <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> <?= $isEdit ? 'Save user' : 'Create user' ?></button>
                </div>
            </form>
        </div></section>
    </div>

    <div class="col-lg-4">
        <section class="panel">
            <div class="panel-header"><div class="panel-heading"><h2 class="panel-title">Role guide</h2></div></div>
            <div class="panel-body">
                <div class="section-title"><i class="bi bi-shield-lock"></i> Access levels</div>
                <p><strong class="text-accent">Administrator</strong> — full system access including users.</p>
                <p><strong class="text-accent">Manager</strong> — planning, assets, alerts, work orders and reports.</p>
                <p><strong class="text-accent">Technician</strong> — assigned execution and activity recording.</p>
                <p class="mb-0"><strong class="text-accent">Viewer</strong> — read-only dashboards and reports.</p>
                <?php if ($isEdit && (int) $user['user_id'] === current_user_id()): ?>
                    <div class="context-banner mt-3 mb-0"><i class="bi bi-info-circle"></i><span>You cannot deactivate your own account.</span></div>
                <?php endif; ?>
            </div>
        </section>

        <?php if ($isEdit): ?>
            <section class="panel">
                <div class="panel-header"><div class="panel-heading"><h2 class="panel-title">Reset password</h2><p class="panel-subtitle">Set a new password for this user</p></div></div>
                <div class="panel-body">
                    <form method="post" action="/users/<?= (int) $user['user_id'] ?>/password" novalidate>
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label" for="reset_password">New password</label>
                            <input type="password" class="form-control <?= has_error('password') ? 'is-invalid' : '' ?>" id="reset_password" name="password" minlength="8" autocomplete="new-password" required>
                            <?php if (has_error('password')): ?><div class="field-error"><?= e(error('password')) ?></div><?php endif; ?>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="reset_password_confirmation">Confirm password</label>
                            <input type="password" class="form-control" id="reset_password_confirmation" name="password_confirmation" autocomplete="new-password" required>
                        </div>
                        <button class="btn btn-warning-soft w-100" type="submit"><i class="bi bi-key"></i> Reset password</button>
                    </form>
                </div>
            </section>
        <?php endif; ?>
    </div>
</div>
