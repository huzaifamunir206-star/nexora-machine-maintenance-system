<?php
$canManage = has_role('ADMIN', 'MANAGER');
$pageActions = $canManage ? '<a href="/machines/create" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Add machine</a>' : '';
?>
<?php \App\Core\View::partial('partials/page-header', ['pageTitle' => $pageTitle, 'pageSubtitle' => $pageSubtitle, 'pageActions' => $pageActions]); ?>

<form class="filter-card" method="get" action="/machines">
    <div class="filter-bar">
        <div class="filter-grid">
            <div class="filter-search">
                <label class="form-label visually-hidden" for="machineSearch">Search machines</label>
                <div class="search-shell">
                    <i class="bi bi-search"></i>
                    <input id="machineSearch" type="search" class="form-control" name="search" value="<?= e($filters['search'] ?? '') ?>" placeholder="Search machine name or serial number">
                </div>
            </div>
            <div class="filter-item">
                <label class="form-label" for="machinePlant">Plant</label>
                <select class="form-select" id="machinePlant" name="plant_id">
                    <option value="">All plants</option>
                    <?php foreach ($plants as $plant): ?>
                        <option value="<?= (int) $plant['plant_id'] ?>"<?= selected($plant['plant_id'], $filters['plant_id'] ?? '') ?>><?= e($plant['plant_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-item">
                <label class="form-label" for="machineType">Type</label>
                <select class="form-select" id="machineType" name="machine_type_id">
                    <option value="">All types</option>
                    <?php foreach ($types as $type): ?>
                        <option value="<?= (int) $type['machine_type_id'] ?>"<?= selected($type['machine_type_id'], $filters['machine_type_id'] ?? '') ?>><?= e($type['type_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-item">
                <label class="form-label" for="machineStatus">Status</label>
                <select class="form-select" id="machineStatus" name="status">
                    <option value="">All statuses</option>
                    <?php foreach (['OPERATIONAL', 'MAINTENANCE', 'OUT_OF_SERVICE', 'RETIRED'] as $status): ?>
                        <option value="<?= e($status) ?>"<?= selected($status, $filters['status'] ?? '') ?>><?= e(labelize($status)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-actions">
                <button class="btn btn-soft" type="submit"><i class="bi bi-funnel"></i> Filter</button>
                <a href="/machines" class="btn btn-ghost"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </div>
    </div>
</form>

<section class="panel table-shell">
    <div class="panel-header">
        <div class="panel-heading">
            <h2 class="panel-title">Asset register</h2>
            <p class="panel-subtitle"><?= (int) ($pagination['total'] ?? 0) ?> machine<?= (int) ($pagination['total'] ?? 0) === 1 ? '' : 's' ?> in scope</p>
        </div>
    </div>
    <?php if ($machines === []): ?>
        <?php \App\Core\View::partial('partials/empty-state', [
            'icon' => 'bi-cpu',
            'title' => 'No machines found',
            'message' => 'Adjust the filters or register a machine to start tracking maintenance.',
            'action' => $canManage ? '<a href="/machines/create" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Add machine</a>' : '',
        ]); ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                <tr>
                    <th>Machine</th>
                    <th>Plant</th>
                    <th>Type</th>
                    <th>Status</th>
                    <th>Alerts</th>
                    <th>Work orders</th>
                    <th>Next due</th>
                    <th class="text-end">Open</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($machines as $machine): ?>
                    <tr>
                        <td>
                            <div class="cell-main">
                                <strong><?= e($machine['machine_name']) ?></strong>
                                <small><?= e($machine['serial_no']) ?></small>
                            </div>
                        </td>
                        <td><?= e($machine['plant_name']) ?></td>
                        <td><?= e($machine['machine_type']) ?></td>
                        <td><span class="chip <?= e(status_class($machine['machine_status'])) ?>"><?= e(labelize($machine['machine_status'])) ?></span></td>
                        <td><span class="badge-soft <?= (int) $machine['active_alert_count'] > 0 ? 'text-danger-soft' : '' ?>"><?= (int) $machine['active_alert_count'] ?></span></td>
                        <td><span class="badge-soft"><?= (int) $machine['active_work_order_count'] ?></span></td>
                        <td class="text-nowrap <?= is_overdue($machine['next_due_date']) ? 'text-danger-soft' : '' ?>"><?= e(format_date($machine['next_due_date'], '—')) ?></td>
                        <td class="text-end"><a href="/machines/<?= (int) $machine['machine_id'] ?>" class="btn btn-ghost btn-sm btn-icon" aria-label="Open machine"><i class="bi bi-arrow-right"></i></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php \App\Core\View::partial('partials/pagination', ['pagination' => $pagination]); ?>
    <?php endif; ?>
</section>
