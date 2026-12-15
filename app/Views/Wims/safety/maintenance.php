<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Rack Safety</li>
<li class="breadcrumb-item text-dark">Maintenance &amp; Clearance</li>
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
        <div class="card shadow-sm mb-4">
            <div class="card-header"><h5 class="card-title mb-0">Assign Maintenance</h5></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/safety/maintenance/store') ?>">
    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label">Warehouse</label>
                        <select name="warehouse_id" class="form-select" required>
                            <?php foreach ($warehouses as $w): ?><option value="<?= (int) $w['id'] ?>"><?= esc(($w['warehouse_code'] ?? '') . ' - ' . ($w['warehouse_name'] ?? '')) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Rack</label>
                        <select name="rack_id" class="form-select" required>
                            <?php foreach ($racks as $r): ?><option value="<?= (int) $r['id'] ?>"><?= esc($r['rack_code'] . ' (' . ($r['inspection_status'] ?? 'valid') . ')') ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3"><label class="form-label">Repair Description</label><textarea name="description" class="form-control" rows="2" required></textarea></div>
                    <div class="mb-3"><label class="form-label">Estimated Cost</label><input type="number" step="0.01" name="repair_cost" class="form-control" value="0.00" /></div>
                    <button type="submit" class="btn btn-primary w-100">Create Work Order</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header"><h5 class="card-title mb-0">Work Orders &amp; Authorised Safety Clearance</h5></div>
            <div class="card-body table-responsive">
                <table class="table table-hover align-middle">
                    <thead><tr><th>WO #</th><th>Rack</th><th>Cost</th><th>WO Status</th><th>Rack Status</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($orders as $o): ?>
                        <tr>
                            <td><code><?= esc($o['work_order_no']) ?></code></td>
                            <td><?= esc($o['rack_code'] ?? '-') ?></td>
                            <td><?= esc($o['repair_cost']) ?></td>
                            <td><span class="badge bg-secondary"><?= esc($o['status']) ?></span></td>
                            <td><span class="badge <?= ($o['rack_status'] ?? '') === 'blocked' ? 'bg-danger' : 'bg-success' ?>"><?= esc($o['rack_status'] ?? 'valid') ?></span></td>
                            <td>
                                <?php if ($o['status'] !== 'completed'): ?>
                                    <form method="post" action="<?= base_url('wims/safety/maintenance/' . (int) $o['id'] . '/complete') ?>" class="d-inline">
    <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-primary">Complete Repair</button>
                                    </form>
                                <?php elseif (($o['rack_status'] ?? '') === 'blocked'): ?>
                                    <form method="post" action="<?= base_url('wims/safety/rack/' . (int) $o['rack_id'] . '/clear') ?>" class="d-flex gap-1">
    <?= csrf_field() ?>
                                        <input type="text" name="reason" class="form-control form-control-sm" placeholder="Clearance reason" required />
                                        <button type="submit" class="btn btn-sm btn-success">Verify &amp; Clear</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
