<?php
$stats = $stats ?? [];
$recentAlerts = $recentAlerts ?? [];
$upcomingSchedules = $upcomingSchedules ?? [];
$activeWorkOrders = $activeWorkOrders ?? [];
$machines = $machines ?? [];
$openAlerts = (int) ($stats['open_alerts'] ?? 0);
$criticalAlerts = (int) ($stats['critical_alerts'] ?? 0);
$highAlerts = (int) ($stats['high_alerts'] ?? 0);
$machinesTotal = (int) ($stats['machines_total'] ?? 0);
$machinesOperational = (int) ($stats['machines_operational'] ?? 0);
$machinesMaintenance = (int) ($stats['machines_maintenance'] ?? 0);
$overdueSchedules = (int) ($stats['overdue_schedules'] ?? 0);
$dueToday = (int) ($stats['due_today_schedules'] ?? 0);
$upcoming = (int) ($stats['upcoming_schedules'] ?? 0);
$activeWorkOrdersCount = (int) ($stats['active_work_orders'] ?? 0);
$inProgress = (int) ($stats['in_progress_work_orders'] ?? 0);
$unassigned = (int) ($stats['unassigned_work_orders'] ?? 0);
$completedMonth = (int) ($stats['completed_this_month'] ?? 0);
$activitiesMonth = (int) ($stats['activities_this_month'] ?? 0);
$activeSchedules = (int) ($stats['active_schedules'] ?? 0);
$canManage = has_role('ADMIN', 'MANAGER');
$pageActions = '';
if ($canManage) {
    $pageActions = '<a href="/alerts/create" class="btn btn-ghost"><i class="bi bi-plus-lg"></i> Manual alert</a>'
        . '<a href="/work-orders/create" class="btn btn-primary"><i class="bi bi-clipboard2-plus"></i> New work order</a>';
}
?>
<div id="dashboardRoot" data-endpoint="/api/dashboard">
    <?php \App\Core\View::partial('partials/page-header', [
        'pageTitle' => $pageTitle ?? 'Operations overview',
        'pageSubtitle' => $pageSubtitle ?? '',
        'pageActions' => $pageActions,
    ]); ?>

    <div class="stat-grid">
        <article class="stat-card">
            <div class="stat-card-top">
                <span class="stat-label">Fleet assets</span>
                <span class="stat-icon"><i class="bi bi-cpu"></i></span>
            </div>
            <div class="stat-value"><span data-stat="machines_total"><?= $machinesTotal ?></span><small>machines</small></div>
            <div class="stat-meta"><i class="bi bi-check2-circle text-success-soft"></i> <strong><?= $machinesOperational ?></strong> operational <span class="mx-1">·</span> <strong><?= $machinesMaintenance ?></strong> in service</div>
        </article>

        <article class="stat-card">
            <div class="stat-card-top">
                <span class="stat-label">Open alerts</span>
                <span class="stat-icon icon-danger"><i class="bi bi-exclamation-diamond"></i></span>
            </div>
            <div class="stat-value"><span data-stat="open_alerts"><?= $openAlerts ?></span><small>active</small></div>
            <div class="stat-meta"><span class="priority-dot priority-critical"></span><strong><?= $criticalAlerts ?></strong> critical <span class="mx-1">·</span> <span class="priority-dot priority-high"></span><strong><?= $highAlerts ?></strong> high</div>
        </article>

        <article class="stat-card">
            <div class="stat-card-top">
                <span class="stat-label">Overdue schedules</span>
                <span class="stat-icon icon-amber"><i class="bi bi-clock-history"></i></span>
            </div>
            <div class="stat-value"><span data-stat="overdue_schedules"><?= $overdueSchedules ?></span><small>past due</small></div>
            <div class="stat-meta"><i class="bi bi-calendar2-event"></i> <strong><?= $dueToday ?></strong> due today <span class="mx-1">·</span> <strong><?= $upcoming ?></strong> in 7 days</div>
        </article>

        <article class="stat-card">
            <div class="stat-card-top">
                <span class="stat-label">Active work orders</span>
                <span class="stat-icon icon-info"><i class="bi bi-clipboard2-check"></i></span>
            </div>
            <div class="stat-value"><span data-stat="active_work_orders"><?= $activeWorkOrdersCount ?></span><small>open</small></div>
            <div class="stat-meta"><i class="bi bi-tools"></i> <strong><?= $inProgress ?></strong> in progress <span class="mx-1">·</span> <strong><?= $unassigned ?></strong> unassigned</div>
        </article>

        <article class="stat-card">
            <div class="stat-card-top">
                <span class="stat-label">Completed this month</span>
                <span class="stat-icon icon-success"><i class="bi bi-check2-circle"></i></span>
            </div>
            <div class="stat-value"><span data-stat="completed_this_month"><?= $completedMonth ?></span><small>orders</small></div>
            <div class="stat-meta"><i class="bi bi-activity"></i> <strong><?= $activitiesMonth ?></strong> activities recorded</div>
        </article>

        <article class="stat-card">
            <div class="stat-card-top">
                <span class="stat-label">Active schedules</span>
                <span class="stat-icon icon-violet"><i class="bi bi-calendar2-week"></i></span>
            </div>
            <div class="stat-value"><span data-stat="active_schedules"><?= $activeSchedules ?></span><small>cycles</small></div>
            <div class="stat-meta"><i class="bi bi-arrow-repeat"></i> Automatic alert coverage</div>
        </article>
    </div>

    <div class="dashboard-grid">
        <div class="dashboard-col">
            <section class="panel chart-panel">
                <div class="panel-header">
                    <div class="panel-heading">
                        <h2 class="panel-title">Maintenance completions</h2>
                        <p class="panel-subtitle">Completed work orders over the last six months</p>
                    </div>
                    <div class="panel-actions">
                        <span class="badge-soft" data-dashboard-updated>Live data</span>
                    </div>
                </div>
                <div class="panel-body">
                    <div class="chart-wrap">
                        <canvas id="chartMonthly" aria-label="Monthly maintenance completions chart" role="img"></canvas>
                        <div class="chart-empty is-hidden" data-chart-empty="monthly">No completed work orders in this period.</div>
                    </div>
                </div>
            </section>

            <section class="panel table-shell">
                <div class="panel-header">
                    <div class="panel-heading">
                        <h2 class="panel-title">Recent alerts</h2>
                        <p class="panel-subtitle">Priority queue across all plants</p>
                    </div>
                    <div class="panel-actions"><a href="/alerts" class="text-link">Alert center <i class="bi bi-arrow-up-right"></i></a></div>
                </div>
                <div class="panel-body panel-body-flush">
                    <?php if ($recentAlerts === []): ?>
                        <div class="table-empty"><i class="bi bi-shield-check me-2"></i>No alerts recorded yet.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                <tr>
                                    <th>Alert</th>
                                    <th>Priority</th>
                                    <th>Status</th>
                                    <th>Due</th>
                                    <th class="text-end">Open</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($recentAlerts as $alert): ?>
                                    <tr>
                                        <td>
                                            <div class="cell-main">
                                                <strong><?= e($alert['title']) ?></strong>
                                                <small><?= e($alert['machine_name']) ?> · <?= e($alert['plant_name']) ?></small>
                                            </div>
                                        </td>
                                        <td><span class="chip <?= e(priority_class($alert['priority'])) ?>"><?= e(priority_label($alert['priority'])) ?></span></td>
                                        <td><span class="chip <?= e(status_class($alert['alert_status'])) ?>"><?= e(labelize($alert['alert_status'])) ?></span></td>
                                        <td class="text-nowrap <?= is_overdue($alert['due_date']) ? 'text-danger-soft' : '' ?>"><?= e(format_date($alert['due_date'])) ?></td>
                                        <td class="text-end"><a href="/alerts/<?= (int) $alert['alert_id'] ?>" class="btn btn-ghost btn-sm btn-icon" aria-label="View alert"><i class="bi bi-arrow-right"></i></a></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </div>

        <div class="dashboard-col">
            <section class="panel chart-panel">
                <div class="panel-header">
                    <div class="panel-heading">
                        <h2 class="panel-title">Alert posture</h2>
                        <p class="panel-subtitle">Open alerts by priority</p>
                    </div>
                </div>
                <div class="panel-body">
                    <div class="chart-wrap chart-tall">
                        <canvas id="chartAlertPriority" aria-label="Open alerts by priority chart" role="img"></canvas>
                        <div class="chart-empty is-hidden" data-chart-empty="alertPriority">No active alerts.</div>
                    </div>
                </div>
            </section>

            <section class="panel">
                <div class="panel-header">
                    <div class="panel-heading">
                        <h2 class="panel-title">Maintenance watchlist</h2>
                        <p class="panel-subtitle">Due now and next 30 days</p>
                    </div>
                    <div class="panel-actions"><a href="/schedules" class="text-link">All schedules <i class="bi bi-arrow-up-right"></i></a></div>
                </div>
                <div class="panel-body">
                    <?php if ($upcomingSchedules === []): ?>
                        <div class="empty-state py-4">
                            <span class="empty-icon"><i class="bi bi-calendar2-check"></i></span>
                            <h3>No upcoming maintenance</h3>
                            <p>Nothing is due in the next 30 days.</p>
                        </div>
                    <?php else: ?>
                        <ul class="list-clean">
                            <?php foreach ($upcomingSchedules as $schedule): ?>
                                <?php $overdue = is_overdue($schedule['next_due_date']); ?>
                                <li class="list-row">
                                    <span class="list-row-icon <?= $overdue ? 'text-danger-soft' : 'text-accent' ?>"><i class="bi <?= $overdue ? 'bi-exclamation-triangle' : 'bi-calendar2-event' ?>"></i></span>
                                    <span class="list-row-main">
                                        <strong><?= e($schedule['schedule_name']) ?></strong>
                                        <span><?= e($schedule['machine_name']) ?> · <?= e($schedule['maintenance_type']) ?></span>
                                    </span>
                                    <span class="list-row-side">
                                        <strong class="<?= $overdue ? 'text-danger-soft' : '' ?>"><?= e(format_date($schedule['next_due_date'], 'No date')) ?></strong>
                                        <small><?= e(due_label($schedule['next_due_date'])) ?></small>
                                    </span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </div>

    <div class="dashboard-grid dashboard-grid-wide">
        <div class="dashboard-col">
            <section class="panel chart-panel">
                <div class="panel-header">
                    <div class="panel-heading">
                        <h2 class="panel-title">Work order pipeline</h2>
                        <p class="panel-subtitle">Distribution across execution stages</p>
                    </div>
                </div>
                <div class="panel-body">
                    <div class="chart-wrap">
                        <canvas id="chartWorkOrders" aria-label="Work orders by status chart" role="img"></canvas>
                        <div class="chart-empty is-hidden" data-chart-empty="workOrders">No work orders recorded.</div>
                    </div>
                </div>
            </section>

            <section class="panel table-shell">
                <div class="panel-header">
                    <div class="panel-heading">
                        <h2 class="panel-title">Active work orders</h2>
                        <p class="panel-subtitle">Current execution queue</p>
                    </div>
                    <div class="panel-actions"><a href="/work-orders" class="text-link">All work orders <i class="bi bi-arrow-up-right"></i></a></div>
                </div>
                <div class="panel-body panel-body-flush">
                    <?php if ($activeWorkOrders === []): ?>
                        <div class="table-empty">No active work orders.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                <tr>
                                    <th>Work order</th>
                                    <th>Technician</th>
                                    <th>Status</th>
                                    <th class="text-end">Open</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($activeWorkOrders as $order): ?>
                                    <tr>
                                        <td>
                                            <div class="cell-main">
                                                <strong><?= e($order['title']) ?></strong>
                                                <small><?= e(record_no('WO', (int) $order['work_order_id'])) ?> · <?= e($order['machine_name']) ?></small>
                                            </div>
                                        </td>
                                        <td><?= e($order['technician_name'] ?: 'Unassigned') ?></td>
                                        <td><span class="chip <?= e(status_class($order['work_status'])) ?>"><?= e(labelize($order['work_status'])) ?></span></td>
                                        <td class="text-end"><a href="/work-orders/<?= (int) $order['work_order_id'] ?>" class="btn btn-ghost btn-sm btn-icon"><i class="bi bi-arrow-right"></i></a></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </div>

        <div class="dashboard-col">
            <section class="panel">
                <div class="panel-header">
                    <div class="panel-heading">
                        <h2 class="panel-title">Machine overview</h2>
                        <p class="panel-subtitle">Highest attention assets first</p>
                    </div>
                    <div class="panel-actions"><a href="/machines" class="text-link">All machines <i class="bi bi-arrow-up-right"></i></a></div>
                </div>
                <div class="panel-body">
                    <?php if ($machines === []): ?>
                        <div class="empty-state py-4">
                            <span class="empty-icon"><i class="bi bi-cpu"></i></span>
                            <h3>No machines registered</h3>
                            <p>Add plants and machines to begin tracking maintenance.</p>
                        </div>
                    <?php else: ?>
                        <div class="machine-grid">
                            <?php foreach ($machines as $machine): ?>
                                <a class="machine-mini" href="/machines/<?= (int) $machine['machine_id'] ?>">
                                    <div class="machine-mini-top">
                                        <span class="machine-mini-name">
                                            <strong><?= e($machine['machine_name']) ?></strong>
                                            <small><?= e($machine['serial_no']) ?> · <?= e($machine['plant_name']) ?></small>
                                        </span>
                                        <span class="chip <?= e(status_class($machine['machine_status'])) ?>"><?= e(labelize($machine['machine_status'])) ?></span>
                                    </div>
                                    <div class="machine-mini-meta">
                                        <span><i class="bi bi-exclamation-diamond"></i><?= (int) $machine['open_alert_count'] ?> alerts</span>
                                        <span><i class="bi bi-calendar3"></i><?= e(format_date($machine['next_due_date'], 'No due')) ?></span>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <section class="panel chart-panel">
                <div class="panel-header">
                    <div class="panel-heading">
                        <h2 class="panel-title">Maintenance mix</h2>
                        <p class="panel-subtitle">Work orders by maintenance type</p>
                    </div>
                </div>
                <div class="panel-body">
                    <div class="chart-wrap">
                        <canvas id="chartMaintenanceTypes" aria-label="Work orders by maintenance type chart" role="img"></canvas>
                        <div class="chart-empty is-hidden" data-chart-empty="types">No maintenance types recorded.</div>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>
