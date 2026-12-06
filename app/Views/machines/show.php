<?php
$canManage = has_role('ADMIN', 'MANAGER');
$activeAlerts = (int) ($machine['active_alert_count'] ?? 0);
$activeOrders = (int) ($machine['active_work_order_count'] ?? 0);
$completedOrders = (int) ($machine['completed_work_order_count'] ?? 0);
$nextDue = $machine['next_due_date'] ?? null;
$canDelete = $schedules === [] && $workOrders === [] && $alerts === [] && $activities === [];

$actions = '';
if ($canManage) {
    $actions .= '<a href="/machines/' . (int) $machine['machine_id'] . '/edit" class="btn btn-ghost"><i class="bi bi-pencil"></i> Edit</a>';
    $actions .= '<a href="/schedules/create?machine_id=' . (int) $machine['machine_id'] . '" class="btn btn-soft"><i class="bi bi-calendar2-plus"></i> Schedule</a>';
    $actions .= '<a href="/work-orders/create?machine_id=' . (int) $machine['machine_id'] . '" class="btn btn-primary"><i class="bi bi-clipboard2-plus"></i> Work order</a>';
}
?>
<div class="detail-header">
    <div class="detail-header-copy">
        <span class="eyebrow">Asset profile</span>
        <h1><?= e($machine['machine_name']) ?></h1>
        <p><span class="text-accent"><?= e($machine['serial_no']) ?></span> · <?= e($machine['machine_type']) ?> · <?= e($machine['plant_name']) ?></p>
    </div>
    <div class="detail-actions"><?= $actions ?></div>
</div>

<div class="metric-strip mb-4">
    <div><span>Machine status</span><strong><span class="chip <?= e(status_class($machine['machine_status'])) ?>"><?= e(labelize($machine['machine_status'])) ?></span></strong></div>
    <div><span>Active alerts</span><strong><?= $activeAlerts ?></strong></div>
    <div><span>Active work orders</span><strong><?= $activeOrders ?></strong></div>
    <div><span>Next maintenance</span><strong class="<?= is_overdue($nextDue) ? 'text-danger-soft' : '' ?>"><?= e(format_date($nextDue, '—')) ?></strong></div>
</div>

<div class="detail-grid mb-4">
    <section class="panel">
        <div class="panel-header"><div class="panel-heading"><h2 class="panel-title">Asset details</h2><p class="panel-subtitle">Registered machine profile</p></div></div>
        <div class="panel-body">
            <dl class="detail-list mb-0">
                <div class="detail-item"><dt>Plant</dt><dd><?= e($machine['plant_name']) ?> · <?= e($machine['plant_location']) ?></dd></div>
                <div class="detail-item"><dt>Machine type</dt><dd><?= e($machine['machine_type']) ?></dd></div>
                <div class="detail-item"><dt>Serial number</dt><dd class="text-accent"><?= e($machine['serial_no']) ?></dd></div>
                <div class="detail-item"><dt>Installation date</dt><dd><?= e(format_date($machine['installation_date'])) ?></dd></div>
                <div class="detail-item"><dt>Registered</dt><dd><?= e(format_datetime($machine['created_at'])) ?></dd></div>
                <div class="detail-item"><dt>Completed work orders</dt><dd><?= $completedOrders ?></dd></div>
                <div class="detail-item"><dt>Plant contact</dt><dd><?= e($machine['plant_contact'] ?: '—') ?></dd></div>
                <div class="detail-item"><dt>Next due date</dt><dd class="<?= is_overdue($nextDue) ? 'text-danger-soft' : '' ?>"><?= e(format_date($nextDue, 'No active schedule')) ?></dd></div>
            </dl>
            <?php if (!empty($machine['notes'])): ?>
                <div class="divider"></div>
                <div class="section-title"><i class="bi bi-journal-text"></i> Notes</div>
                <p class="mb-0"><?= nl2br(e($machine['notes'])) ?></p>
            <?php endif; ?>
        </div>
    </section>

    <section class="panel">
        <div class="panel-header"><div class="panel-heading"><h2 class="panel-title">Operational controls</h2><p class="panel-subtitle">Quick actions for this asset</p></div></div>
        <div class="panel-body">
            <div class="action-stack">
                <?php if ($canManage): ?>
                    <a href="/alerts/create?machine_id=<?= (int) $machine['machine_id'] ?>" class="btn btn-ghost"><i class="bi bi-exclamation-diamond"></i> Manual alert</a>
                    <a href="/schedules/create?machine_id=<?= (int) $machine['machine_id'] ?>" class="btn btn-ghost"><i class="bi bi-calendar2-plus"></i> Add schedule</a>
                <?php endif; ?>
                <a href="/history?machine_id=<?= (int) $machine['machine_id'] ?>" class="btn btn-ghost"><i class="bi bi-clock-history"></i> Full history</a>
            </div>
            <div class="divider"></div>
            <div class="section-title"><i class="bi bi-shield-exclamation"></i> Status guidance</div>
            <p class="mb-3">A machine enters <span class="text-amber">Maintenance</span> automatically when a work order starts. Completing the last active work order returns it to Operational.</p>
            <?php if ($canManage): ?>
                <form method="post" action="/machines/<?= (int) $machine['machine_id'] ?>/delete" data-confirm="Delete this machine permanently? This is only possible when it has no history.">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-danger-soft btn-sm" <?= $canDelete ? '' : 'disabled title="Machines with maintenance history cannot be deleted"' ?>><i class="bi bi-trash3"></i> Delete asset</button>
                </form>
                <?php if (!$canDelete): ?><div class="form-text mt-2">Deletion is blocked while maintenance history exists. Use Retired status instead.</div><?php endif; ?>
            <?php endif; ?>
        </div>
    </section>
</div>

<section class="panel">
    <div class="panel-header mb-0">
        <div class="panel-heading"><h2 class="panel-title">Maintenance record</h2><p class="panel-subtitle">Schedules, execution, alerts and activities for this asset</p></div>
        <div class="panel-actions">
            <div class="app-tabs" role="tablist">
                <a class="is-active" data-bs-toggle="tab" href="#machineSchedules" role="tab"><i class="bi bi-calendar2-week"></i> Schedules</a>
                <a data-bs-toggle="tab" href="#machineOrders" role="tab"><i class="bi bi-clipboard2-check"></i> Work orders</a>
                <a data-bs-toggle="tab" href="#machineAlerts" role="tab"><i class="bi bi-exclamation-diamond"></i> Alerts</a>
                <a data-bs-toggle="tab" href="#machineHistory" role="tab"><i class="bi bi-clock-history"></i> History</a>
            </div>
        </div>
    </div>
    <div class="panel-body panel-body-flush">
        <div class="tab-content">
            <div class="tab-pane fade show active" id="machineSchedules" role="tabpanel">
                <?php if ($schedules === []): ?>
                    <div class="table-empty">No maintenance schedules for this machine.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead><tr><th>Schedule</th><th>Type</th><th>Frequency</th><th>Last service</th><th>Next due</th><th>Status</th><th class="text-end">Open</th></tr></thead>
                            <tbody>
                            <?php foreach ($schedules as $schedule): ?>
                                <tr>
                                    <td><div class="cell-main"><strong><?= e($schedule['schedule_name']) ?></strong><small><?= e(record_no('SCH', (int) $schedule['schedule_id'])) ?></small></div></td>
                                    <td><?= e($schedule['maintenance_type']) ?></td>
                                    <td><?= $schedule['frequency_value'] ? e($schedule['frequency_value'] . ' ' . strtolower($schedule['frequency_unit'])) : 'One-time' ?></td>
                                    <td><?= e(format_date($schedule['last_maintenance_date'], '—')) ?></td>
                                    <td class="<?= is_overdue($schedule['next_due_date']) ? 'text-danger-soft' : '' ?>"><?= e(format_date($schedule['next_due_date'])) ?></td>
                                    <td><span class="chip <?= e(status_class($schedule['schedule_status'])) ?>"><?= e(labelize($schedule['schedule_status'])) ?></span></td>
                                    <td class="text-end"><a href="/schedules/<?= (int) $schedule['schedule_id'] ?>" class="btn btn-ghost btn-sm btn-icon"><i class="bi bi-arrow-right"></i></a></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <div class="tab-pane fade" id="machineOrders" role="tabpanel">
                <?php if ($workOrders === []): ?>
                    <div class="table-empty">No work orders for this machine.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead><tr><th>Work order</th><th>Type</th><th>Technician</th><th>Priority</th><th>Status</th><th>Created</th><th class="text-end">Open</th></tr></thead>
                            <tbody>
                            <?php foreach ($workOrders as $order): ?>
                                <tr>
                                    <td><div class="cell-main"><strong><?= e($order['title']) ?></strong><small><?= e(record_no('WO', (int) $order['work_order_id'])) ?></small></div></td>
                                    <td><?= e($order['maintenance_type']) ?></td>
                                    <td><?= e($order['technician_name'] ?: 'Unassigned') ?></td>
                                    <td><span class="chip <?= e(priority_class($order['priority'])) ?>"><?= e(priority_label($order['priority'])) ?></span></td>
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

            <div class="tab-pane fade" id="machineAlerts" role="tabpanel">
                <?php if ($alerts === []): ?>
                    <div class="table-empty">No alerts recorded for this machine.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead><tr><th>Alert</th><th>Type</th><th>Priority</th><th>Status</th><th>Due</th><th>Generated</th><th class="text-end">Open</th></tr></thead>
                            <tbody>
                            <?php foreach ($alerts as $alert): ?>
                                <tr>
                                    <td><div class="cell-main"><strong><?= e($alert['title']) ?></strong><small><?= e(record_no('ALR', (int) $alert['alert_id'])) ?></small></div></td>
                                    <td><span class="chip <?= e(alert_type_class($alert['alert_type'])) ?>"><?= e(alert_type_label($alert['alert_type'])) ?></span></td>
                                    <td><span class="chip <?= e(priority_class($alert['priority'])) ?>"><?= e(priority_label($alert['priority'])) ?></span></td>
                                    <td><span class="chip <?= e(status_class($alert['alert_status'])) ?>"><?= e(labelize($alert['alert_status'])) ?></span></td>
                                    <td><?= e(format_date($alert['due_date'])) ?></td>
                                    <td><?= e(time_ago($alert['generated_at'])) ?></td>
                                    <td class="text-end"><a href="/alerts/<?= (int) $alert['alert_id'] ?>" class="btn btn-ghost btn-sm btn-icon"><i class="bi bi-arrow-right"></i></a></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <div class="tab-pane fade" id="machineHistory" role="tabpanel">
                <?php if ($activities === []): ?>
                    <div class="table-empty">No maintenance activities recorded for this machine.</div>
                <?php else: ?>
                    <div class="panel-body">
                        <ul class="timeline">
                            <?php foreach ($activities as $activity): ?>
                                <li class="timeline-item">
                                    <span class="timeline-icon"><i class="bi <?= e(activity_icon($activity['activity_type'])) ?>"></i></span>
                                    <div class="timeline-body">
                                        <div class="timeline-head">
                                            <strong><?= e(activity_label($activity['activity_type'])) ?> · <?= e($activity['work_order_title']) ?></strong>
                                            <time><?= e(format_datetime($activity['activity_date'])) ?></time>
                                        </div>
                                        <p><?= nl2br(e($activity['activity_description'])) ?></p>
                                        <div class="timeline-meta">
                                            <span><i class="bi bi-person"></i><?= e($activity['full_name']) ?></span>
                                            <span><i class="bi bi-stopwatch"></i><?= e(human_minutes($activity['time_spent_minutes'])) ?></span>
                                        </div>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
