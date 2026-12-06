<?php
$selectedMachineId = old('machine_id', $selectedMachineId ?? '');
$selectedScheduleId = old('schedule_id', $selectedScheduleId ?? '');
$scheduleData = array_map(static function (array $schedule): array {
    return [
        'schedule_id' => (int) $schedule['schedule_id'],
        'machine_id' => (int) $schedule['machine_id'],
        'schedule_name' => $schedule['schedule_name'],
        'next_due_date' => format_date($schedule['next_due_date']),
    ];
}, $schedules ?? []);
?>
<?php \App\Core\View::partial('partials/page-header', [
    'pageTitle' => $pageTitle,
    'pageSubtitle' => $pageSubtitle,
    'pageActions' => '<a href="/alerts" class="btn btn-ghost"><i class="bi bi-arrow-left"></i> Back to alerts</a>',
]); ?>

<form id="alertForm" method="post" action="/alerts" data-schedules="<?= json_for_attr($scheduleData) ?>" data-selected-schedule="<?= (int) $selectedScheduleId ?>" novalidate>
    <?= csrf_field() ?>
    <div class="row g-4">
        <div class="col-lg-8">
            <section class="panel"><div class="panel-body">
                <div class="form-section">
                    <div class="form-section-title"><i class="bi bi-exclamation-diamond"></i> Alert context</div>
                    <div class="form-grid">
                        <div class="col-span-6">
                            <label class="form-label" for="machine_id">Machine</label>
                            <select class="form-select <?= has_error('machine_id') ? 'is-invalid' : '' ?>" id="machine_id" name="machine_id" required>
                                <option value="">Select machine</option>
                                <?php foreach ($machines as $machine): ?>
                                    <option value="<?= (int) $machine['machine_id'] ?>"<?= selected($machine['machine_id'], $selectedMachineId) ?>><?= e($machine['machine_name']) ?> · <?= e($machine['serial_no']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (has_error('machine_id')): ?><div class="field-error"><?= e(error('machine_id')) ?></div><?php endif; ?>
                        </div>
                        <div class="col-span-6">
                            <label class="form-label" for="schedule_id">Linked schedule <span class="text-muted-soft">(optional)</span></label>
                            <select class="form-select <?= has_error('schedule_id') ? 'is-invalid' : '' ?>" id="schedule_id" name="schedule_id">
                                <option value="">No linked schedule</option>
                            </select>
                            <div class="form-text">Only active schedules for the selected machine are shown.</div>
                            <?php if (has_error('schedule_id')): ?><div class="field-error"><?= e(error('schedule_id')) ?></div><?php endif; ?>
                        </div>
                        <div class="col-span-12">
                            <label class="form-label" for="title">Alert title</label>
                            <input type="text" class="form-control <?= has_error('title') ? 'is-invalid' : '' ?>" id="title" name="title" value="<?= e(old('title')) ?>" maxlength="180" placeholder="Describe the issue or maintenance need" required>
                            <?php if (has_error('title')): ?><div class="field-error"><?= e(error('title')) ?></div><?php endif; ?>
                        </div>
                        <div class="col-span-12">
                            <label class="form-label" for="description">Description</label>
                            <textarea class="form-control <?= has_error('description') ? 'is-invalid' : '' ?>" id="description" name="description" rows="5" placeholder="What needs attention and why?" required><?= e(old('description')) ?></textarea>
                            <?php if (has_error('description')): ?><div class="field-error"><?= e(error('description')) ?></div><?php endif; ?>
                        </div>
                        <div class="col-span-6">
                            <label class="form-label" for="priority">Priority</label>
                            <select class="form-select" id="priority" name="priority">
                                <?php foreach ($priorities as $priority): ?>
                                    <option value="<?= e($priority) ?>"<?= selected($priority, old('priority', 'MEDIUM')) ?>><?= e(priority_label($priority)) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (has_error('priority')): ?><div class="field-error"><?= e(error('priority')) ?></div><?php endif; ?>
                        </div>
                        <div class="col-span-6">
                            <label class="form-label" for="due_date">Due date <span class="text-muted-soft">(optional)</span></label>
                            <input type="date" class="form-control <?= has_error('due_date') ? 'is-invalid' : '' ?>" id="due_date" name="due_date" value="<?= e(old('due_date')) ?>">
                            <?php if (has_error('due_date')): ?><div class="field-error"><?= e(error('due_date')) ?></div><?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="form-actions">
                    <a href="/alerts" class="btn btn-ghost">Cancel</a>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Raise alert</button>
                </div>
            </div></section>
        </div>
        <div class="col-lg-4">
            <section class="panel"><div class="panel-body">
                <div class="section-title"><i class="bi bi-lightbulb"></i> When to use a manual alert</div>
                <p>Use a manual alert for issues that are not captured by a scheduled service — an abnormal noise, a leak, a safety observation or an urgent repair request.</p>
                <div class="divider"></div>
                <p class="mb-2"><strong class="text-accent">Workflow</strong></p>
                <p class="mb-0">Managers are notified when the alert is raised. From the alert detail page you can acknowledge it or convert it into an assigned work order.</p>
            </div></section>
        </div>
    </div>
</form>
