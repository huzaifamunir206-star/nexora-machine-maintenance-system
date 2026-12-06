<?php
$canManage = has_role('ADMIN', 'MANAGER');
$pageActions = $canManage ? '<a href="/schedules/create" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Create schedule</a>' : '';
?>
<?php \App\Core\View::partial('partials/page-header', ['pageTitle' => $pageTitle, 'pageSubtitle' => $pageSubtitle, 'pageActions' => $pageActions]); ?>

<form class="filter-card" method="get" action="/schedules">
    <div class="filter-bar">
        <div class="filter-grid">
            <div class="filter-search">
                <label class="form-label visually-hidden" for="scheduleSearch">Search schedules</label>
                <div class="search-shell">
                    <i class="bi bi-search"></i>
                    <input id="scheduleSearch" type="search" class="form-control" name="search" value="<?= e($filters['search'] ?? '') ?>" placeholder="Search schedule or machine">
                </div>
            </div>
            <div class="filter-item">
                <label class="form-label" for="schedulePlant">Plant</label>
                <select class="form-select" id="schedulePlant" name="plant_id">
                    <option value="">All plants</option>
                    <?php foreach ($plants as $plant): ?>
                        <option value="<?= (int) $plant['plant_id'] ?>"<?= selected($plant['plant_id'], $filters['plant_id'] ?? '') ?>><?= e($plant['plant_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-item">
                <label class="form-label" for="scheduleMachine">Machine</label>
                <select class="form-select" id="scheduleMachine" name="machine_id">
                    <option value="">All machines</option>
                    <?php foreach ($machines as $machine): ?>
                        <option value="<?= (int) $machine['machine_id'] ?>"<?= selected($machine['machine_id'], $filters['machine_id'] ?? '') ?>><?= e($machine['machine_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-item">
                <label class="form-label" for="scheduleType">Type</label>
                <select class="form-select" id="scheduleType" name="maintenance_type_id">
                    <option value="">All types</option>
                    <?php foreach ($types as $type): ?>
                        <option value="<?= (int) $type['maintenance_type_id'] ?>"<?= selected($type['maintenance_type_id'], $filters['maintenance_type_id'] ?? '') ?>><?= e($type['type_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-item">
                <label class="form-label" for="scheduleStatus">Status</label>
                <select class="form-select" id="scheduleStatus" name="status">
                    <option value="">All statuses</option>
                    <?php foreach (['ACTIVE', 'PAUSED', 'COMPLETED', 'CANCELLED'] as $status): ?>
                        <option value="<?= e($status) ?>"<?= selected($status, $filters['status'] ?? '') ?>><?= e(labelize($status)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-item">
                <label class="form-label" for="scheduleDue">Due</label>
                <select class="form-select" id="scheduleDue" name="due">
                    <option value="">Any date</option>
                    <option value="overdue"<?= selected('overdue', $filters['due'] ?? '') ?>>Overdue</option>
                    <option value="today"<?= selected('today', $filters['due'] ?? '') ?>>Due today</option>
                    <option value="upcoming"<?= selected('upcoming', $filters['due'] ?? '') ?>>Next 30 days</option>
                </select>
            </div>
            <div class="filter-actions">
                <button class="btn btn-soft" type="submit"><i class="bi bi-funnel"></i> Filter</button>
                <a href="/schedules" class="btn btn-ghost"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </div>
    </div>
</form>

<section class="panel table-shell">
    <div class="panel-header">
        <div class="panel-heading">
            <h2 class="panel-title">Service plan</h2>
            <p class="panel-subtitle"><?= (int) ($pagination['total'] ?? 0) ?> schedule<?= (int) ($pagination['total'] ?? 0) === 1 ? '' : 's' ?> matching the current view</p>
        </div>
    </div>
    <?php if ($schedules === []): ?>
        <?php \App\Core\View::partial('partials/empty-state', [
            'icon' => 'bi-calendar2-week',
            'title' => 'No schedules found',
            'message' => 'Create a maintenance schedule to activate automatic alert generation.',
            'action' => $canManage ? '<a href="/schedules/create" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Create schedule</a>' : '',
        ]); ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                <tr>
                    <th>Schedule</th>
                    <th>Machine / plant</th>
                    <th>Type</th>
                    <th>Frequency</th>
                    <th>Next due</th>
                    <th>Reminder</th>
                    <th>Alerts</th>
                    <th>Status</th>
                    <th class="text-end">Open</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($schedules as $schedule): ?>
                    <tr>
                        <td>
                            <div class="cell-main">
                                <strong><?= e($schedule['schedule_name']) ?></strong>
                                <small><?= e(record_no('SCH', (int) $schedule['schedule_id'])) ?></small>
                            </div>
                        </td>
                        <td>
                            <div class="cell-main">
                                <strong><?= e($schedule['machine_name']) ?></strong>
                                <small><?= e($schedule['plant_name']) ?></small>
                            </div>
                        </td>
                        <td><?= e($schedule['maintenance_type']) ?></td>
                        <td><?= $schedule['frequency_value'] ? e($schedule['frequency_value'] . ' ' . strtolower($schedule['frequency_unit'])) : 'One-time' ?></td>
                        <td class="text-nowrap <?= is_overdue($schedule['next_due_date']) ? 'text-danger-soft' : '' ?>"><?= e(format_date($schedule['next_due_date'])) ?></td>
                        <td><?= (int) $schedule['reminder_days'] ?> days</td>
                        <td><span class="badge-soft <?= (int) $schedule['open_alert_count'] > 0 ? 'text-danger-soft' : '' ?>"><?= (int) $schedule['open_alert_count'] ?></span></td>
                        <td><span class="chip <?= e(status_class($schedule['schedule_status'])) ?>"><?= e(labelize($schedule['schedule_status'])) ?></span></td>
                        <td class="text-end"><a href="/schedules/<?= (int) $schedule['schedule_id'] ?>" class="btn btn-ghost btn-sm btn-icon"><i class="bi bi-arrow-right"></i></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php \App\Core\View::partial('partials/pagination', ['pagination' => $pagination]); ?>
    <?php endif; ?>
</section>
