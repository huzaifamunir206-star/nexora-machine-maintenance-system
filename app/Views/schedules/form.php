<?php
$isEdit = $schedule !== null;
$action = $isEdit ? '/schedules/' . (int) $schedule['schedule_id'] : '/schedules';
$selectedMachineId = old('machine_id', $schedule['machine_id'] ?? $selectedMachineId ?? '');
$defaultReminder = old('reminder_days', $schedule['reminder_days'] ?? $defaultReminder ?? 7);
?>
<?php \App\Core\View::partial('partials/page-header', [
    'pageTitle' => $pageTitle,
    'pageSubtitle' => $pageSubtitle,
    'pageActions' => '<a href="' . ($isEdit ? '/schedules/' . (int) $schedule['schedule_id'] : '/schedules') . '" class="btn btn-ghost"><i class="bi bi-arrow-left"></i> Back</a>',
]); ?>

<form method="post" action="<?= e($action) ?>" novalidate>
    <?= csrf_field() ?>
    <div class="row g-4">
        <div class="col-lg-8">
            <section class="panel"><div class="panel-body">
                <div class="form-section">
                    <div class="form-section-title"><i class="bi bi-calendar2-week"></i> Schedule definition</div>
                    <div class="form-grid">
                        <div class="col-span-8">
                            <label class="form-label" for="schedule_name">Schedule name</label>
                            <input type="text" class="form-control <?= has_error('schedule_name') ? 'is-invalid' : '' ?>" id="schedule_name" name="schedule_name" value="<?= e(old('schedule_name', $schedule['schedule_name'] ?? '')) ?>" maxlength="160" required>
                            <?php if (has_error('schedule_name')): ?><div class="field-error"><?= e(error('schedule_name')) ?></div><?php endif; ?>
                        </div>
                        <div class="col-span-4">
                            <label class="form-label" for="machine_id">Machine</label>
                            <select class="form-select <?= has_error('machine_id') ? 'is-invalid' : '' ?>" id="machine_id" name="machine_id" required>
                                <option value="">Select machine</option>
                                <?php foreach ($machines as $machine): ?>
                                    <option value="<?= (int) $machine['machine_id'] ?>"<?= selected($machine['machine_id'], $selectedMachineId) ?>><?= e($machine['machine_name']) ?> · <?= e($machine['serial_no']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (has_error('machine_id')): ?><div class="field-error"><?= e(error('machine_id')) ?></div><?php endif; ?>
                        </div>
                        <div class="col-span-4">
                            <label class="form-label" for="maintenance_type_id">Maintenance type</label>
                            <select class="form-select <?= has_error('maintenance_type_id') ? 'is-invalid' : '' ?>" id="maintenance_type_id" name="maintenance_type_id" required>
                                <option value="">Select type</option>
                                <?php foreach ($types as $type): ?>
                                    <option value="<?= (int) $type['maintenance_type_id'] ?>"<?= selected($type['maintenance_type_id'], old('maintenance_type_id', $schedule['maintenance_type_id'] ?? '')) ?>><?= e($type['type_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (has_error('maintenance_type_id')): ?><div class="field-error"><?= e(error('maintenance_type_id')) ?></div><?php endif; ?>
                        </div>
                        <div class="col-span-8">
                            <label class="form-label" for="description">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3" placeholder="Scope, checklist or service instructions…"><?= e(old('description', $schedule['description'] ?? '')) ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <div class="form-section-title"><i class="bi bi-arrow-repeat"></i> Frequency and due plan</div>
                    <div class="form-grid">
                        <div class="col-span-3">
                            <label class="form-label" for="frequency_value">Frequency value</label>
                            <input type="number" class="form-control <?= has_error('frequency_value') ? 'is-invalid' : '' ?>" id="frequency_value" name="frequency_value" min="1" max="9999" value="<?= e(old('frequency_value', $schedule['frequency_value'] ?? '')) ?>" placeholder="e.g. 3">
                            <?php if (has_error('frequency_value')): ?><div class="field-error"><?= e(error('frequency_value')) ?></div><?php endif; ?>
                        </div>
                        <div class="col-span-3">
                            <label class="form-label" for="frequency_unit">Frequency unit</label>
                            <select class="form-select <?= has_error('frequency_unit') ? 'is-invalid' : '' ?>" id="frequency_unit" name="frequency_unit">
                                <option value="">One-time</option>
                                <?php foreach (['DAYS', 'WEEKS', 'MONTHS', 'YEARS'] as $unit): ?>
                                    <option value="<?= e($unit) ?>"<?= selected($unit, old('frequency_unit', $schedule['frequency_unit'] ?? '')) ?>><?= e(ucfirst(strtolower($unit))) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (has_error('frequency_unit')): ?><div class="field-error"><?= e(error('frequency_unit')) ?></div><?php endif; ?>
                        </div>
                        <div class="col-span-3">
                            <label class="form-label" for="last_maintenance_date">Last maintenance</label>
                            <input type="date" class="form-control <?= has_error('last_maintenance_date') ? 'is-invalid' : '' ?>" id="last_maintenance_date" name="last_maintenance_date" value="<?= e(old('last_maintenance_date', date_input($schedule['last_maintenance_date'] ?? ''))) ?>">
                            <?php if (has_error('last_maintenance_date')): ?><div class="field-error"><?= e(error('last_maintenance_date')) ?></div><?php endif; ?>
                        </div>
                        <div class="col-span-3">
                            <label class="form-label" for="next_due_date">Next due date</label>
                            <input type="date" class="form-control <?= has_error('next_due_date') ? 'is-invalid' : '' ?>" id="next_due_date" name="next_due_date" value="<?= e(old('next_due_date', date_input($schedule['next_due_date'] ?? ''))) ?>" required>
                            <?php if (has_error('next_due_date')): ?><div class="field-error"><?= e(error('next_due_date')) ?></div><?php endif; ?>
                        </div>
                        <div class="col-span-3">
                            <label class="form-label" for="reminder_days">Reminder window</label>
                            <div class="input-group">
                                <input type="number" class="form-control <?= has_error('reminder_days') ? 'is-invalid' : '' ?>" id="reminder_days" name="reminder_days" min="0" max="365" value="<?= e($defaultReminder) ?>" required>
                                <span class="input-group-text">days</span>
                            </div>
                            <?php if (has_error('reminder_days')): ?><div class="field-error"><?= e(error('reminder_days')) ?></div><?php endif; ?>
                        </div>
                    </div>
                    <div class="form-text mt-3">Leave frequency empty for a one-time service. The next due date is always required. Reminder days control when the upcoming alert is generated.</div>
                </div>

                <div class="form-actions">
                    <a href="<?= $isEdit ? '/schedules/' . (int) $schedule['schedule_id'] : '/schedules' ?>" class="btn btn-ghost">Cancel</a>
                    <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> <?= $isEdit ? 'Save schedule' : 'Create schedule' ?></button>
                </div>
            </div></section>
        </div>

        <div class="col-lg-4">
            <section class="panel"><div class="panel-body">
                <div class="section-title"><i class="bi bi-shield-check"></i> Alert engine</div>
                <p>Active schedules are scanned by the PHP alert generator. The generator creates an upcoming alert inside the reminder window, a due alert on the due date and an overdue alert after the due date.</p>
                <div class="divider"></div>
                <p class="mb-2"><strong class="text-accent">Duplicate protection</strong></p>
                <p class="mb-3">One alert per schedule due cycle is maintained. Stage escalation updates the existing alert instead of creating duplicates.</p>
                <?php if ($isEdit): ?>
                    <div class="divider"></div>
                    <p class="mb-0 text-muted-soft">Changing the next due date is blocked while open alerts exist, preserving a clean alert history.</p>
                <?php endif; ?>
            </div></section>
        </div>
    </div>
</form>
