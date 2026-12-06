<?php
$actions = '<a href="/alerts" class="btn btn-ghost"><i class="bi bi-arrow-left"></i> Alerts</a>';
if (!empty($canCreateWorkOrder)) {
    $actions .= '<a href="/work-orders/create?alert_id=' . (int) $alert['alert_id'] . '" class="btn btn-primary"><i class="bi bi-clipboard2-plus"></i> Create work order</a>';
}
if (!empty($alert['linked_work_order_id'])) {
    $actions .= '<a href="/work-orders/' . (int) $alert['linked_work_order_id'] . '" class="btn btn-soft"><i class="bi bi-clipboard2-check"></i> View work order</a>';
}
?>
<div class="detail-header">
    <div class="detail-header-copy">
        <span class="eyebrow">Alert detail</span>
        <h1><?= e($alert['title']) ?></h1>
        <p><?= e(record_no('ALR', (int) $alert['alert_id'])) ?> · <?= e($alert['machine_name']) ?> · <?= e($alert['plant_name']) ?></p>
    </div>
    <div class="detail-actions"><?= $actions ?></div>
</div>

<div class="metric-strip mb-4">
    <div><span>Priority</span><strong><span class="chip <?= e(priority_class($alert['priority'])) ?>"><?= e(priority_label($alert['priority'])) ?></span></strong></div>
    <div><span>Status</span><strong><span class="chip <?= e(status_class($alert['alert_status'])) ?>"><?= e(labelize($alert['alert_status'])) ?></span></strong></div>
    <div><span>Due date</span><strong class="<?= is_overdue($alert['due_date']) ? 'text-danger-soft' : '' ?>"><?= e(format_date($alert['due_date'], 'No due date')) ?></strong></div>
    <div><span>Generated</span><strong><?= e(format_datetime($alert['generated_at'])) ?></strong></div>
</div>

<div class="detail-grid mb-4">
    <section class="panel">
        <div class="panel-header"><div class="panel-heading"><h2 class="panel-title">Alert details</h2><p class="panel-subtitle"><?= e(alert_type_label($alert['alert_type'])) ?> alert</p></div></div>
        <div class="panel-body">
            <div class="d-flex flex-wrap gap-2 mb-3">
                <span class="chip <?= e(alert_type_class($alert['alert_type'])) ?>"><?= e(alert_type_label($alert['alert_type'])) ?></span>
                <span class="chip <?= e(priority_class($alert['priority'])) ?>"><?= e(priority_label($alert['priority'])) ?></span>
                <span class="chip <?= e(status_class($alert['alert_status'])) ?>"><?= e(labelize($alert['alert_status'])) ?></span>
            </div>
            <p class="mb-0"><?= nl2br(e($alert['description'])) ?></p>
            <div class="divider"></div>
            <dl class="detail-list mb-0">
                <div class="detail-item"><dt>Generated</dt><dd><?= e(format_datetime($alert['generated_at'])) ?> · <?= e(time_ago($alert['generated_at'])) ?></dd></div>
                <div class="detail-item"><dt>Due date</dt><dd><?= e(format_date($alert['due_date'], 'No due date')) ?></dd></div>
                <div class="detail-item"><dt>Raised by</dt><dd><?= e($alert['created_by_name'] ?: 'Automatic alert engine') ?></dd></div>
                <div class="detail-item"><dt>Acknowledged</dt><dd><?= $alert['acknowledged_by_name'] ? e($alert['acknowledged_by_name'] . ' · ' . format_datetime($alert['acknowledged_at'])) : 'Not acknowledged' ?></dd></div>
                <div class="detail-item"><dt>Resolved / dismissed</dt><dd><?= $alert['resolved_by_name'] ? e($alert['resolved_by_name'] . ' · ' . format_datetime($alert['resolved_at'])) : 'Open' ?></dd></div>
                <div class="detail-item"><dt>Linked work order</dt><dd><?= $alert['linked_work_order_id'] ? '<a href="/work-orders/' . (int) $alert['linked_work_order_id'] . '">' . e(record_no('WO', (int) $alert['linked_work_order_id'])) . '</a>' : 'None' ?></dd></div>
            </dl>
        </div>
    </section>

    <section class="panel">
        <div class="panel-header"><div class="panel-heading"><h2 class="panel-title">Asset context</h2><p class="panel-subtitle">Where the alert applies</p></div></div>
        <div class="panel-body">
            <dl class="detail-list mb-0">
                <div class="detail-item"><dt>Machine</dt><dd><a href="/machines/<?= (int) $alert['machine_id'] ?>"><?= e($alert['machine_name']) ?></a><br><small><?= e($alert['serial_no']) ?></small></dd></div>
                <div class="detail-item"><dt>Machine status</dt><dd><span class="chip <?= e(status_class($alert['machine_status'])) ?>"><?= e(labelize($alert['machine_status'])) ?></span></dd></div>
                <div class="detail-item"><dt>Plant</dt><dd><?= e($alert['plant_name']) ?> · <?= e($alert['plant_location']) ?></dd></div>
                <div class="detail-item"><dt>Schedule</dt><dd><?= $alert['schedule_id'] ? '<a href="/schedules/' . (int) $alert['schedule_id'] . '">' . e($alert['schedule_name']) . '</a>' : 'No linked schedule' ?></dd></div>
                <div class="detail-item"><dt>Maintenance type</dt><dd><?= e($alert['maintenance_type'] ?: '—') ?></dd></div>
                <div class="detail-item"><dt>Next due</dt><dd><?= e(format_date($alert['next_due_date'] ?? null, '—')) ?></dd></div>
                <div class="detail-item"><dt>Technician</dt><dd><?= e($alert['technician_name'] ?: 'Not assigned') ?></dd></div>
                <div class="detail-item"><dt>Work order status</dt><dd><?= $alert['linked_work_status'] ? e(labelize($alert['linked_work_status'])) : '—' ?></dd></div>
            </dl>
        </div>
    </section>
</div>

<div class="row g-4">
    <div class="col-xl-7">
        <section class="panel">
            <div class="panel-header"><div class="panel-heading"><h2 class="panel-title">Alert workflow</h2><p class="panel-subtitle">Available actions for your role</p></div></div>
            <div class="panel-body">
                <div class="action-stack">
                    <?php if (!empty($canAcknowledge)): ?>
                        <form method="post" action="/alerts/<?= (int) $alert['alert_id'] ?>/acknowledge">
                            <?= csrf_field() ?>
                            <button class="btn btn-primary" type="submit"><i class="bi bi-eye"></i> Acknowledge alert</button>
                        </form>
                    <?php endif; ?>
                    <?php if (!empty($canCreateWorkOrder)): ?>
                        <a href="/work-orders/create?alert_id=<?= (int) $alert['alert_id'] ?>" class="btn btn-soft"><i class="bi bi-clipboard2-plus"></i> Convert to work order</a>
                    <?php endif; ?>
                    <?php if (!empty($canDismiss)): ?>
                        <form method="post" action="/alerts/<?= (int) $alert['alert_id'] ?>/dismiss" data-confirm="Dismiss this alert? This suppresses the current due cycle.">
                            <?= csrf_field() ?>
                            <button class="btn btn-danger-soft" type="submit"><i class="bi bi-x-octagon"></i> Dismiss alert</button>
                        </form>
                    <?php endif; ?>
                </div>
                <?php if (!has_role('ADMIN', 'MANAGER', 'TECHNICIAN')): ?>
                    <p class="mt-3 mb-0 text-muted-soft">Your role has read-only access to alert actions.</p>
                <?php endif; ?>
                <div class="divider"></div>
                <div class="section-title"><i class="bi bi-info-circle"></i> Lifecycle</div>
                <p class="mb-0">Acknowledging records who has seen the alert. Creating a work order moves the alert to In progress. Completing the linked work order resolves the alert automatically.</p>
            </div>
        </section>
    </div>
    <div class="col-xl-5">
        <section class="panel">
            <div class="panel-header"><div class="panel-heading"><h2 class="panel-title">Linked execution</h2><p class="panel-subtitle">Work order created from this alert</p></div></div>
            <div class="panel-body">
                <?php if (!empty($alert['linked_work_order_id'])): ?>
                    <div class="detail-count mb-3"><i class="bi bi-clipboard2-check text-accent"></i> <?= e(record_no('WO', (int) $alert['linked_work_order_id'])) ?></div>
                    <dl class="detail-list mb-0">
                        <div class="detail-item"><dt>Status</dt><dd><span class="chip <?= e(status_class($alert['linked_work_status'])) ?>"><?= e(labelize($alert['linked_work_status'])) ?></span></dd></div>
                        <div class="detail-item"><dt>Technician</dt><dd><?= e($alert['technician_name'] ?: 'Unassigned') ?></dd></div>
                    </dl>
                    <a href="/work-orders/<?= (int) $alert['linked_work_order_id'] ?>" class="btn btn-soft mt-3"><i class="bi bi-arrow-right"></i> Open work order</a>
                <?php else: ?>
                    <p class="mb-3">No work order has been created from this alert yet.</p>
                    <?php if (!empty($canCreateWorkOrder)): ?>
                        <a href="/work-orders/create?alert_id=<?= (int) $alert['alert_id'] ?>" class="btn btn-primary"><i class="bi bi-clipboard2-plus"></i> Create work order</a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>
