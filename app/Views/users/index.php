<?php
$pageActions = '<a href="/users/create" class="btn btn-primary"><i class="bi bi-person-plus"></i> Create user</a>';
?>
<?php \App\Core\View::partial('partials/page-header', ['pageTitle' => $pageTitle, 'pageSubtitle' => $pageSubtitle, 'pageActions' => $pageActions]); ?>

<form class="filter-card" method="get" action="/users">
    <div class="filter-bar">
        <div class="filter-grid">
            <div class="filter-search">
                <label class="form-label visually-hidden" for="userSearch">Search users</label>
                <div class="search-shell">
                    <i class="bi bi-search"></i>
                    <input id="userSearch" type="search" class="form-control" name="search" value="<?= e($search) ?>" placeholder="Search name, username or email">
                </div>
            </div>
            <div class="filter-actions">
                <button class="btn btn-soft" type="submit"><i class="bi bi-funnel"></i> Filter</button>
                <?php if ($search !== ''): ?><a href="/users" class="btn btn-ghost"><i class="bi bi-x-lg"></i></a><?php endif; ?>
            </div>
        </div>
    </div>
</form>

<section class="panel table-shell">
    <div class="panel-header">
        <div class="panel-heading">
            <h2 class="panel-title">Access directory</h2>
            <p class="panel-subtitle"><?= (int) ($pagination['total'] ?? 0) ?> account<?= (int) ($pagination['total'] ?? 0) === 1 ? '' : 's' ?></p>
        </div>
    </div>
    <?php if ($users === []): ?>
        <?php \App\Core\View::partial('partials/empty-state', [
            'icon' => 'bi-people',
            'title' => 'No user accounts found',
            'message' => 'Create an account to give a team member access.',
            'action' => '<a href="/users/create" class="btn btn-primary btn-sm"><i class="bi bi-person-plus"></i> Create user</a>',
        ]); ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead><tr><th>User</th><th>Username</th><th>Role</th><th>Status</th><th>Created</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar"><?= e(initials($user['full_name'])) ?></span>
                                <div class="cell-main">
                                    <strong><?= e($user['full_name']) ?><?= (int) $user['user_id'] === current_user_id() ? ' <span class="badge-soft ms-1">You</span>' : '' ?></strong>
                                    <small><?= e($user['email']) ?></small>
                                </div>
                            </div>
                        </td>
                        <td><?= e($user['username']) ?></td>
                        <td><span class="chip <?= e(role_class($user['role'])) ?>"><?= e(role_label($user['role'])) ?></span></td>
                        <td><?= (int) $user['is_active'] === 1 ? '<span class="chip chip-success">Active</span>' : '<span class="chip chip-muted">Inactive</span>' ?></td>
                        <td><?= e(format_date($user['created_at'])) ?></td>
                        <td class="text-end">
                            <a href="/users/<?= (int) $user['user_id'] ?>/edit" class="btn btn-ghost btn-sm btn-icon" title="Edit user"><i class="bi bi-pencil"></i></a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php \App\Core\View::partial('partials/pagination', ['pagination' => $pagination]); ?>
    <?php endif; ?>
</section>
