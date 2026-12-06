<?php
$status = $workOrder['work_status'];
$progress = match ($status) {
    'OPEN' => 10,
    'ASSIGNED' => 25,
    'IN_PROGRESS' => 55,
    'ON_HOLD' => 45,
    'COMPLETED' => 100,
    default => 0,
};
$actions = '<a href="/work-orders" class="btn btn-ghost"><i class="bi bi-arrow-left"></i> Work orders</a>';
if (!empty($canEdit)) {
    $actions .= '<a href="/work-orders/' . (int) $workOrder['work_order_id'] . '/edit" class="btn btn-ghost"><i class="bi bi-pencil"></i> Edit</a>';
}
if (!empty($canStart)) {
    $actions .= '<form method="post" action="/work-orders/' . (int) $workOrder['work_order_id'] . '/start" class="d-inline">' . csrf_field() . '<button class="btn btn-primary" type="submit"><i class="bi bi-play-circle"></i> Start work</button></form>';
}
if (!empty($canHold)) {
    $actions .= '<form method="post" action="/work-orders/' . (int) $workOrder['work_order_id'] . '/hold" class="d-inline">' . csrf_field() . '<button class="btn btn-warning-soft" type="submit"><i class="bi bi-pause-circle"></i> Hold</button></form>';
}
if (!empty($canResume)) {
    $actions .= '<form method="post" action="/work-orders/' . (int) $workOrder['work_order_id'] . '/resume" class="d-inline">' . csrf_field() . '<button class="btn btn-soft" type="submit"><i class="bi bi-play-circle"></i> Resume</button></form>';
}
if (!empty($canCancel)) {
    $actions .= '<form method="post" action="/work-orders/' . (int) $workOrder['work_order_id'] . '/cancel" class="d-inline" data-confirm="Cancel this work order? The linked alert will reopen.">' . csrf_field() . '<button class="btn btn-danger-soft" type="submit"><i class="bi bi-x-octagon"></i> Cancel</button></form>';
}
?>
<div class="detail-header">
    <div class="detail-header-copy">
        <span class="eyebrow">Work order</span>
        <h1><?= e($workOrder['title']) ?></h1>
        <p><?= e(record_no('WO', (int) $workOrder['work_order_id'])) ?> · <?= e($workOrder['machine_name']) ?> · <?= e($workOrder['plant_name']) ?></p>
    </div>
    <div class="detail-actions"><?= $actions ?></div>
</div>

<div class="panel mb-4">
    <div class="panel-body py-3">
        <div class="d-flex align-items-center justify-content-between gap-3 mb-2">
            <span class="text-muted-soft small">Execution progress</span>
            <span class="chip <?= e(status_class($status)) ?>"><?= e(labelize($status)) ?></span>
        </div>
        <div class="progress"><div class="progress-bar" style="width: <?= $progress ?>%"></div></div>
    </div>
</div>

<div class="metric-strip mb-4">
    <div><span>Priority</span><strong><span class="chip <?= e(priority_class($workOrder['priority'])) ?>"><?= e(priority_label($workOrder['priority'])) ?></span></strong></div>
    <div><span>Technician</span><strong><?= e($workOrder['technician_name'] ?: 'Unassigned') ?></strong></div>
    <div><span>Scheduled start</span><strong><?= e(format_datetime($workOrder['scheduled_start'], 'Not set')) ?></strong></div>
    <div><span>Time recorded</span><strong><?= e(human_minutes($workOrder['total_minutes'] ?? 0)) ?></strong></div>
</div>

<div class="detail-grid mb-4">
    <section class="panel">
        <div class="panel-header"><div class="panel-heading"><h2 class="panel-title">Work order details</h2><p class="panel-subtitle">Scope and execution record</p></div></div>
        <div class="panel-body">
            <dl class="detail-list mb-0">
                <div class="detail-item"><dt>Machine</dt><dd><a href="/machines/<?= (int) $workOrder['machine_id'] ?>"><?= e($workOrder['machine_name']) ?></a><br><small><?= e($workOrder['serial_no']) ?></small></dd></div>
                <div class="detail-item"><dt>Maintenance type</dt><dd><?= e($workOrder['maintenance_type']) ?></dd></div>
                <div class="detail-item"><dt>Schedule</dt><dd><?= $workOrder['schedule_id'] ? '<a href="/schedules/' . (int) $workOrder['schedule_id'] . '">' . e($workOrder['schedule_name']) . '</a>' : 'Direct work order' ?></dd></div>
                <div class="detail-item"><dt>Alert source</dt><dd><?= $workOrder['alert_id'] ? '<a href="/alerts/' . (int) $workOrder['alert_id'] . '">' . e(record_no('ALR', (int) $workOrder['alert_id'])) . '</a>' : 'No linked alert' ?></dd></div>
                <div class="detail-item"><dt>Created by</dt><dd><?= e($workOrder['created_by_name']) ?> · <?= e(format_datetime($workOrder['created_at'])) ?></dd></div>
                <div class="detail-item"><dt>Started</dt><dd><?= e(format_datetime($workOrder['started_at'], 'Not started')) ?></dd></div>
                <div class="detail-item"><dt>Completed</dt><dd><?= e(format_datetime($workOrder['completed_at'], 'Not completed')) ?></dd></div>
                <div class="detail-item"><dt>Activities</dt><dd><?= (int) ($workOrder['activity_count'] ?? 0) ?> recorded · <?= e(human_minutes($workOrder['total_minutes'] ?? 0)) ?></dd></div>
            </dl>
            <?php if (!empty($workOrder['work_description'])): ?>
                <div class="divider"></div>
                <div class="section-title"><i class="bi bi-journal-text"></i> Work description</div>
                <p class="mb-0"><?= nl2br(e($workOrder['work_description'])) ?></p>
            <?php endif; ?>
        </div>
    </section>

    <section class="panel">
        <div class="panel-header"><div class="panel-heading"><h2 class="panel-title">Assignment</h2><p class="panel-subtitle">Execution ownership</p></div></div>
        <div class="panel-body">
            <div class="d-flex align-items-center gap-3 mb-3">
                <span class="avatar avatar-lg"><?= e(initials($workOrder['technician_name'] ?? 'NA')) ?></span>
                <div>
                    <strong class="d-block"><?= e($workOrder['technician_name'] ?: 'Unassigned') ?></strong>
                    <small><?= e($workOrder['technician_email'] ?: 'Assign an active technician to begin execution') ?></small>
                </div>
            </div>
            <div class="divider"></div>
            <dl class="detail-list mb-0">
                <div class="detail-item"><dt>Machine status</dt><dd><span class="chip <?= e(status_class($workOrder['machine_status'])) ?>"><?= e(labelize($workOrder['machine_status'])) ?></span></dd></div>
                <div class="detail-item"><dt>Alert status</dt><dd><?= $workOrder['alert_status'] ? e(labelize($workOrder['alert_status'])) : '—' ?></dd></div>
            </dl>
            <?php if (!empty($canOperate)): ?>
                <div class="context-banner mt-3 mb-0"><i class="bi bi-info-circle"></i><span>Record activities as work progresses. Completion resolves the linked alert and rolls the schedule forward.</span></div>
            <?php endif; ?>
        </div>
    </section>
</div>

<div class="detail-grid">
    <section class="panel">
        <div class="panel-header"><div class="panel-heading"><h2 class="panel-title">Activity timeline</h2><p class="panel-subtitle">Append-only maintenance record</p></div></div>
        <div class="panel-body">
            <?php if ($activities === []): ?>
                <div class="empty-state py-4">
                    <span class="empty-icon"><i class="bi bi-chat-left-text"></i></span>
                    <h3>No activities yet</h3>
                    <p>Notes, inspections and repairs will appear here.</p>
                </div>
            <?php else: ?>
                <ul class="timeline">
                    <?php foreach ($activities as $activity): ?>
                        <li class="timeline-item">
                            <span class="timeline-icon"><i class="bi <?= e(activity_icon($activity['activity_type'])) ?>"></i></span>
                            <div class="timeline-body">
                                <div class="timeline-head">
                                    <strong><?= e(activity_label($activity['activity_type'])) ?> · <?= e($activity['full_name']) ?></strong>
                                    <time><?= e(format_datetime($activity['activity_date'])) ?></time>
                                </div>
                                <p><?= nl2br(e($activity['activity_description'])) ?></p>
                                <div class="timeline-meta"><span><i class="bi bi-stopwatch"></i><?= e(human_minutes($activity['time_spent_minutes'])) ?></span></div>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </section>

    <div class="dashboard-col">
        <?php if (!empty($canComplete)): ?>
            <section class="panel">
                <div class="panel-header"><div class="panel-heading"><h2 class="panel-title">Complete work order</h2><p class="panel-subtitle">Record the maintenance result</p></div></div>
                <div class="panel-body">
                    <form method="post" action="/work-orders/<?= (int) $workOrder['work_order_id'] ?>/complete" novalidate>
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label" for="completion_notes">Completion notes</label>
                            <textarea class="form-control" id="completion_notes" name="completion_notes" rows="4" placeholder="What was done, findings and final condition…" required></textarea>
                            <div class="form-text">Required. This becomes the completion activity in the permanent history.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="time_spent_minutes">Additional time spent</label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="time_spent_minutes" name="time_spent_minutes" min="0" max="1440" value="0">
                                <span class="input-group-text">minutes</span>
                            </div>
                        </div>
                        <button class="btn btn-primary w-100" type="submit"><i class="bi bi-check2-circle"></i> Complete and roll schedule</button>
                    </form>
                </div>
            </section>
        <?php endif; ?>

        <?php if (!empty($canOperate) && !in_array($workOrder['work_status'], ['COMPLETED', 'CANCELLED'], true)): ?>
            <section class="panel">
                <div class="panel-header"><div class="panel-heading"><h2 class="panel-title">Log activity</h2><p class="panel-subtitle">Record progress or findings</p></div></div>
                <div class="panel-body">
                    <form method="post" action="/work-orders/<?= (int) $workOrder['work_order_id'] ?>/activities" novalidate>
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label" for="activity_type">Activity type</label>
                            <select class="form-select" id="activity_type" name="activity_type">
                                <?php foreach ($activityTypes as $type): ?>
                                    <option value="<?= e($type) ?>"><?= e(activity_label($type)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="activity_description">Description</label>
                            <textarea class="form-control" id="activity_description" name="activity_description" rows="3" placeholder="Observation, repair or part replacement…" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="activity_minutes">Time spent</label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="activity_minutes" name="time_spent_minutes" min="0" max="1440" value="0">
                                <span class="input-group-text">minutes</span>
                            </div>
                        </div>
                        <button class="btn btn-soft w-100" type="submit"><i class="bi bi-plus-lg"></i> Add activity</button>
                    </form>
                </div>
            </section>
        <?php endif; ?>

        <?php if (empty($canOperate) && empty($canComplete) && !has_role('VIEWER')): ?>
            <section class="panel"><div class="panel-body"><p class="mb-0 text-muted-soft">This work order is closed and read-only.</p></div></section>
        <?php endif; ?>
    </div>
</div>
