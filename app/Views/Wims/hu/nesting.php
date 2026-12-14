<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Handling Units</li>
<li class="breadcrumb-item text-dark">Nesting (Pack &amp; Unpack)</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header"><h5 class="card-title mb-0">Pack Child HU into Parent HU</h5></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/handling-units/pack') ?>
    <?= csrf_field() ?>">
                    <div class="mb-3">
                        <label class="form-label">Child HU</label>
                        <select name="child_hu_id" class="form-select" required>
                            <?php foreach ($units as $u): ?>
                                <option value="<?= (int) $u['id'] ?>"><?= esc($u['hu_no'] . ' (' . ($u['hu_type_name'] ?? '') . ')') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Parent HU</label>
                        <select name="parent_hu_id" class="form-select" required>
                            <?php foreach ($units as $u): ?>
                                <option value="<?= (int) $u['id'] ?>"><?= esc($u['hu_no'] . ' (' . ($u['hu_type_name'] ?? '') . ')') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary">Pack Child into Parent</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header"><h5 class="card-title mb-0">Unpack Child HU</h5></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/handling-units/unpack') ?>
    <?= csrf_field() ?>">
                    <div class="mb-3">
                        <label class="form-label">Packed Child HU</label>
                        <select name="child_hu_id" class="form-select" required>
                            <?php foreach ($units as $u): ?>
                                <?php if (!empty($u['parent_hu_id'])): ?>
                                    <option value="<?= (int) $u['id'] ?>"><?= esc($u['hu_no'] . ' (in ' . ($u['parent_hu_no'] ?? '') . ')') ?></option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Destination Position (optional)</label>
                        <select name="to_position_id" class="form-select">
                            <option value="">-- Keep Current Position --</option>
                            <?php foreach ($positions as $p): ?>
                                <option value="<?= (int) $p['id'] ?>"><?= esc($p['location_code']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-warning">Unpack Child HU</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
