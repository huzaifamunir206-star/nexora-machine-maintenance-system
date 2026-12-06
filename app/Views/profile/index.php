<?php
$user = $authUser;
?>
<?php \App\Core\View::partial('partials/page-header', [
    'pageTitle' => $pageTitle,
    'pageSubtitle' => $pageSubtitle,
    'pageActions' => '<a href="/notifications" class="btn btn-ghost"><i class="bi bi-bell"></i> Notifications</a>',
]); ?>

<div class="detail-grid">
    <div class="dashboard-col">
        <section class="panel">
            <div class="panel-header"><div class="panel-heading"><h2 class="panel-title">Account identity</h2><p class="panel-subtitle">Your authenticated profile</p></div></div>
            <div class="panel-body">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <span class="avatar avatar-lg"><?= e(initials($user['full_name'])) ?></span>
                    <div>
                        <h3 class="mb-1" style="font-size:1.15rem;"><?= e($user['full_name']) ?></h3>
                        <span class="chip <?= e(role_class($user['role'])) ?>"><?= e(role_label($user['role'])) ?></span>
                    </div>
                </div>
                <dl class="detail-list mb-0">
                    <div class="detail-item"><dt>Username</dt><dd><?= e($user['username']) ?></dd></div>
                    <div class="detail-item"><dt>Email</dt><dd><?= e($user['email']) ?></dd></div>
                    <div class="detail-item"><dt>Account created</dt><dd><?= e(format_date($user['created_at'])) ?></dd></div>
                    <div class="detail-item"><dt>Status</dt><dd><span class="chip chip-success">Active</span></dd></div>
                </dl>
            </div>
        </section>

        <section class="panel">
            <div class="panel-header"><div class="panel-heading"><h2 class="panel-title">Change password</h2><p class="panel-subtitle">Update your sign-in credentials</p></div></div>
            <div class="panel-body">
                <form method="post" action="/profile/password" novalidate>
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label" for="current_password">Current password</label>
                        <input type="password" class="form-control <?= has_error('current_password') ? 'is-invalid' : '' ?>" id="current_password" name="current_password" autocomplete="current-password" required>
                        <?php if (has_error('current_password')): ?><div class="field-error"><?= e(error('current_password')) ?></div><?php endif; ?>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="new_password">New password</label>
                            <input type="password" class="form-control <?= has_error('new_password') ? 'is-invalid' : '' ?>" id="new_password" name="new_password" autocomplete="new-password" minlength="8" required>
                            <?php if (has_error('new_password')): ?><div class="field-error"><?= e(error('new_password')) ?></div><?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="new_password_confirmation">Confirm new password</label>
                            <input type="password" class="form-control <?= has_error('new_password_confirmation') ? 'is-invalid' : '' ?>" id="new_password_confirmation" name="new_password_confirmation" autocomplete="new-password" required>
                            <?php if (has_error('new_password_confirmation')): ?><div class="field-error"><?= e(error('new_password_confirmation')) ?></div><?php endif; ?>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button class="btn btn-primary" type="submit"><i class="bi bi-shield-lock"></i> Update password</button>
                    </div>
                </form>
            </div>
        </section>
    </div>

    <div class="dashboard-col">
        <section class="panel">
            <div class="panel-header"><div class="panel-heading"><h2 class="panel-title">Access summary</h2></div></div>
            <div class="panel-body">
                <p>Your role controls which parts of the maintenance workflow you can change.</p>
                <div class="divider"></div>
                <div class="section-title"><i class="bi bi-person-check"></i> <?= e(role_label($user['role'])) ?></div>
                <p class="mb-0">
                    <?php if ($user['role'] === 'ADMIN'): ?>
                        Full administrative access including user accounts, master data, alerts, work orders and reports.
                    <?php elseif ($user['role'] === 'MANAGER'): ?>
                        Maintenance planning and execution control across plants, schedules, alerts, work orders and reports.
                    <?php elseif ($user['role'] === 'TECHNICIAN'): ?>
                        Assigned work-order execution, activity recording, completion and maintenance history.
                    <?php else: ?>
                        Read-only access to maintenance information and reports.
                    <?php endif; ?>
                </p>
            </div>
        </section>
        <section class="panel">
            <div class="panel-body">
                <div class="section-title"><i class="bi bi-shield-check"></i> Security</div>
                <p class="mb-2">Passwords are hashed with PHP <code>password_hash()</code>. Session identifiers are regenerated on sign-in.</p>
                <p class="mb-0">Use at least 8 characters and avoid reusing a password from another system.</p>
            </div>
        </section>
    </div>
</div>
