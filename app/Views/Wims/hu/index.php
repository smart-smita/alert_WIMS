<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Handling Units</li>
<li class="breadcrumb-item text-dark">List &amp; Create</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-header"><h5 class="card-title mb-0">Create Handling Unit</h5></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/handling-units/store') ?>">
    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label">Warehouse</label>
                        <select name="warehouse_id" class="form-select" required>
                            <?php foreach ($warehouses as $w): ?>
                                <option value="<?= (int) $w['id'] ?>"><?= esc(($w['warehouse_code'] ?? '') . ' - ' . ($w['warehouse_name'] ?? '')) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">HU Type</label>
                        <select name="hu_type_id" class="form-select" required>
                            <?php foreach ($huTypes as $t): ?>
                                <option value="<?= (int) $t['id'] ?>"><?= esc($t['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">HU Number (optional, auto if blank)</label>
                        <input type="text" name="hu_no" class="form-control" placeholder="HU-20261214-001" />
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Initial Position (optional)</label>
                        <select name="current_position_id" class="form-select">
                            <option value="">-- Unassigned --</option>
                            <?php foreach ($positions as $p): ?>
                                <option value="<?= (int) $p['id'] ?>"><?= esc($p['location_code']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="generate_sscc" value="1" id="genSscc" checked />
                        <label class="form-check-label" for="genSscc">Generate GS1 SSCC-18 (if company prefix configured)</label>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Create Handling Unit</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Handling Units</h5>
                <div class="d-flex gap-2">
                    <a href="<?= base_url('wims/handling-units/scan') ?>" class="btn btn-sm btn-outline-primary">Scan Screen</a>
                    <a href="<?= base_url('wims/handling-units/nesting') ?>" class="btn btn-sm btn-outline-secondary">Nesting</a>
                    <a href="<?= base_url('wims/handling-units/labels') ?>" class="btn btn-sm btn-outline-dark">Labels</a>
                </div>
            </div>
            <div class="card-body table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>HU No</th>
                            <th>Type</th>
                            <th>SSCC</th>
                            <th>Parent HU</th>
                            <th>Location</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($units as $u): ?>
                        <tr>
                            <td><strong><?= esc($u['hu_no']) ?></strong></td>
                            <td><?= esc($u['hu_type_name'] ?? '-') ?></td>
                            <td><code><?= esc($u['sscc'] ?: 'INTERNAL') ?></code></td>
                            <td><?= esc($u['parent_hu_no'] ?? '-') ?></td>
                            <td><?= esc($u['location_code'] ?? 'UNASSIGNED') ?></td>
                            <td><span class="badge bg-info text-dark"><?= esc($u['status']) ?></span></td>
                            <td>
                                <a href="<?= base_url('wims/handling-units/' . (int) $u['id'] . '/timeline') ?>" class="btn btn-xs btn-light-primary">Timeline</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($units === []): ?>
                        <tr><td colspan="7" class="text-center text-muted">No handling units yet.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
