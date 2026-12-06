<?php
$canManage = has_role('ADMIN', 'MANAGER');
$pageActions = $canManage ? '<a href="/plants/create" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Add plant</a>' : '';
?>
<?php \App\Core\View::partial('partials/page-header', ['pageTitle' => $pageTitle, 'pageSubtitle' => $pageSubtitle, 'pageActions' => $pageActions]); ?>

<form class="filter-card" method="get" action="/plants">
    <div class="filter-bar">
        <div class="filter-grid">
            <div class="filter-search">
                <label class="form-label visually-hidden" for="plantSearch">Search plants</label>
                <div class="search-shell">
                    <i class="bi bi-search"></i>
                    <input id="plantSearch" type="search" class="form-control" name="search" value="<?= e($search) ?>" placeholder="Search plant, location or contact">
                </div>
            </div>
            <div class="filter-actions">
                <button class="btn btn-soft" type="submit"><i class="bi bi-funnel"></i> Filter</button>
                <?php if ($search !== ''): ?><a href="/plants" class="btn btn-ghost"><i class="bi bi-x-lg"></i></a><?php endif; ?>
            </div>
        </div>
    </div>
</form>

<section class="panel table-shell">
    <div class="panel-header">
        <div class="panel-heading">
            <h2 class="panel-title">Industrial sites</h2>
            <p class="panel-subtitle"><?= (int) ($pagination['total'] ?? 0) ?> plant<?= (int) ($pagination['total'] ?? 0) === 1 ? '' : 's' ?> registered</p>
        </div>
    </div>
    <?php if ($plants === []): ?>
        <?php \App\Core\View::partial('partials/empty-state', [
            'icon' => 'bi-buildings',
            'title' => 'No plants found',
            'message' => $search !== '' ? 'No plants match your search.' : 'Create your first plant to begin registering machines.',
            'action' => $canManage ? '<a href="/plants/create" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Add plant</a>' : '',
        ]); ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                <tr>
                    <th>Plant</th>
                    <th>Location</th>
                    <th>Contact</th>
                    <th>Machines</th>
                    <th>Created</th>
                    <?php if ($canManage): ?><th class="text-end">Actions</th><?php endif; ?>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($plants as $plant): ?>
                    <tr>
                        <td>
                            <div class="cell-main">
                                <strong><?= e($plant['plant_name']) ?></strong>
                                <small>PLT-<?= str_pad((string) $plant['plant_id'], 3, '0', STR_PAD_LEFT) ?></small>
                            </div>
                        </td>
                        <td><?= e($plant['location']) ?></td>
                        <td><?= e($plant['contact_no'] ?: '—') ?></td>
                        <td><span class="badge-soft"><?= (int) $plant['machine_count'] ?></span></td>
                        <td class="text-nowrap"><?= e(format_date($plant['created_at'])) ?></td>
                        <?php if ($canManage): ?>
                            <td class="cell-actions">
                                <a href="/plants/<?= (int) $plant['plant_id'] ?>/edit" class="btn btn-ghost btn-sm btn-icon" title="Edit"><i class="bi bi-pencil"></i></a>
                                <form method="post" action="/plants/<?= (int) $plant['plant_id'] ?>/delete" class="d-inline" data-confirm="Delete this plant? This cannot be undone.">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-danger-soft btn-sm btn-icon" title="Delete"><i class="bi bi-trash3"></i></button>
                                </form>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php \App\Core\View::partial('partials/pagination', ['pagination' => $pagination]); ?>
    <?php endif; ?>
</section>
