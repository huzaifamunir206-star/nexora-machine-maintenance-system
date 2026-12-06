<?php
$canManage = has_role('ADMIN', 'MANAGER');
$pageActions = '';
if ($canManage) {
    $pageActions .= '<form method="post" action="/alerts/scan" class="d-inline">' . csrf_field() . '<button class="btn btn-ghost" type="submit"><i class="bi bi-arrow-repeat"></i> Run alert scan</button></form>';
    $pageActions .= '<a href="/alerts/create" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Manual alert</a>';
}
?>
<?php \App\Core\View::partial('partials/page-header', ['pageTitle' => $pageTitle, 'pageSubtitle' => $pageSubtitle, 'pageActions' => $pageActions]); ?>

<div class="metric-strip mb-4">
    <div><span>Open alerts</span><strong><?= (int) $stats['open'] ?></strong></div>
    <div><span>Awaiting acknowledgement</span><strong class="text-amber"><?= (int) $stats['unacknowledged'] ?></strong></div>
    <div><span>Critical</span><strong class="text-danger-soft"><?= (int) $stats['critical'] ?></strong></div>
    <div><span>High priority</span><strong><?= (int) $stats['high'] ?></strong></div>
</div>

<form class="filter-card" method="get" action="/alerts">
    <div class="filter-bar">
        <div class="filter-grid">
            <div class="filter-search">
                <label class="form-label visually-hidden" for="alertSearch">Search alerts</label>
                <div class="search-shell">
                    <i class="bi bi-search"></i>
                    <input id="alertSearch" type="search" class="form-control" name="search" value="<?= e($filters['search'] ?? '') ?>" placeholder="Search alert, machine or serial">
                </div>
            </div>
            <div class="filter-item">
                <label class="form-label" for="alertStatus">Status</label>
                <select class="form-select" id="alertStatus" name="status">
                    <option value="OPEN_ALL"<?= selected('OPEN_ALL', $filters['status'] ?? '') ?>>Open + in progress</option>
                    <?php foreach (['OPEN', 'ACKNOWLEDGED', 'IN_PROGRESS', 'RESOLVED', 'DISMISSED'] as $status): ?>
                        <option value="<?= e($status) ?>"<?= selected($status, $filters['status'] ?? '') ?>><?= e(labelize($status)) ?></option>
                    <?php endforeach; ?>
                    <option value="ALL"<?= selected('', $filters['status'] ?? '') ?>>All alerts</option>
                </select>
            </div>
            <div class="filter-item">
                <label class="form-label" for="alertPriority">Priority</label>
                <select class="form-select" id="alertPriority" name="priority">
                    <option value="">All priorities</option>
                    <?php foreach (['CRITICAL', 'HIGH', 'MEDIUM', 'LOW'] as $priority): ?>
                        <option value="<?= e($priority) ?>"<?= selected($priority, $filters['priority'] ?? '') ?>><?= e(priority_label($priority)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-item">
                <label class="form-label" for="alertType">Type</label>
                <select class="form-select" id="alertType" name="type">
                    <option value="">All types</option>
                    <?php foreach (['UPCOMING_MAINTENANCE', 'MAINTENANCE_DUE', 'OVERDUE_MAINTENANCE', 'MANUAL'] as $type): ?>
                        <option value="<?= e($type) ?>"<?= selected($type, $filters['type'] ?? '') ?>><?= e(alert_type_label($type)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-item">
                <label class="form-label" for="alertMachine">Machine</label>
                <select class="form-select" id="alertMachine" name="machine_id">
                    <option value="">All machines</option>
                    <?php foreach ($machines as $machine): ?>
                        <option value="<?= (int) $machine['machine_id'] ?>"<?= selected($machine['machine_id'], $filters['machine_id'] ?? '') ?>><?= e($machine['machine_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-item">
                <label class="form-label" for="alertPlant">Plant</label>
                <select class="form-select" id="alertPlant" name="plant_id">
                    <option value="">All plants</option>
                    <?php foreach ($plants as $plant): ?>
                        <option value="<?= (int) $plant['plant_id'] ?>"<?= selected($plant['plant_id'], $filters['plant_id'] ?? '') ?>><?= e($plant['plant_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-item">
                <label class="form-label" for="alertFrom">From</label>
                <input type="date" class="form-control" id="alertFrom" name="date_from" value="<?= e($filters['date_from'] ?? '') ?>">
            </div>
            <div class="filter-item">
                <label class="form-label" for="alertTo">To</label>
                <input type="date" class="form-control" id="alertTo" name="date_to" value="<?= e($filters['date_to'] ?? '') ?>">
            </div>
            <div class="filter-actions">
                <button class="btn btn-soft" type="submit"><i class="bi bi-funnel"></i> Filter</button>
                <a href="/alerts" class="btn btn-ghost"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </div>
    </div>
</form>

<section class="panel table-shell">
    <div class="panel-header">
        <div class="panel-heading">
            <h2 class="panel-title">Alert queue</h2>
            <p class="panel-subtitle"><?= (int) ($pagination['total'] ?? 0) ?> alert<?= (int) ($pagination['total'] ?? 0) === 1 ? '' : 's' ?> in the current view</p>
        </div>
    </div>
    <?php if ($alerts === []): ?>
        <?php \App\Core\View::partial('partials/empty-state', [
            'icon' => 'bi-shield-check',
            'title' => 'No alerts found',
            'message' => 'No alerts match this view. Automatic alerts appear after a schedule enters its reminder window.',
            'action' => $canManage ? '<a href="/alerts/scan" class="btn btn-soft btn-sm">Run an alert scan</a>' : '',
        ]); ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                <tr>
                    <th>Alert</th>
                    <th>Machine / plant</th>
                    <th>Type</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Due</th>
                    <th>Generated</th>
                    <th class="text-end">Open</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($alerts as $alert): ?>
                    <tr>
                        <td>
                            <div class="cell-main">
                                <strong><?= e($alert['title']) ?></strong>
                                <small><?= e(record_no('ALR', (int) $alert['alert_id'])) ?><?= $alert['linked_work_order_id'] ? ' · ' . e(record_no('WO', (int) $alert['linked_work_order_id'])) : '' ?></small>
                            </div>
                        </td>
                        <td>
                            <div class="cell-main">
                                <strong><?= e($alert['machine_name']) ?></strong>
                                <small><?= e($alert['plant_name']) ?></small>
                            </div>
                        </td>
                        <td><span class="chip <?= e(alert_type_class($alert['alert_type'])) ?>"><?= e(alert_type_label($alert['alert_type'])) ?></span></td>
                        <td><span class="chip <?= e(priority_class($alert['priority'])) ?>"><?= e(priority_label($alert['priority'])) ?></span></td>
                        <td><span class="chip <?= e(status_class($alert['alert_status'])) ?>"><?= e(labelize($alert['alert_status'])) ?></span></td>
                        <td class="text-nowrap <?= is_overdue($alert['due_date']) ? 'text-danger-soft' : '' ?>"><?= e(format_date($alert['due_date'], '—')) ?></td>
                        <td class="text-nowrap"><?= e(time_ago($alert['generated_at'])) ?></td>
                        <td class="text-end"><a href="/alerts/<?= (int) $alert['alert_id'] ?>" class="btn btn-ghost btn-sm btn-icon"><i class="bi bi-arrow-right"></i></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php \App\Core\View::partial('partials/pagination', ['pagination' => $pagination]); ?>
    <?php endif; ?>
</section>
