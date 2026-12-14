<?php
$canManage = has_role('ADMIN', 'MANAGER');
$isActive = $schedule['schedule_status'] === 'ACTIVE';
$isPaused = $schedule['schedule_status'] === 'PAUSED';
$isClosed = in_array($schedule['schedule_status'], ['COMPLETED', 'CANCELLED'], true);

$actions = '';
if ($canManage && !$isClosed) {
    $actions .= '<a href="/schedules/' . (int) $schedule['schedule_id'] . '/edit" class="btn btn-ghost"><i class="bi bi-pencil"></i> Edit</a>';
}
if ($canManage && $isActive) {
    $actions .= '<a href="/work-orders/create?schedule_id=' . (int) $schedule['schedule_id'] . '" class="btn btn-primary"><i class="bi bi-clipboard2-plus"></i> Create work order</a>';
}
?>
<div class="detail-header">
    <div class="detail-header-copy">
        <span class="eyebrow">Maintenance schedule</span>
        <h1><?= e($schedule['schedule_name']) ?></h1>
        <p><?= e($schedule['machine_name']) ?> · <?= e($schedule['plant_name']) ?> · <?= e($schedule['maintenance_type']) ?></p>
    </div>
    <div class="detail-actions"><?= $actions ?></div>
</div>

<div class="metric-strip mb-4">
    <div><span>Status</span><strong><span class="chip <?= e(status_class($schedule['schedule_status'])) ?>"><?= e(labelize($schedule['schedule_status'])) ?></span></strong></div>
    <div><span>Next due</span><strong class="<?= is_overdue($schedule['next_due_date']) ? 'text-danger-soft' : '' ?>"><?= e(format_date($schedule['next_due_date'])) ?></strong></div>
    <div><span>Open alerts</span><strong><?= (int) $schedule['open_alert_count'] ?></strong></div>
    <div><span>Active work orders</span><strong><?= (int) $schedule['active_work_order_count'] ?></strong></div>
</div>

<div class="detail-grid mb-4">
    <section class="panel">
        <div class="panel-header"><div class="panel-heading"><h2 class="panel-title">Schedule details</h2><p class="panel-subtitle"><?= e(record_no('SCH', (int) $schedule['schedule_id'])) ?></p></div></div>
        <div class="panel-body">
            <dl class="detail-list mb-0">
                <div class="detail-item"><dt>Machine</dt><dd><a href="/machines/<?= (int) $schedule['machine_id'] ?>"><?= e($schedule['machine_name']) ?></a><br><small><?= e($schedule['serial_no']) ?></small></dd></div>
                <div class="detail-item"><dt>Plant</dt><dd><?= e($schedule['plant_name']) ?> · <?= e($schedule['plant_location']) ?></dd></div>
                <div class="detail-item"><dt>Maintenance type</dt><dd><?= e($schedule['maintenance_type']) ?></dd></div>
                <div class="detail-item"><dt>Frequency</dt><dd><?= e(frequency_label($schedule['frequency_value'] ?? null, $schedule['frequency_unit'] ?? null)) === 'One-time' ? 'One-time service' : e(frequency_label($schedule['frequency_value'] ?? null, $schedule['frequency_unit'] ?? null)) ?></dd></div>
                <div class="detail-item"><dt>Last maintenance</dt><dd><?= e(format_date($schedule['last_maintenance_date'], 'No recorded service')) ?></dd></div>
                <div class="detail-item"><dt>Next due date</dt><dd class="<?= is_overdue($schedule['next_due_date']) ? 'text-danger-soft' : '' ?>"><?= e(format_date($schedule['next_due_date'])) ?> · <?= e(due_label($schedule['next_due_date'])) ?></dd></div>
                <div class="detail-item"><dt>Reminder window</dt><dd><?= (int) $schedule['reminder_days'] ?> day(s)</dd></div>
                <div class="detail-item"><dt>Created by</dt><dd><?= e($schedule['created_by_name']) ?> · <?= e(format_date($schedule['created_at'])) ?></dd></div>
            </dl>
            <?php if (!empty($schedule['description'])): ?>
                <div class="divider"></div>
                <div class="section-title"><i class="bi bi-journal-text"></i> Service scope</div>
                <p class="mb-0"><?= nl2br(e($schedule['description'])) ?></p>
            <?php endif; ?>
        </div>
    </section>

    <section class="panel">
        <div class="panel-header"><div class="panel-heading"><h2 class="panel-title">Lifecycle</h2><p class="panel-subtitle">Schedule controls</p></div></div>
        <div class="panel-body">
            <p class="mb-3">Automatic alerts are generated only while the schedule is active. Pausing preserves the due plan and history.</p>
            <?php if ($canManage && !$isClosed): ?>
                <div class="action-stack">
                    <?php if ($isActive): ?>
                        <form method="post" action="/schedules/<?= (int) $schedule['schedule_id'] ?>/pause">
                            <?= csrf_field() ?>
                            <button class="btn btn-warning-soft" type="submit"><i class="bi bi-pause-circle"></i> Pause schedule</button>
                        </form>
                    <?php elseif ($isPaused): ?>
                        <form method="post" action="/schedules/<?= (int) $schedule['schedule_id'] ?>/resume">
                            <?= csrf_field() ?>
                            <button class="btn btn-soft" type="submit"><i class="bi bi-play-circle"></i> Resume schedule</button>
                        </form>
                    <?php endif; ?>
                    <form method="post" action="/schedules/<?= (int) $schedule['schedule_id'] ?>/cancel" data-confirm="Cancel this maintenance schedule? Open alerts will be dismissed.">
                        <?= csrf_field() ?>
                        <button class="btn btn-danger-soft" type="submit"><i class="bi bi-x-octagon"></i> Cancel schedule</button>
                    </form>
                    <a href="/alerts/create?machine_id=<?= (int) $schedule['machine_id'] ?>&schedule_id=<?= (int) $schedule['schedule_id'] ?>" class="btn btn-ghost"><i class="bi bi-exclamation-diamond"></i> Manual alert</a>
                </div>
            <?php elseif ($isClosed): ?>
                <div class="context-banner mb-0"><i class="bi bi-info-circle"></i><span>This schedule is closed. Its history remains available below.</span></div>
            <?php endif; ?>
            <div class="divider"></div>
            <div class="section-title"><i class="bi bi-envelope-paper"></i> Duplicate protection</div>
            <p class="mb-0">The database unique key prevents duplicate automatic alerts for the same schedule, due date and stage.</p>
        </div>
    </section>
</div>

<div class="row g-4">
    <div class="col-xl-6">
        <section class="panel table-shell h-100">
            <div class="panel-header">
                <div class="panel-heading"><h2 class="panel-title">Alerts</h2><p class="panel-subtitle">Generated for this schedule</p></div>
                <div class="panel-actions"><a href="/alerts?search=<?= e(urlencode($schedule['schedule_name'])) ?>" class="text-link">Alert center <i class="bi bi-arrow-up-right"></i></a></div>
            </div>
            <div class="panel-body panel-body-flush">
                <?php if ($alerts === []): ?>
                    <div class="table-empty">No alerts generated for this schedule.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead><tr><th>Alert</th><th>Priority</th><th>Status</th><th>Due</th><th class="text-end">Open</th></tr></thead>
                            <tbody>
                            <?php foreach ($alerts as $alert): ?>
                                <tr>
                                    <td><div class="cell-main"><strong><?= e(alert_type_label($alert['alert_type'])) ?></strong><small><?= e(record_no('ALR', (int) $alert['alert_id'])) ?></small></div></td>
                                    <td><span class="chip <?= e(priority_class($alert['priority'])) ?>"><?= e(priority_label($alert['priority'])) ?></span></td>
                                    <td><span class="chip <?= e(status_class($alert['alert_status'])) ?>"><?= e(labelize($alert['alert_status'])) ?></span></td>
                                    <td><?= e(format_date($alert['due_date'])) ?></td>
                                    <td class="text-end"><a href="/alerts/<?= (int) $alert['alert_id'] ?>" class="btn btn-ghost btn-sm btn-icon"><i class="bi bi-arrow-right"></i></a></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </div>
    <div class="col-xl-6">
        <section class="panel table-shell h-100">
            <div class="panel-header">
                <div class="panel-heading"><h2 class="panel-title">Work orders</h2><p class="panel-subtitle">Execution linked to this schedule</p></div>
            </div>
            <div class="panel-body panel-body-flush">
                <?php if ($workOrders === []): ?>
                    <div class="table-empty">No work orders linked to this schedule.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead><tr><th>Work order</th><th>Technician</th><th>Status</th><th>Created</th><th class="text-end">Open</th></tr></thead>
                            <tbody>
                            <?php foreach ($workOrders as $order): ?>
                                <tr>
                                    <td><div class="cell-main"><strong><?= e($order['title']) ?></strong><small><?= e(record_no('WO', (int) $order['work_order_id'])) ?></small></div></td>
                                    <td><?= e($order['technician_name'] ?: 'Unassigned') ?></td>
                                    <td><span class="chip <?= e(status_class($order['work_status'])) ?>"><?= e(labelize($order['work_status'])) ?></span></td>
                                    <td><?= e(format_date($order['created_at'])) ?></td>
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
</div>
