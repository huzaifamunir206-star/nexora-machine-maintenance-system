<?php
$canManage = has_role('ADMIN', 'MANAGER');
$pageActions = $canManage ? '<a href="/maintenance-types/create" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Add maintenance type</a>' : '';
?>
<?php \App\Core\View::partial('partials/page-header', ['pageTitle' => $pageTitle, 'pageSubtitle' => $pageSubtitle, 'pageActions' => $pageActions]); ?>

<form class="filter-card" method="get" action="/maintenance-types">
    <div class="filter-bar">
        <div class="filter-grid">
            <div class="filter-search">
                <label class="form-label visually-hidden" for="maintenanceTypeSearch">Search maintenance types</label>
                <div class="search-shell">
                    <i class="bi bi-search"></i>
                    <input id="maintenanceTypeSearch" type="search" class="form-control" name="search" value="<?= e($search) ?>" placeholder="Search maintenance type">
                </div>
            </div>
            <div class="filter-actions">
                <button class="btn btn-soft" type="submit"><i class="bi bi-funnel"></i> Filter</button>
                <?php if ($search !== ''): ?><a href="/maintenance-types" class="btn btn-ghost"><i class="bi bi-x-lg"></i></a><?php endif; ?>
            </div>
        </div>
    </div>
</form>

<section class="panel table-shell">
    <div class="panel-header">
        <div class="panel-heading">
            <h2 class="panel-title">Service categories</h2>
            <p class="panel-subtitle"><?= (int) ($pagination['total'] ?? 0) ?> maintenance type<?= (int) ($pagination['total'] ?? 0) === 1 ? '' : 's' ?></p>
        </div>
    </div>
    <?php if ($types === []): ?>
        <?php \App\Core\View::partial('partials/empty-state', [
            'icon' => 'bi-sliders2',
            'title' => 'No maintenance types found',
            'message' => $search !== '' ? 'No types match your search.' : 'Create categories such as preventive, corrective or inspection.',
            'action' => $canManage ? '<a href="/maintenance-types/create" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Add type</a>' : '',
        ]); ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead><tr><th>Type</th><th>Description</th><th>Schedules</th><th>Work orders</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($types as $type): ?>
                    <tr>
                        <td><div class="cell-main"><strong><?= e($type['type_name']) ?></strong><small>MTY-<?= str_pad((string) $type['maintenance_type_id'], 3, '0', STR_PAD_LEFT) ?></small></div></td>
                        <td><?= e(truncate_text($type['description'] ?? '', 80) ?: '—') ?></td>
                        <td><span class="badge-soft"><?= (int) $type['schedule_count'] ?></span></td>
                        <td><span class="badge-soft"><?= (int) $type['work_order_count'] ?></span></td>
                        <td class="cell-actions">
                            <?php if ($canManage): ?>
                                <a href="/maintenance-types/<?= (int) $type['maintenance_type_id'] ?>/edit" class="btn btn-ghost btn-sm btn-icon" title="Edit"><i class="bi bi-pencil"></i></a>
                                <form method="post" action="/maintenance-types/<?= (int) $type['maintenance_type_id'] ?>/delete" class="d-inline" data-confirm="Delete this maintenance type?">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-danger-soft btn-sm btn-icon" title="Delete"><i class="bi bi-trash3"></i></button>
                                </form>
                            <?php else: ?>
                                <span class="text-muted-soft">Read only</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php \App\Core\View::partial('partials/pagination', ['pagination' => $pagination]); ?>
    <?php endif; ?>
</section>
