<?php
$isEdit = $plant !== null;
$action = $isEdit ? '/plants/' . (int) $plant['plant_id'] : '/plants';
$pageActions = '<a href="/plants" class="btn btn-ghost"><i class="bi bi-arrow-left"></i> Back to plants</a>';
?>
<?php \App\Core\View::partial('partials/page-header', ['pageTitle' => $pageTitle, 'pageSubtitle' => $pageSubtitle, 'pageActions' => $pageActions]); ?>

<div class="row g-4">
    <div class="col-lg-8">
        <section class="panel">
            <div class="panel-body">
                <form method="post" action="<?= e($action) ?>" novalidate>
                    <?= csrf_field() ?>
                    <div class="form-section">
                        <div class="form-section-title"><i class="bi bi-buildings"></i> Plant details</div>
                        <div class="form-grid">
                            <div class="col-span-6">
                                <label class="form-label" for="plant_name">Plant name</label>
                                <input type="text" class="form-control <?= has_error('plant_name') ? 'is-invalid' : '' ?>" id="plant_name" name="plant_name" value="<?= e(old('plant_name', $plant['plant_name'] ?? '')) ?>" maxlength="120" required>
                                <?php if (has_error('plant_name')): ?><div class="field-error"><?= e(error('plant_name')) ?></div><?php endif; ?>
                            </div>
                            <div class="col-span-6">
                                <label class="form-label" for="contact_no">Contact number</label>
                                <input type="text" class="form-control <?= has_error('contact_no') ? 'is-invalid' : '' ?>" id="contact_no" name="contact_no" value="<?= e(old('contact_no', $plant['contact_no'] ?? '')) ?>" maxlength="30" placeholder="+92 300 0000000">
                                <?php if (has_error('contact_no')): ?><div class="field-error"><?= e(error('contact_no')) ?></div><?php endif; ?>
                            </div>
                            <div class="col-span-12">
                                <label class="form-label" for="location">Location</label>
                                <input type="text" class="form-control <?= has_error('location') ? 'is-invalid' : '' ?>" id="location" name="location" value="<?= e(old('location', $plant['location'] ?? '')) ?>" maxlength="255" required>
                                <?php if (has_error('location')): ?><div class="field-error"><?= e(error('location')) ?></div><?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="form-actions">
                        <a href="/plants" class="btn btn-ghost">Cancel</a>
                        <button type="submit" class="btn btn-primary"><i class="bi <?= $isEdit ? 'bi-check2' : 'bi-plus-lg' ?>"></i> <?= $isEdit ? 'Save changes' : 'Create plant' ?></button>
                    </div>
                </form>
            </div>
        </section>
    </div>
    <div class="col-lg-4">
        <section class="panel">
            <div class="panel-header"><div class="panel-heading"><h2 class="panel-title">Plant identity</h2></div></div>
            <div class="panel-body">
                <p class="mb-3">Plants group machines by physical location. A plant can contain many machines, and each machine belongs to one plant.</p>
                <div class="detail-count">
                    <i class="bi bi-shield-check text-accent"></i> Referenced by machine records
                </div>
            </div>
        </section>
    </div>
</div>
