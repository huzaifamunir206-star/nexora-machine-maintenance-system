<?php
$canManage = has_role('ADMIN', 'MANAGER');
$pageActions = $canManage ? '<a href="/work-orders/create" class="btn btn-primary"><i class="bi bi-plus-lg"></i> New work order</a>' : '';
?>
<?php \App\Core\View::partial('partials/page-header', ['pageTitle' => $pageTitle, 'pageSubtitle' => $pageSubtitle, 'pageActions' => $pageActions]); ?>

<div class="metric-strip mb-4">
    <div><span>Active work orders</span><strong><?= (int) $stats['active'] ?></strong></div>
    <div><span>In progress</span><strong class="text-accent"><?= (int) $stats['in_progress'] ?></strong></div>
    <div><span>Unassigned</span><strong class="text-amber"><?= (int) $stats['unassigned'] ?></strong></div>
    <div><span>Past scheduled start</span><strong class="text-danger-soft"><?= (int) $stats['overdue'] ?></strong></div>
</div>

<form class="filter-card" method="get" action="/work-orders">
    <div class="filter-bar">
        <div class="filter-grid">
            <div class="filter-search">
                <label class="form-label visually-hidden" for="woSearch">Search work orders</label>
                <div class="search-shell">
                    <i class="bi bi-search"></i>
                    <input id="woSearch" type="search" class="form-control" name="search" value="<?= e($filters['search'] ?? '') ?>" placeholder="Search work order, machine or technician">
                </div>
            </div>
            <div class="filter-item">
                <label class="form-label" for="woStatus">Status</label>
                <select class="form-select" id="woStatus" name="status">
                    <option value="ACTIVE_ALL"<?= selected('ACTIVE_ALL', $filters['status'] ?? '') ?>>Active</option>
                    <?php foreach (['OPEN', 'ASSIGNED', 'IN_PROGRESS', 'ON_HOLD', 'COMPLETED', 'CANCELLED'] as $status): ?>
                        <option value="<?= e($status) ?>"<?= selected($status, $filters['status'] ?? '') ?>><?= e(labelize($status)) ?></option>
                    <?php endforeach; ?>
                    <option value="ALL"<?= selected('', $filters['status'] ?? '') ?>>All work orders</option>
                </select>
            </div>
            <div class="filter-item">
                <label class="form-label" for="woPriority">Priority</label>
                <select class="form-select" id="woPriority" name="priority">
                    <option value="">All priorities</option>
                    <?php foreach (['CRITICAL', 'HIGH', 'MEDIUM', 'LOW'] as $priority): ?>
                        <option value="<?= e($priority) ?>"<?= selected($priority, $filters['priority'] ?? '') ?>><?= e(priority_label($priority)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if (!has_role('TECHNICIAN')): ?>
                <div class="filter-item">
                    <label class="form-label" for="woTechnician">Technician</label>
                    <select class="form-select" id="woTechnician" name="technician_id">
                        <option value="">All technicians</option>
                        <?php foreach ($technicians as $technician): ?>
                            <option value="<?= (int) $technician['user_id'] ?>"<?= selected($technician['user_id'], $filters['technician_id'] ?? '') ?>><?= e($technician['full_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            <div class="filter-item">
                <label class="form-label" for="woMachine">Machine</label>
                <select class="form-select" id="woMachine" name="machine_id">
                    <option value="">All machines</option>
                    <?php foreach ($machines as $machine): ?>
                        <option value="<?= (int) $machine['machine_id'] ?>"<?= selected($machine['machine_id'], $filters['machine_id'] ?? '') ?>><?= e($machine['machine_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-item">
                <label class="form-label" for="woPlant">Plant</label>
                <select class="form-select" id="woPlant" name="plant_id">
                    <option value="">All plants</option>
                    <?php foreach ($plants as $plant): ?>
                        <option value="<?= (int) $plant['plant_id'] ?>"<?= selected($plant['plant_id'], $filters['plant_id'] ?? '') ?>><?= e($plant['plant_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-item">
                <label class="form-label" for="woType">Type</label>
                <select class="form-select" id="woType" name="maintenance_type_id">
                    <option value="">All types</option>
                    <?php foreach ($types as $type): ?>
                        <option value="<?= (int) $type['maintenance_type_id'] ?>"<?= selected($type['maintenance_type_id'], $filters['maintenance_type_id'] ?? '') ?>><?= e($type['type_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-item">
                <label class="form-label" for="woFrom">From</label>
                <input type="date" class="form-control" id="woFrom" name="date_from" value="<?= e($filters['date_from'] ?? '') ?>">
            </div>
            <div class="filter-item">
                <label class="form-label" for="woTo">To</label>
                <input type="date" class="form-control" id="woTo" name="date_to" value="<?= e($filters['date_to'] ?? '') ?>">
            </div>
            <div class="filter-actions">
                <button class="btn btn-soft" type="submit"><i class="bi bi-funnel"></i> Filter</button>
                <a href="/work-orders" class="btn btn-ghost"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </div>
    </div>
</form>

<section class="panel table-shell">
    <div class="panel-header">
        <div class="panel-heading">
            <h2 class="panel-title">Execution queue</h2>
            <p class="panel-subtitle"><?= (int) ($pagination['total'] ?? 0) ?> work order<?= (int) ($pagination['total'] ?? 0) === 1 ? '' : 's' ?> in the current view</p>
        </div>
    </div>
    <?php if ($workOrders === []): ?>
        <?php \App\Core\View::partial('partials/empty-state', [
            'icon' => 'bi-clipboard2-check',
            'title' => 'No work orders found',
            'message' => 'Create a work order from an alert, a schedule, or directly from this page.',
            'action' => $canManage ? '<a href="/work-orders/create" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> New work order</a>' : '',
        ]); ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                <tr>
                    <th>Work order</th>
                    <th>Machine / plant</th>
                    <th>Type</th>
                    <th>Technician</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Scheduled</th>
                    <th class="text-end">Open</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($workOrders as $order): ?>
                    <tr>
                        <td>
                            <div class="cell-main">
                                <strong><?= e($order['title']) ?></strong>
                                <small><?= e(record_no('WO', (int) $order['work_order_id'])) ?><?= $order['schedule_name'] ? ' · ' . e($order['schedule_name']) : '' ?></small>
                            </div>
                        </td>
                        <td>
                            <div class="cell-main">
                                <strong><?= e($order['machine_name']) ?></strong>
                                <small><?= e($order['plant_name']) ?></small>
                            </div>
                        </td>
                        <td><?= e($order['maintenance_type']) ?></td>
                        <td><?= e($order['technician_name'] ?: 'Unassigned') ?></td>
                        <td><span class="chip <?= e(priority_class($order['priority'])) ?>"><?= e(priority_label($order['priority'])) ?></span></td>
                        <td><span class="chip <?= e(status_class($order['work_status'])) ?>"><?= e(labelize($order['work_status'])) ?></span></td>
                        <td class="text-nowrap"><?= e(format_datetime($order['scheduled_start'], 'Not set')) ?></td>
                        <td class="text-end"><a href="/work-orders/<?= (int) $order['work_order_id'] ?>" class="btn btn-ghost btn-sm btn-icon"><i class="bi bi-arrow-right"></i></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php \App\Core\View::partial('partials/pagination', ['pagination' => $pagination]); ?>
    <?php endif; ?>
</section>
