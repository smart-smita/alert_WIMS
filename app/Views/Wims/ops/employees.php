<?= $this->extend('Wims/layout') ?>
<?= $this->section('breadcrumb_title_li') ?><li class="breadcrumb-item text-muted">Operations</li><li class="breadcrumb-item text-dark">Employees</li><?= $this->endSection() ?>
<?= $this->section('main_body') ?>
<?php if (session()->getFlashdata('success')): ?><div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div><?php endif; ?>
<div class="row g-4">
    <div class="col-lg-4"><div class="card shadow-sm"><div class="card-header"><h5 class="mb-0">Add Employee</h5></div><div class="card-body">
        <form method="post" action="<?= base_url('wims/ops/employees/store') ?>">
    <?= csrf_field() ?>
            <div class="mb-2"><label class="form-label">Warehouse</label><select name="warehouse_id" class="form-select"><?php foreach ($warehouses as $w): ?><option value="<?= (int) $w['id'] ?>"><?= esc(($w['warehouse_code'] ?? '') . ' - ' . ($w['warehouse_name'] ?? '')) ?></option><?php endforeach; ?></select></div>
            <div class="mb-2"><label class="form-label">Code</label><input type="text" name="employee_code" class="form-control" required /></div>
            <div class="mb-2"><label class="form-label">Full Name</label><input type="text" name="full_name" class="form-control" required /></div>
            <div class="mb-2"><label class="form-label">Collar Type</label><select name="collar_type" class="form-select"><option value="blue_collar">Blue Collar</option><option value="white_collar">White Collar</option></select></div>
            <div class="mb-2"><label class="form-label">Designation</label><input type="text" name="designation" class="form-control" value="Warehouse Operator" /></div>
            <div class="mb-2"><label class="form-label">Shift</label><select name="shift_id" class="form-select"><option value="">-- None --</option><?php foreach ($shifts as $s): ?><option value="<?= (int) $s['id'] ?>"><?= esc($s['name']) ?></option><?php endforeach; ?></select></div>
            <div class="form-check mb-2"><input type="checkbox" class="form-check-input" name="geofence_consent" value="1" id="geoCons" /><label class="form-check-label" for="geoCons">Geofence Consent Given</label></div>
            <button type="submit" class="btn btn-primary w-100">Save Employee</button>
        </form>
    </div></div></div>
    <div class="col-lg-8"><div class="card shadow-sm"><div class="card-header"><h5 class="mb-0">Staff Directory</h5></div><div class="card-body table-responsive">
        <table class="table table-hover"><thead><tr><th>Code</th><th>Name</th><th>Collar</th><th>Designation</th><th>Shift</th></tr></thead><tbody>
        <?php foreach ($employees as $e): ?><tr><td><code><?= esc($e['employee_code']) ?></code></td><td><?= esc($e['full_name']) ?></td><td><?= esc($e['collar_type']) ?></td><td><?= esc($e['designation']) ?></td><td><?= esc($e['shift_name'] ?? '-') ?></td></tr><?php endforeach; ?>
        </tbody></table>
    </div></div></div>
</div>
<?= $this->endSection() ?>
