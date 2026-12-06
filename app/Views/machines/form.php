<?php
$isEdit = $machine !== null;
$action = $isEdit ? '/machines/' . (int) $machine['machine_id'] : '/machines';
?>
<?php \App\Core\View::partial('partials/page-header', [
    'pageTitle' => $pageTitle,
    'pageSubtitle' => $pageSubtitle,
    'pageActions' => '<a href="' . ($isEdit ? '/machines/' . (int) $machine['machine_id'] : '/machines') . '" class="btn btn-ghost"><i class="bi bi-arrow-left"></i> Back</a>',
]); ?>

<form method="post" action="<?= e($action) ?>" novalidate>
    <?= csrf_field() ?>
    <div class="row g-4">
        <div class="col-lg-8">
            <section class="panel">
                <div class="panel-body">
                    <div class="form-section">
                        <div class="form-section-title"><i class="bi bi-cpu"></i> Asset identity</div>
                        <div class="form-grid">
                            <div class="col-span-8">
                                <label class="form-label" for="machine_name">Machine name</label>
                                <input type="text" class="form-control <?= has_error('machine_name') ? 'is-invalid' : '' ?>" id="machine_name" name="machine_name" value="<?= e(old('machine_name', $machine['machine_name'] ?? '')) ?>" maxlength="120" required>
                                <?php if (has_error('machine_name')): ?><div class="field-error"><?= e(error('machine_name')) ?></div><?php endif; ?>
                            </div>
                            <div class="col-span-4">
                                <label class="form-label" for="serial_no">Serial number</label>
                                <input type="text" class="form-control <?= has_error('serial_no') ? 'is-invalid' : '' ?>" id="serial_no" name="serial_no" value="<?= e(old('serial_no', $machine['serial_no'] ?? '')) ?>" maxlength="100" required>
                                <?php if (has_error('serial_no')): ?><div class="field-error"><?= e(error('serial_no')) ?></div><?php endif; ?>
                            </div>
                            <div class="col-span-6">
                                <label class="form-label" for="plant_id">Plant</label>
                                <select class="form-select <?= has_error('plant_id') ? 'is-invalid' : '' ?>" id="plant_id" name="plant_id" required>
                                    <option value="">Select plant</option>
                                    <?php foreach ($plants as $plant): ?>
                                        <option value="<?= (int) $plant['plant_id'] ?>"<?= selected($plant['plant_id'], old('plant_id', $machine['plant_id'] ?? '')) ?>><?= e($plant['plant_name']) ?> · <?= e($plant['location']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (has_error('plant_id')): ?><div class="field-error"><?= e(error('plant_id')) ?></div><?php endif; ?>
                            </div>
                            <div class="col-span-6">
                                <label class="form-label" for="machine_type_id">Machine type</label>
                                <select class="form-select <?= has_error('machine_type_id') ? 'is-invalid' : '' ?>" id="machine_type_id" name="machine_type_id" required>
                                    <option value="">Select type</option>
                                    <?php foreach ($types as $type): ?>
                                        <option value="<?= (int) $type['machine_type_id'] ?>"<?= selected($type['machine_type_id'], old('machine_type_id', $machine['machine_type_id'] ?? '')) ?>><?= e($type['type_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (has_error('machine_type_id')): ?><div class="field-error"><?= e(error('machine_type_id')) ?></div><?php endif; ?>
                            </div>
                            <div class="col-span-6">
                                <label class="form-label" for="installation_date">Installation date</label>
                                <input type="date" class="form-control <?= has_error('installation_date') ? 'is-invalid' : '' ?>" id="installation_date" name="installation_date" value="<?= e(old('installation_date', date_input($machine['installation_date'] ?? ''))) ?>">
                                <?php if (has_error('installation_date')): ?><div class="field-error"><?= e(error('installation_date')) ?></div><?php endif; ?>
                            </div>
                            <div class="col-span-6">
                                <label class="form-label" for="machine_status">Machine status</label>
                                <select class="form-select <?= has_error('machine_status') ? 'is-invalid' : '' ?>" id="machine_status" name="machine_status">
                                    <?php foreach ($statuses as $status): ?>
                                        <option value="<?= e($status) ?>"<?= selected($status, old('machine_status', $machine['machine_status'] ?? 'OPERATIONAL')) ?>><?= e(labelize($status)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (has_error('machine_status')): ?><div class="field-error"><?= e(error('machine_status')) ?></div><?php endif; ?>
                            </div>
                            <div class="col-span-12">
                                <label class="form-label" for="notes">Operational notes</label>
                                <textarea class="form-control" id="notes" name="notes" rows="4" placeholder="Nameplate data, operating context, special instructions…"><?= e(old('notes', $machine['notes'] ?? '')) ?></textarea>
                                <?php if (has_error('notes')): ?><div class="field-error"><?= e(error('notes')) ?></div><?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>
        <div class="col-lg-4">
            <section class="panel">
                <div class="panel-header"><div class="panel-heading"><h2 class="panel-title">Asset rules</h2></div></div>
                <div class="panel-body">
                    <p>Serial numbers are unique across the system. Each machine belongs to one plant and one machine type.</p>
                    <div class="divider"></div>
                    <p class="mb-2"><strong class="text-accent">Retiring an asset</strong></p>
                    <p class="mb-0">Set the status to Retired only after active schedules are paused or cancelled and active work orders are closed. History is preserved.</p>
                </div>
            </section>
        </div>
    </div>
    <div class="form-actions mt-4">
        <a href="<?= $isEdit ? '/machines/' . (int) $machine['machine_id'] : '/machines' ?>" class="btn btn-ghost">Cancel</a>
        <button type="submit" class="btn btn-primary"><i class="bi bi-check2"></i> <?= $isEdit ? 'Save machine' : 'Register machine' ?></button>
    </div>
</form>
