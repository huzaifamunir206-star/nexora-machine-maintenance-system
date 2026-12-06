<?php
$total = (int) ($pagination['total'] ?? 0);
?>
<?php \App\Core\View::partial('partials/page-header', [
    'pageTitle' => $pageTitle,
    'pageSubtitle' => $pageSubtitle,
    'pageActions' => '<span class="badge-soft"><i class="bi bi-journal-text me-1"></i>' . $total . ' recorded</span>',
]); ?>

<form class="filter-card" method="get" action="/history">
    <div class="filter-bar">
        <div class="filter-grid">
            <div class="filter-search">
                <label class="form-label visually-hidden" for="historySearch">Search history</label>
                <div class="search-shell">
                    <i class="bi bi-search"></i>
                    <input id="historySearch" type="search" class="form-control" name="search" value="<?= e($filters['search'] ?? '') ?>" placeholder="Search activity, work order or machine">
                </div>
            </div>
            <div class="filter-item">
                <label class="form-label" for="historyType">Type</label>
                <select class="form-select" id="historyType" name="type">
                    <option value="">All types</option>
                    <?php foreach (['NOTE', 'INSPECTION', 'REPAIR', 'PART_REPLACEMENT', 'COMPLETION'] as $type): ?>
                        <option value="<?= e($type) ?>"<?= selected($type, $filters['type'] ?? '') ?>><?= e(activity_label($type)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-item">
                <label class="form-label" for="historyTechnician">User</label>
                <select class="form-select" id="historyTechnician" name="technician_id">
                    <option value="">All users</option>
                    <?php foreach ($users as $user): ?>
                        <option value="<?= (int) $user['user_id'] ?>"<?= selected($user['user_id'], $filters['technician_id'] ?? '') ?>><?= e($user['full_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-item">
                <label class="form-label" for="historyMachine">Machine</label>
                <select class="form-select" id="historyMachine" name="machine_id">
                    <option value="">All machines</option>
                    <?php foreach ($machines as $machine): ?>
                        <option value="<?= (int) $machine['machine_id'] ?>"<?= selected($machine['machine_id'], $filters['machine_id'] ?? '') ?>><?= e($machine['machine_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-item">
                <label class="form-label" for="historyPlant">Plant</label>
                <select class="form-select" id="historyPlant" name="plant_id">
                    <option value="">All plants</option>
                    <?php foreach ($plants as $plant): ?>
                        <option value="<?= (int) $plant['plant_id'] ?>"<?= selected($plant['plant_id'], $filters['plant_id'] ?? '') ?>><?= e($plant['plant_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-item">
                <label class="form-label" for="historyFrom">From</label>
                <input type="date" class="form-control" id="historyFrom" name="date_from" value="<?= e($filters['date_from'] ?? '') ?>">
            </div>
            <div class="filter-item">
                <label class="form-label" for="historyTo">To</label>
                <input type="date" class="form-control" id="historyTo" name="date_to" value="<?= e($filters['date_to'] ?? '') ?>">
            </div>
            <div class="filter-actions">
                <button class="btn btn-soft" type="submit"><i class="bi bi-funnel"></i> Filter</button>
                <a href="/history" class="btn btn-ghost"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </div>
    </div>
</form>

<section class="panel table-shell">
    <div class="panel-header">
        <div class="panel-heading">
            <h2 class="panel-title">Activity ledger</h2>
            <p class="panel-subtitle">Append-only history of maintenance execution</p>
        </div>
    </div>
    <?php if ($activities === []): ?>
        <?php \App\Core\View::partial('partials/empty-state', [
            'icon' => 'bi-clock-history',
            'title' => 'No maintenance history found',
            'message' => 'Activities are recorded as technicians work through assigned work orders.',
        ]); ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                <tr>
                    <th>Activity</th>
                    <th>Work order</th>
                    <th>Machine / plant</th>
                    <th>User</th>
                    <th>Type</th>
                    <th>Time</th>
                    <th>Recorded</th>
                    <th class="text-end">Open</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($activities as $activity): ?>
                    <tr>
                        <td>
                            <div class="cell-main">
                                <strong><?= e(truncate_text($activity['activity_description'], 72)) ?></strong>
                                <small><?= e(record_no('ACT', (int) $activity['activity_id'])) ?></small>
                            </div>
                        </td>
                        <td>
                            <div class="cell-main">
                                <strong><?= e($activity['work_order_title']) ?></strong>
                                <small><?= e(labelize($activity['work_status'])) ?></small>
                            </div>
                        </td>
                        <td>
                            <div class="cell-main">
                                <strong><?= e($activity['machine_name']) ?></strong>
                                <small><?= e($activity['plant_name']) ?></small>
                            </div>
                        </td>
                        <td><?= e($activity['full_name']) ?><br><small class="text-muted-soft"><?= e(role_label($activity['role'])) ?></small></td>
                        <td><span class="chip <?= e($activity['activity_type'] === 'COMPLETION' ? 'chip-success' : 'chip-info') ?>"><?= e(activity_label($activity['activity_type'])) ?></span></td>
                        <td><?= e(human_minutes($activity['time_spent_minutes'])) ?></td>
                        <td class="text-nowrap"><?= e(format_datetime($activity['activity_date'])) ?></td>
                        <td class="text-end"><a href="/work-orders/<?= (int) $activity['work_order_id'] ?>" class="btn btn-ghost btn-sm btn-icon"><i class="bi bi-arrow-right"></i></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php \App\Core\View::partial('partials/pagination', ['pagination' => $pagination]); ?>
    <?php endif; ?>
</section>
