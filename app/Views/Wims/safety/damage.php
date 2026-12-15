<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Rack Safety</li>
<li class="breadcrumb-item text-dark">Damage Reports</li>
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
            <div class="card-header"><h5 class="card-title mb-0">Report Damage</h5></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/safety/damage/store') ?>">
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
                            <?php foreach ($racks as $r): ?><option value="<?= (int) $r['id'] ?>"><?= esc($r['rack_code']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Position (optional)</label>
                        <select name="position_id" class="form-select">
                            <option value="">-- Whole Rack --</option>
                            <?php foreach ($positions as $p): ?><option value="<?= (int) $p['id'] ?>"><?= esc($p['location_code']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3"><label class="form-label">Category</label><input type="text" name="category" class="form-control" value="Beam / Upright" required /></div>
                    <div class="mb-3">
                        <label class="form-label">Severity (Critical auto-blocks)</label>
                        <select name="severity" class="form-select">
                            <?php foreach ($severities as $s): ?><option value="<?= esc($s) ?>"><?= esc($s) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="3" required></textarea></div>
                    <button type="submit" class="btn btn-danger w-100">Submit Damage Report</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header"><h5 class="card-title mb-0">Damage Reports</h5></div>
            <div class="card-body table-responsive">
                <table class="table table-hover">
                    <thead><tr><th>Rack / Position</th><th>Category</th><th>Severity</th><th>Description</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($reports as $rep): ?>
                        <tr>
                            <td><?= esc(($rep['rack_code'] ?? '-') . ($rep['location_code'] ? ' / ' . $rep['location_code'] : '')) ?></td>
                            <td><?= esc($rep['category']) ?></td>
                            <td><span class="badge <?= $rep['severity'] === 'Critical' ? 'bg-danger' : 'bg-warning text-dark' ?>"><?= esc($rep['severity']) ?></span></td>
                            <td><?= esc($rep['description']) ?></td>
                            <td><?= esc($rep['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
