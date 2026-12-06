<?php
$isEdit = $type !== null;
$action = $isEdit ? '/maintenance-types/' . (int) $type['maintenance_type_id'] : '/maintenance-types';
?>
<?php \App\Core\View::partial('partials/page-header', ['pageTitle' => $pageTitle, 'pageSubtitle' => $pageSubtitle, 'pageActions' => '<a href="/maintenance-types" class="btn btn-ghost"><i class="bi bi-arrow-left"></i> Back</a>']); ?>
<div class="row g-4">
    <div class="col-lg-8">
        <section class="panel"><div class="panel-body">
            <form method="post" action="<?= e($action) ?>" novalidate>
                <?= csrf_field() ?>
                <div class="form-section">
                    <div class="form-section-title"><i class="bi bi-sliders2"></i> Service category</div>
                    <div class="form-grid">
                        <div class="col-span-6">
                            <label class="form-label" for="type_name">Type name</label>
                            <input type="text" class="form-control <?= has_error('type_name') ? 'is-invalid' : '' ?>" id="type_name" name="type_name" value="<?= e(old('type_name', $type['type_name'] ?? '')) ?>" maxlength="100" required>
                            <?php if (has_error('type_name')): ?><div class="field-error"><?= e(error('type_name')) ?></div><?php endif; ?>
                        </div>
                        <div class="col-span-12">
                            <label class="form-label" for="description">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="4"><?= e(old('description', $type['description'] ?? '')) ?></textarea>
                            <?php if (has_error('description')): ?><div class="field-error"><?= e(error('description')) ?></div><?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="form-actions">
                    <a href="/maintenance-types" class="btn btn-ghost">Cancel</a>
                    <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> <?= $isEdit ? 'Save changes' : 'Create type' ?></button>
                </div>
            </form>
        </div></section>
    </div>
    <div class="col-lg-4">
        <section class="panel"><div class="panel-body">
            <div class="section-title"><i class="bi bi-info-circle"></i> Usage rule</div>
            <p>Maintenance types describe the nature of the work. They are attached to schedules and work orders.</p>
            <p class="mb-0">A type cannot be deleted while schedules or work orders reference it.</p>
        </div></section>
    </div>
</div>
