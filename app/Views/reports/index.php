<?php
$exportQuery = http_build_query(array_filter($filters, static fn ($value) => $value !== '' && $value !== null));
$pageActions = '<button type="button" class="btn btn-ghost" data-action="print"><i class="bi bi-printer"></i> Print</button>'
    . '<a href="/reports/export?' . e($exportQuery) . '" class="btn btn-primary"><i class="bi bi-download"></i> Export CSV</a>';
$overdueCount = count($overdueSchedules);
?>
<?php \App\Core\View::partial('partials/page-header', ['pageTitle' => $pageTitle, 'pageSubtitle' => $pageSubtitle, 'pageActions' => $pageActions]); ?>

<form class="filter-card" method="get" action="/reports">
    <div class="filter-bar">
        <div class="filter-grid">
            <div class="filter-item">
                <label class="form-label" for="reportFrom">From</label>
                <input type="date" class="form-control" id="reportFrom" name="date_from" value="<?= e($filters['date_from']) ?>">
            </div>
            <div class="filter-item">
                <label class="form-label" for="reportTo">To</label>
                <input type="date" class="form-control" id="reportTo" name="date_to" value="<?= e($filters['date_to']) ?>">
            </div>
            <div class="filter-item">
                <label class="form-label" for="reportPlant">Plant</label>
                <select class="form-select" id="reportPlant" name="plant_id">
                    <option value="">All plants</option>
                    <?php foreach ($plants as $plant): ?>
                        <option value="<?= (int) $plant['plant_id'] ?>"<?= selected($plant['plant_id'], $filters['plant_id'] ?? '') ?>><?= e($plant['plant_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-item">
                <label class="form-label" for="reportMachine">Machine</label>
                <select class="form-select" id="reportMachine" name="machine_id">
                    <option value="">All machines</option>
                    <?php foreach ($machines as $machine): ?>
                        <option value="<?= (int) $machine['machine_id'] ?>"<?= selected($machine['machine_id'], $filters['machine_id'] ?? '') ?>><?= e($machine['machine_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-item">
                <label class="form-label" for="reportType">Type</label>
                <select class="form-select" id="reportType" name="maintenance_type_id">
                    <option value="">All types</option>
                    <?php foreach ($types as $type): ?>
                        <option value="<?= (int) $type['maintenance_type_id'] ?>"<?= selected($type['maintenance_type_id'], $filters['maintenance_type_id'] ?? '') ?>><?= e($type['type_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-item">
                <label class="form-label" for="reportTechnician">Technician</label>
                <select class="form-select" id="reportTechnician" name="technician_id" <?= has_role('TECHNICIAN') ? 'disabled' : '' ?>>
                    <option value="">All technicians</option>
                    <?php foreach ($technicians as $technician): ?>
                        <option value="<?= (int) $technician['user_id'] ?>"<?= selected($technician['user_id'], $filters['technician_id'] ?? '') ?>><?= e($technician['full_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-item">
                <label class="form-label" for="reportStatus">Status</label>
                <select class="form-select" id="reportStatus" name="status">
                    <option value="">All statuses</option>
                    <?php foreach (['OPEN', 'ASSIGNED', 'IN_PROGRESS', 'ON_HOLD', 'COMPLETED', 'CANCELLED'] as $status): ?>
                        <option value="<?= e($status) ?>"<?= selected($status, $filters['status'] ?? '') ?>><?= e(labelize($status)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-actions">
                <button class="btn btn-soft" type="submit"><i class="bi bi-funnel"></i> Apply</button>
                <a href="/reports" class="btn btn-ghost"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </div>
    </div>
</form>

<div class="stat-grid">
    <article class="stat-card">
        <div class="stat-card-top"><span class="stat-label">Work orders</span><span class="stat-icon icon-info"><i class="bi bi-clipboard2-check"></i></span></div>
        <div class="stat-value"><?= (int) $summary['total_work_orders'] ?></div>
        <div class="stat-meta"><i class="bi bi-calendar-range"></i> Created in selected range</div>
    </article>
    <article class="stat-card">
        <div class="stat-card-top"><span class="stat-label">Completed</span><span class="stat-icon icon-success"><i class="bi bi-check2-circle"></i></span></div>
        <div class="stat-value"><?= (int) $summary['completed_work_orders'] ?></div>
        <div class="stat-meta"><i class="bi bi-percent"></i> <?= percent((int) $summary['completed_work_orders'], (int) $summary['total_work_orders']) ?> completion rate</div>
    </article>
    <article class="stat-card">
        <div class="stat-card-top"><span class="stat-label">Avg. completion</span><span class="stat-icon icon-amber"><i class="bi bi-stopwatch"></i></span></div>
        <div class="stat-value"><?= e(number_format((float) $summary['avg_completion_hours'], 1)) ?><small>h</small></div>
        <div class="stat-meta"><i class="bi bi-arrow-up-right"></i> Start to completion</div>
    </article>
    <article class="stat-card">
        <div class="stat-card-top"><span class="stat-label">Time recorded</span><span class="stat-icon icon-violet"><i class="bi bi-hourglass-split"></i></span></div>
        <div class="stat-value"><?= e(human_minutes($summary['activity_minutes'])) ?></div>
        <div class="stat-meta"><i class="bi bi-activity"></i> <?= (int) $summary['activity_count'] ?> activities</div>
    </article>
    <article class="stat-card">
        <div class="stat-card-top"><span class="stat-label">Active now</span><span class="stat-icon icon-info"><i class="bi bi-tools"></i></span></div>
        <div class="stat-value"><?= (int) $summary['active_work_orders'] ?></div>
        <div class="stat-meta"><i class="bi bi-exclamation-triangle"></i> <?= (int) $summary['critical_active'] ?> critical active</div>
    </article>
    <article class="stat-card">
        <div class="stat-card-top"><span class="stat-label">Overdue schedules</span><span class="stat-icon icon-danger"><i class="bi bi-clock-history"></i></span></div>
        <div class="stat-value"><?= $overdueCount ?></div>
        <div class="stat-meta"><i class="bi bi-calendar-x"></i> Past due and active</div>
    </article>
</div>

<div id="reportCharts" data-charts="<?= json_for_attr($charts) ?>"></div>
<div class="dashboard-grid">
    <div class="dashboard-col">
        <section class="panel chart-panel">
            <div class="panel-header"><div class="panel-heading"><h2 class="panel-title">Completion trend</h2><p class="panel-subtitle">Completed work orders by month</p></div></div>
            <div class="panel-body"><div class="chart-wrap"><canvas id="chartReportMonthly" role="img" aria-label="Monthly completion trend"></canvas></div></div>
        </section>
        <section class="panel chart-panel">
            <div class="panel-header"><div class="panel-heading"><h2 class="panel-title">Maintenance mix</h2><p class="panel-subtitle">Work orders by service category</p></div></div>
            <div class="panel-body"><div class="chart-wrap"><canvas id="chartReportTypes" role="img" aria-label="Work orders by maintenance type"></canvas></div></div>
        </section>
    </div>
    <div class="dashboard-col">
        <section class="panel chart-panel">
            <div class="panel-header"><div class="panel-heading"><h2 class="panel-title">Execution status</h2><p class="panel-subtitle">Work order distribution</p></div></div>
            <div class="panel-body"><div class="chart-wrap"><canvas id="chartReportStatus" role="img" aria-label="Work order status distribution"></canvas></div></div>
        </section>
        <div class="dashboard-grid" style="grid-template-columns:1fr 1fr; gap:14px; margin-bottom:0;">
            <section class="panel chart-panel">
                <div class="panel-header"><div class="panel-heading"><h2 class="panel-title">Priority</h2></div></div>
                <div class="panel-body"><div class="chart-wrap" style="height:210px;"><canvas id="chartReportPriority" role="img" aria-label="Work order priority distribution"></canvas></div></div>
            </section>
            <section class="panel chart-panel">
                <div class="panel-header"><div class="panel-heading"><h2 class="panel-title">Alert load</h2></div></div>
                <div class="panel-body"><div class="chart-wrap" style="height:210px;"><canvas id="chartReportAlerts" role="img" aria-label="Open alert priority distribution"></canvas></div></div>
            </section>
        </div>
    </div>
</div>

<section class="panel table-shell mb-4">
    <div class="panel-header"><div class="panel-heading"><h2 class="panel-title">Work order register</h2><p class="panel-subtitle">Latest 25 records in the selected range</p></div></div>
    <?php if ($workOrders === []): ?>
        <div class="table-empty">No work orders match the selected filters.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead><tr><th>Work order</th><th>Machine</th><th>Type</th><th>Technician</th><th>Status</th><th>Created</th><th>Completed</th><th>Activities</th><th>Time</th></tr></thead>
                <tbody>
                <?php foreach ($workOrders as $order): ?>
                    <tr>
                        <td><div class="cell-main"><strong><?= e($order['title']) ?></strong><small><?= e(record_no('WO', (int) $order['work_order_id'])) ?></small></div></td>
                        <td><div class="cell-main"><strong><?= e($order['machine_name']) ?></strong><small><?= e($order['plant_name']) ?></small></div></td>
                        <td><?= e($order['maintenance_type']) ?></td>
                        <td><?= e($order['technician_name'] ?: 'Unassigned') ?></td>
                        <td><span class="chip <?= e(status_class($order['work_status'])) ?>"><?= e(labelize($order['work_status'])) ?></span></td>
                        <td><?= e(format_date($order['created_at'])) ?></td>
                        <td><?= e(format_date($order['completed_at'], '—')) ?></td>
                        <td><?= (int) $order['activity_count'] ?></td>
                        <td><?= e(human_minutes($order['total_minutes'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<div class="row g-4 mb-4">
    <div class="col-xl-6">
        <section class="panel table-shell h-100">
            <div class="panel-header"><div class="panel-heading"><h2 class="panel-title">Technician workload</h2><p class="panel-subtitle">Orders and recorded time</p></div></div>
            <?php if ($technicianWorkload === []): ?>
                <div class="table-empty">No technician activity in this range.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead><tr><th>Technician</th><th>Total</th><th>Active</th><th>Completed</th><th>Time</th></tr></thead>
                        <tbody>
                        <?php foreach ($technicianWorkload as $technician): ?>
                            <tr>
                                <td><div class="cell-main"><strong><?= e($technician['full_name']) ?></strong></div></td>
                                <td><?= (int) $technician['total_orders'] ?></td>
                                <td><?= (int) $technician['active_orders'] ?></td>
                                <td><?= (int) $technician['completed_orders'] ?></td>
                                <td><?= e(human_minutes($technician['total_minutes'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>
    <div class="col-xl-6">
        <section class="panel table-shell h-100">
            <div class="panel-header"><div class="panel-heading"><h2 class="panel-title">Machine summary</h2><p class="panel-subtitle">Maintenance exposure by asset</p></div></div>
            <?php if ($machineSummary === []): ?>
                <div class="table-empty">No machine maintenance in this range.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead><tr><th>Machine</th><th>Total</th><th>Completed</th><th>Last service</th><th>Time</th></tr></thead>
                        <tbody>
                        <?php foreach ($machineSummary as $machine): ?>
                            <tr>
                                <td><div class="cell-main"><strong><?= e($machine['machine_name']) ?></strong><small><?= e($machine['plant_name']) ?></small></div></td>
                                <td><?= (int) $machine['total_orders'] ?></td>
                                <td><?= (int) $machine['completed_orders'] ?></td>
                                <td><?= e(format_date($machine['last_completed_at'], '—')) ?></td>
                                <td><?= e(human_minutes($machine['total_minutes'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>

<section class="panel table-shell">
    <div class="panel-header"><div class="panel-heading"><h2 class="panel-title">Overdue schedules</h2><p class="panel-subtitle">Active schedules past their next due date</p></div></div>
    <?php if ($overdueSchedules === []): ?>
        <div class="table-empty"><i class="bi bi-check2-circle text-success-soft me-2"></i>No overdue schedules in the selected scope.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead><tr><th>Schedule</th><th>Machine</th><th>Type</th><th>Next due</th><th>Overdue</th></tr></thead>
                <tbody>
                <?php foreach ($overdueSchedules as $schedule): ?>
                    <tr>
                        <td><div class="cell-main"><strong><?= e($schedule['schedule_name']) ?></strong><small><?= e(record_no('SCH', (int) $schedule['schedule_id'])) ?></small></div></td>
                        <td><div class="cell-main"><strong><?= e($schedule['machine_name']) ?></strong><small><?= e($schedule['plant_name']) ?></small></div></td>
                        <td><?= e($schedule['maintenance_type']) ?></td>
                        <td class="text-danger-soft"><?= e(format_date($schedule['next_due_date'])) ?></td>
                        <td><?= e(due_label($schedule['next_due_date'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
