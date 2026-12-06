<?php
$isEdit = $workOrder !== null;
$action = $isEdit ? '/work-orders/' . (int) $workOrder['work_order_id'] : '/work-orders';
$machineId = old('machine_id', $prefill['machine_id'] ?? '');
$typeId = old('maintenance_type_id', $prefill['maintenance_type_id'] ?? '');
$scheduleId = old('schedule_id', $prefill['schedule_id'] ?? '');
$alertId = old('alert_id', $prefill['alert_id'] ?? '');
$assigneeId = old('assigned_user_id', $prefill['assigned_user_id'] ?? '');
$titleValue = old('title', $prefill['title'] ?? '');
$descriptionValue = old('work_description', $prefill['work_description'] ?? '');
$priorityValue = old('priority', $prefill['priority'] ?? 'MEDIUM');
$scheduledValue = old('scheduled_start', $prefill['scheduled_start'] ?? '');
$machineLocked = $isEdit || $alert !== null || $schedule !== null;
$typeLocked = $isEdit || $schedule !== null || ($alert !== null && $alert['schedule_id'] !== null);

$typeName = '';
foreach ($types as $type) {
    if ((string) $type['maintenance_type_id'] === (string) $typeId) {
        $typeName = $type['type_name'];
        break;
    }
}
if ($typeName === '' && $schedule !== null) {
    $typeName = $schedule['maintenance_type'] ?? '';
}
if ($typeName === '' && $isEdit) {
    $typeName = $workOrder['maintenance_type'] ?? '';
}

$machineName = '';
if ($isEdit) {
    $machineName = $workOrder['machine_name'] . ' · ' . $workOrder['serial_no'];
} elseif ($alert !== null) {
    $machineName = $alert['machine_name'] . ' · ' . $alert['serial_no'];
} elseif ($schedule !== null) {
    $machineName = $schedule['machine_name'] . ' · ' . $schedule['serial_no'];
}
?>
<?php \App\Core\View::partial('partials/page-header', [
    'pageTitle' => $pageTitle,
    'pageSubtitle' => $pageSubtitle,
    'pageActions' => '<a href="' . ($isEdit ? '/work-orders/' . (int) $workOrder['work_order_id'] : '/work-orders') . '" class="btn btn-ghost"><i class="bi bi-arrow-left"></i> Back</a>',
]); ?>

<?php if ($alert !== null || $schedule !== null || $isEdit): ?>
    <div class="context-banner">
        <i class="bi bi-link-45deg"></i>
        <div>
            <?php if ($alert !== null): ?>
                <strong>From alert <?= e(record_no('ALR', (int) $alert['alert_id'])) ?></strong> — <?= e($alert['title']) ?><br>
            <?php endif; ?>
            <?php if ($schedule !== null): ?>
                <strong>From schedule</strong> — <a href="/schedules/<?= (int) $schedule['schedule_id'] ?>"><?= e($schedule['schedule_name']) ?></a> · next due <?= e(format_date($schedule['next_due_date'])) ?><br>
            <?php endif; ?>
            <?php if ($isEdit): ?>
                <strong>Linked context</strong> — <?= e($workOrder['machine_name']) ?><?= $workOrder['schedule_name'] ? ' · ' . e($workOrder['schedule_name']) : '' ?>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<form method="post" action="<?= e($action) ?>" novalidate>
    <?= csrf_field() ?>
    <div class="row g-4">
        <div class="col-lg-8">
            <section class="panel"><div class="panel-body">
                <div class="form-section">
                    <div class="form-section-title"><i class="bi bi-clipboard2-check"></i> Work order scope</div>
                    <div class="form-grid">
                        <?php if ($machineLocked): ?>
                            <input type="hidden" name="machine_id" value="<?= (int) $machineId ?>">
                            <div class="col-span-6">
                                <label class="form-label">Machine</label>
                                <div class="form-control form-control-static"><?= e($machineName) ?></div>
                            </div>
                        <?php else: ?>
                            <div class="col-span-6">
                                <label class="form-label" for="machine_id">Machine</label>
                                <select class="form-select <?= has_error('machine_id') ? 'is-invalid' : '' ?>" id="machine_id" name="machine_id" required>
                                    <option value="">Select machine</option>
                                    <?php foreach ($machines as $machine): ?>
                                        <option value="<?= (int) $machine['machine_id'] ?>"<?= selected($machine['machine_id'], $machineId) ?>><?= e($machine['machine_name']) ?> · <?= e($machine['serial_no']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (has_error('machine_id')): ?><div class="field-error"><?= e(error('machine_id')) ?></div><?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($typeLocked): ?>
                            <input type="hidden" name="maintenance_type_id" value="<?= (int) $typeId ?>">
                            <div class="col-span-6">
                                <label class="form-label">Maintenance type</label>
                                <div class="form-control form-control-static"><?= e($typeName ?: 'Derived from schedule') ?></div>
                            </div>
                        <?php else: ?>
                            <div class="col-span-6">
                                <label class="form-label" for="maintenance_type_id">Maintenance type</label>
                                <select class="form-select <?= has_error('maintenance_type_id') ? 'is-invalid' : '' ?>" id="maintenance_type_id" name="maintenance_type_id" required>
                                    <option value="">Select type</option>
                                    <?php foreach ($types as $type): ?>
                                        <option value="<?= (int) $type['maintenance_type_id'] ?>"<?= selected($type['maintenance_type_id'], $typeId) ?>><?= e($type['type_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (has_error('maintenance_type_id')): ?><div class="field-error"><?= e(error('maintenance_type_id')) ?></div><?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($scheduleId): ?><input type="hidden" name="schedule_id" value="<?= (int) $scheduleId ?>"><?php endif; ?>
                        <?php if ($alertId): ?><input type="hidden" name="alert_id" value="<?= (int) $alertId ?>"><?php endif; ?>

                        <div class="col-span-12">
                            <label class="form-label" for="title">Work order title</label>
                            <input type="text" class="form-control <?= has_error('title') ? 'is-invalid' : '' ?>" id="title" name="title" value="<?= e($titleValue) ?>" maxlength="180" placeholder="What work needs to be performed?" required>
                            <?php if (has_error('title')): ?><div class="field-error"><?= e(error('title')) ?></div><?php endif; ?>
                        </div>
                        <div class="col-span-12">
                            <label class="form-label" for="work_description">Work description</label>
                            <textarea class="form-control" id="work_description" name="work_description" rows="5" placeholder="Scope, safety requirements, parts or access notes…"><?= e($descriptionValue) ?></textarea>
                            <?php if (has_error('work_description')): ?><div class="field-error"><?= e(error('work_description')) ?></div><?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <div class="form-section-title"><i class="bi bi-sliders2"></i> Assignment and scheduling</div>
                    <div class="form-grid">
                        <div class="col-span-6">
                            <label class="form-label" for="assigned_user_id">Technician</label>
                            <select class="form-select <?= has_error('assigned_user_id') ? 'is-invalid' : '' ?>" id="assigned_user_id" name="assigned_user_id">
                                <option value="">Unassigned</option>
                                <?php foreach ($technicians as $technician): ?>
                                    <option value="<?= (int) $technician['user_id'] ?>"<?= selected($technician['user_id'], $assigneeId) ?>><?= e($technician['full_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text">Only active technicians are listed.</div>
                            <?php if (has_error('assigned_user_id')): ?><div class="field-error"><?= e(error('assigned_user_id')) ?></div><?php endif; ?>
                        </div>
                        <div class="col-span-3">
                            <label class="form-label" for="priority">Priority</label>
                            <select class="form-select" id="priority" name="priority">
                                <?php foreach ($priorities as $priority): ?>
                                    <option value="<?= e($priority) ?>"<?= selected($priority, $priorityValue) ?>><?= e(priority_label($priority)) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (has_error('priority')): ?><div class="field-error"><?= e(error('priority')) ?></div><?php endif; ?>
                        </div>
                        <div class="col-span-3">
                            <label class="form-label" for="scheduled_start">Scheduled start</label>
                            <input type="datetime-local" class="form-control <?= has_error('scheduled_start') ? 'is-invalid' : '' ?>" id="scheduled_start" name="scheduled_start" value="<?= e($scheduledValue) ?>">
                            <?php if (has_error('scheduled_start')): ?><div class="field-error"><?= e(error('scheduled_start')) ?></div><?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <a href="<?= $isEdit ? '/work-orders/' . (int) $workOrder['work_order_id'] : '/work-orders' ?>" class="btn btn-ghost">Cancel</a>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check2"></i> <?= $isEdit ? 'Save work order' : 'Create work order' ?></button>
                </div>
            </div></section>
        </div>

        <div class="col-lg-4">
            <section class="panel"><div class="panel-body">
                <div class="section-title"><i class="bi bi-signpost-2"></i> Execution path</div>
                <div class="timeline">
                    <div class="timeline-item"><span class="timeline-icon"><i class="bi bi-clipboard2-plus"></i></span><div class="timeline-body"><strong>Created</strong><p class="mb-0">Work order enters the queue as Open or Assigned.</p></div></div>
                    <div class="timeline-item"><span class="timeline-icon"><i class="bi bi-play-circle"></i></span><div class="timeline-body"><strong>Started</strong><p class="mb-0">Machine status moves to Maintenance; activities can be recorded.</p></div></div>
                    <div class="timeline-item"><span class="timeline-icon"><i class="bi bi-check2-circle"></i></span><div class="timeline-body"><strong>Completed</strong><p class="mb-0">Schedule rolls forward, alert resolves and history is written atomically.</p></div></div>
                </div>
                <div class="divider"></div>
                <p class="mb-0 text-muted-soft">Starting a work order requires an assigned technician. Completion requires completion notes and updates the linked schedule.</p>
            </div></section>
        </div>
    </div>
</form>
