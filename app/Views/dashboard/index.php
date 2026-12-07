<?php
$stats = $stats ?? [];
$recentAlerts = $recentAlerts ?? [];
$dailySchedules = $dailySchedules ?? [];
$activeWorkOrders = $activeWorkOrders ?? [];
$machines = $machines ?? [];
$authUser = $authUser ?? [];
$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$fullName = trim((string) ($authUser['full_name'] ?? 'Operator'));
$nameParts = preg_split('/\s+/', $fullName);
$firstName = $nameParts[0] ?? 'Operator';
$genericFirstNames = ['System', 'Maintenance', 'Read', 'Technician'];
$displayName = in_array($firstName, $genericFirstNames, true) ? $fullName : $firstName;
$canManage = has_role('ADMIN', 'MANAGER');

$openAlerts = (int) ($stats['open_alerts'] ?? 0);
$criticalAlerts = (int) ($stats['critical_alerts'] ?? 0);
$highAlerts = (int) ($stats['high_alerts'] ?? 0);
$machinesTotal = (int) ($stats['machines_total'] ?? 0);
$machinesOperational = (int) ($stats['machines_operational'] ?? 0);
$machinesMaintenance = (int) ($stats['machines_maintenance'] ?? 0);
$plantsTotal = (int) ($stats['plants_total'] ?? 0);
$overdueSchedules = (int) ($stats['overdue_schedules'] ?? 0);
$overdueAlerts = (int) ($stats['overdue_alerts'] ?? 0);
$dueToday = (int) ($stats['due_today_schedules'] ?? 0);
$upcoming = (int) ($stats['upcoming_schedules'] ?? 0);
$activeWorkOrdersCount = (int) ($stats['active_work_orders'] ?? 0);
$inProgress = (int) ($stats['in_progress_work_orders'] ?? 0);
$unassigned = (int) ($stats['unassigned_work_orders'] ?? 0);
$completedToday = (int) ($stats['completed_today'] ?? 0);
$activitiesToday = (int) ($stats['activities_today'] ?? 0);
$onHold = (int) ($stats['on_hold_work_orders'] ?? 0);
$scheduledToday = (int) ($stats['scheduled_today'] ?? 0);
$alertsToday = (int) ($stats['alerts_today'] ?? 0);
$activeSchedules = (int) ($stats['active_schedules'] ?? 0);
$readiness = $machinesTotal > 0 ? (int) round(($machinesOperational / $machinesTotal) * 100) : 0;
?>
<div id="dashboardRoot" data-endpoint="/api/dashboard">

    <section class="command-hero">
        <div class="command-hero-copy">
            <div class="hero-eyebrow">
                <span class="hero-live"><span class="signal-dot"></span> Live operations</span>
                <span class="hero-sep"></span>
                <span><?= e(date('D, d M Y')) ?></span>
                <span class="hero-sep"></span>
                <span>Maintenance command</span>
            </div>
            <h1><?= e($greeting) ?>, <?= e($displayName) ?>.<br><span>Your floor, in focus.</span></h1>
            <p>Fleet readiness, today’s maintenance priorities and the next decisions — one clear operational view, backed by live MySQL data.</p>
            <div class="hero-actions">
                <?php if ($canManage): ?>
                    <form method="post" action="/alerts/scan">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-arrow-repeat"></i> Run alert scan</button>
                    </form>
                    <a href="/work-orders/create" class="btn btn-ghost"><i class="bi bi-clipboard2-plus"></i> New work order</a>
                    <a href="/alerts/create" class="btn btn-ghost"><i class="bi bi-plus-lg"></i> Manual alert</a>
                <?php else: ?>
                    <a href="/alerts" class="btn btn-primary"><i class="bi bi-bell"></i> Open alert queue</a>
                    <a href="/work-orders" class="btn btn-ghost"><i class="bi bi-clipboard2-check"></i> My work orders</a>
                <?php endif; ?>
            </div>
            <div class="hero-notes">
                <span><i class="bi bi-database-check"></i> Live from MySQL</span>
                <span><i class="bi bi-clock"></i> Refreshed <span data-dashboard-updated>just now</span></span>
                <span><i class="bi bi-shield-check"></i> Role-secured workspace</span>
            </div>
        </div>

        <aside class="readiness-card" aria-label="Fleet readiness">
            <div class="readiness-top">
                <span class="eyebrow">Fleet readiness</span>
                <span class="chip chip-success chip-no-dot"><span class="signal-dot"></span> Live</span>
            </div>
            <div class="readiness-ring" style="--value: <?= $readiness ?>">
                <div class="readiness-inner">
                    <strong><?= $readiness ?>%</strong>
                    <span>operational</span>
                </div>
            </div>
            <div class="readiness-meta">
                <div><strong data-stat="machines_operational"><?= $machinesOperational ?></strong><span>Operational</span></div>
                <div><strong data-stat="machines_maintenance"><?= $machinesMaintenance ?></strong><span>In service</span></div>
                <div><strong data-stat="overdue_schedules"><?= $overdueSchedules ?></strong><span>Overdue</span></div>
            </div>
        </aside>
    </section>

    <div class="stat-grid">
        <article class="stat-card">
            <div class="stat-card-top">
                <span class="stat-label">Open alerts</span>
                <span class="stat-icon icon-danger"><i class="bi bi-bell"></i></span>
            </div>
            <div class="stat-value"><span data-stat="open_alerts"><?= $openAlerts ?></span><small>active</small></div>
            <div class="stat-meta"><span class="priority-dot priority-critical"></span><strong><?= $criticalAlerts ?></strong> critical <span class="mx-1">·</span><span class="priority-dot priority-high"></span><strong><?= $highAlerts ?></strong> high</div>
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
                <span class="stat-label">Due today</span>
                <span class="stat-icon icon-amber"><i class="bi bi-calendar2-check"></i></span>
            </div>
            <div class="stat-value"><span data-stat="due_today_schedules"><?= $dueToday ?></span><small>schedules</small></div>
            <div class="stat-meta"><i class="bi bi-calendar3"></i> <strong><?= $upcoming ?></strong> in the next 7 days</div>
        </article>

        <article class="stat-card">
            <div class="stat-card-top">
                <span class="stat-label">Overdue schedules</span>
                <span class="stat-icon icon-amber"><i class="bi bi-clock-history"></i></span>
            </div>
            <div class="stat-value"><span data-stat="overdue_schedules"><?= $overdueSchedules ?></span><small>past due</small></div>
            <div class="stat-meta"><i class="bi bi-exclamation-triangle"></i> <strong><?= $overdueAlerts ?></strong> overdue alerts</div>
        </article>

        <article class="stat-card">
            <div class="stat-card-top">
                <span class="stat-label">Completed today</span>
                <span class="stat-icon icon-success"><i class="bi bi-check2-circle"></i></span>
            </div>
            <div class="stat-value"><span data-stat="completed_today"><?= $completedToday ?></span><small>orders</small></div>
            <div class="stat-meta"><i class="bi bi-activity"></i> <strong><?= $activitiesToday ?></strong> activities recorded</div>
        </article>

        <article class="stat-card">
            <div class="stat-card-top">
                <span class="stat-label">Active schedules</span>
                <span class="stat-icon icon-violet"><i class="bi bi-arrow-repeat"></i></span>
            </div>
            <div class="stat-value"><span data-stat="active_schedules"><?= $activeSchedules ?></span><small>cycles</small></div>
            <div class="stat-meta"><i class="bi bi-cpu"></i> <strong data-stat="machines_total"><?= $machinesTotal ?></strong> machines <span class="mx-1">·</span> <strong><?= $plantsTotal ?></strong> plants</div>
        </article>
    </div>

    <section class="daily-workflows">
        <div class="section-heading">
            <div>
                <span class="eyebrow">Today’s rhythm</span>
                <h2>Daily workflows</h2>
                <p>One clear path from alert triage to a closed work order.</p>
            </div>
            <span class="section-meta"><i class="bi bi-broadcast"></i> Live queue · <?= e(date('D, d M')) ?></span>
        </div>

        <div class="workflow-grid">
            <a class="workflow-card" href="/alerts">
                <span class="workflow-number">01</span>
                <span class="workflow-icon"><i class="bi bi-bell"></i></span>
                <span class="workflow-kicker">Triage</span>
                <strong><span data-stat="open_alerts"><?= $openAlerts ?></span> <small>open alerts</small></strong>
                <span class="workflow-meta"><?= $criticalAlerts ?> critical · <?= $alertsToday ?> new today</span>
                <span class="workflow-cta">Review alert queue <i class="bi bi-arrow-right"></i></span>
            </a>

            <a class="workflow-card" href="/work-orders?status=OPEN">
                <span class="workflow-number">02</span>
                <span class="workflow-icon"><i class="bi bi-person-check"></i></span>
                <span class="workflow-kicker">Dispatch</span>
                <strong><span data-stat="unassigned_work_orders"><?= $unassigned ?></span> <small>unassigned</small></strong>
                <span class="workflow-meta"><?= $scheduledToday ?> work orders scheduled today</span>
                <span class="workflow-cta">Assign the next job <i class="bi bi-arrow-right"></i></span>
            </a>

            <a class="workflow-card" href="/work-orders?status=IN_PROGRESS">
                <span class="workflow-number">03</span>
                <span class="workflow-icon"><i class="bi bi-tools"></i></span>
                <span class="workflow-kicker">Execute</span>
                <strong><span data-stat="in_progress_work_orders"><?= $inProgress ?></span> <small>in progress</small></strong>
                <span class="workflow-meta"><?= $onHold ?> on hold · log activity as you work</span>
                <span class="workflow-cta">Open execution queue <i class="bi bi-arrow-right"></i></span>
            </a>

            <a class="workflow-card" href="/history">
                <span class="workflow-number">04</span>
                <span class="workflow-icon"><i class="bi bi-check2-circle"></i></span>
                <span class="workflow-kicker">Close out</span>
                <strong><span data-stat="completed_today"><?= $completedToday ?></span> <small>completed today</small></strong>
                <span class="workflow-meta"><?= $activitiesToday ?> activities recorded today</span>
                <span class="workflow-cta">Review the day’s history <i class="bi bi-arrow-right"></i></span>
            </a>
        </div>

        <div class="dashboard-grid dash-6-6 daily-board">
            <section class="panel daily-panel">
                <div class="panel-header">
                    <div class="panel-heading">
                        <h2 class="panel-title">Today’s maintenance watchlist</h2>
                        <p class="panel-subtitle">Due today and overdue schedules</p>
                    </div>
                    <div class="panel-actions"><a href="/schedules?due=overdue" class="text-link">All schedules <i class="bi bi-arrow-up-right"></i></a></div>
                </div>
                <div class="panel-body">
                    <?php if ($dailySchedules === []): ?>
                        <div class="empty-state py-4">
                            <span class="empty-icon"><i class="bi bi-calendar2-check"></i></span>
                            <h3>No due or overdue schedules</h3>
                            <p>The next due dates are outside today’s window.</p>
                        </div>
                    <?php else: ?>
                        <ul class="daily-list">
                            <?php foreach ($dailySchedules as $schedule): ?>
                                <?php $isLate = is_overdue($schedule['next_due_date']); ?>
                                <li class="daily-row">
                                    <span class="daily-row-icon <?= $isLate ? 'is-danger' : '' ?>"><i class="bi <?= $isLate ? 'bi-exclamation-triangle' : 'bi-calendar2-event' ?>"></i></span>
                                    <span class="daily-row-main">
                                        <strong><?= e($schedule['schedule_name']) ?></strong>
                                        <small><?= e($schedule['machine_name']) ?> · <?= e($schedule['maintenance_type']) ?></small>
                                    </span>
                                    <span class="daily-row-side">
                                        <strong class="<?= $isLate ? 'text-danger-soft' : '' ?>"><?= e(format_date($schedule['next_due_date'])) ?></strong>
                                        <small><?= e(due_label($schedule['next_due_date'])) ?></small>
                                    </span>
                                    <a href="/schedules/<?= (int) $schedule['schedule_id'] ?>" class="btn btn-ghost btn-sm btn-icon" aria-label="Open schedule"><i class="bi bi-arrow-right"></i></a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </section>

            <section class="panel daily-panel">
                <div class="panel-header">
                    <div class="panel-heading">
                        <h2 class="panel-title">Today’s execution queue</h2>
                        <p class="panel-subtitle">Active work orders in priority order</p>
                    </div>
                    <div class="panel-actions"><a href="/work-orders" class="text-link">All work orders <i class="bi bi-arrow-up-right"></i></a></div>
                </div>
                <div class="panel-body">
                    <?php if ($activeWorkOrders === []): ?>
                        <div class="empty-state py-4">
                            <span class="empty-icon"><i class="bi bi-clipboard2-check"></i></span>
                            <h3>Execution queue is clear</h3>
                            <p>New assignments will appear here.</p>
                        </div>
                    <?php else: ?>
                        <ul class="daily-list">
                            <?php foreach (array_slice($activeWorkOrders, 0, 4) as $order): ?>
                                <li class="daily-row">
                                    <span class="daily-row-icon"><i class="bi bi-clipboard2-check"></i></span>
                                    <span class="daily-row-main">
                                        <strong><?= e($order['title']) ?></strong>
                                        <small><?= e($order['machine_name']) ?> · <?= e($order['technician_name'] ?: 'Unassigned') ?></small>
                                    </span>
                                    <span class="daily-row-side">
                                        <span class="chip <?= e(status_class($order['work_status'])) ?>"><?= e(labelize($order['work_status'])) ?></span>
                                    </span>
                                    <a href="/work-orders/<?= (int) $order['work_order_id'] ?>" class="btn btn-ghost btn-sm btn-icon" aria-label="Open work order"><i class="bi bi-arrow-right"></i></a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </section>

    <section class="analytics-section">
        <div class="section-heading">
            <div>
                <span class="eyebrow">Performance</span>
                <h2>Analytics, live from MySQL</h2>
                <p>Every chart is a real query over the maintenance database, refreshed automatically.</p>
            </div>
            <span class="section-meta"><i class="bi bi-activity"></i> Auto-refresh · 30s</span>
        </div>

        <div class="dashboard-grid dash-8-4">
            <section class="panel chart-panel">
                <div class="panel-header">
                    <div class="panel-heading">
                        <h2 class="panel-title">Daily workload</h2>
                        <p class="panel-subtitle">Alerts raised and work orders completed over the last seven days</p>
                    </div>
                    <div class="panel-actions"><span class="badge-soft">7-day view</span></div>
                </div>
                <div class="panel-body">
                    <div class="chart-wrap chart-daily-wrap">
                        <canvas id="chartDailyWorkload" aria-label="Daily alerts and completed work orders chart" role="img"></canvas>
                        <div class="chart-empty is-hidden" data-chart-empty="daily">No daily activity recorded yet.</div>
                    </div>
                </div>
            </section>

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
        </div>

        <div class="dashboard-grid dash-6-6">
            <section class="panel chart-panel">
                <div class="panel-header">
                    <div class="panel-heading">
                        <h2 class="panel-title">Maintenance completions</h2>
                        <p class="panel-subtitle">Completed work orders over the last six months</p>
                    </div>
                </div>
                <div class="panel-body">
                    <div class="chart-wrap">
                        <canvas id="chartMonthly" aria-label="Monthly maintenance completions chart" role="img"></canvas>
                        <div class="chart-empty is-hidden" data-chart-empty="monthly">No completed work orders in this period.</div>
                    </div>
                </div>
            </section>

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
        </div>

        <div class="dashboard-grid dash-7-5">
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
                                <tr><th>Alert</th><th>Priority</th><th>Status</th><th>Due</th><th class="text-end">Open</th></tr>
                                </thead>
                                <tbody>
                                <?php foreach ($recentAlerts as $alert): ?>
                                    <tr>
                                        <td><div class="cell-main"><strong><?= e($alert['title']) ?></strong><small><?= e($alert['machine_name']) ?> · <?= e($alert['plant_name']) ?></small></div></td>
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

            <section class="panel chart-panel">
                <div class="panel-header">
                    <div class="panel-heading">
                        <h2 class="panel-title">Maintenance mix</h2>
                        <p class="panel-subtitle">Work orders by service category</p>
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
    </section>

    <section class="panel table-shell">
        <div class="panel-header">
            <div class="panel-heading">
                <h2 class="panel-title">Machine overview</h2>
                <p class="panel-subtitle">Assets with the highest attention requirement</p>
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
</div>
