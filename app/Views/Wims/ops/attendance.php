<?= $this->extend('Wims/layout') ?>
<?= $this->section('breadcrumb_title_li') ?><li class="breadcrumb-item text-muted">Operations</li><li class="breadcrumb-item text-dark">Attendance</li><?= $this->endSection() ?>
<?= $this->section('main_body') ?>
<?php if (session()->getFlashdata('success')): ?><div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div><?php endif; ?>
<?php if (session()->getFlashdata('error')): ?><div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div><?php endif; ?>
<div class="row g-4 mb-4">
    <div class="col-md-6"><div class="card shadow-sm"><div class="card-header"><h5 class="mb-0">Check-In</h5></div><div class="card-body">
        <form method="post" action="<?= base_url('wims/ops/attendance/checkin') ?>" class="row g-2">
    <?= csrf_field() ?>
            <div class="col-12"><select name="employee_id" class="form-select"><?php foreach ($employees as $e): ?><option value="<?= (int) $e['id'] ?>"><?= esc($e['employee_code'] . ' - ' . $e['full_name']) ?></option><?php endforeach; ?></select></div>
            <div class="col-12"><input type="text" name="check_in_at" class="form-control" value="<?= gmdate('Y-m-d H:i:s') ?>" /></div>
            <div class="col-12"><button type="submit" class="btn btn-success w-100">Check In</button></div>
        </form>
    </div></div></div>
    <div class="col-md-6"><div class="card shadow-sm"><div class="card-header"><h5 class="mb-0">Check-Out</h5></div><div class="card-body">
        <form method="post" action="<?= base_url('wims/ops/attendance/checkout') ?>" class="row g-2">
    <?= csrf_field() ?>
            <div class="col-12"><select name="employee_id" class="form-select"><?php foreach ($employees as $e): ?><option value="<?= (int) $e['id'] ?>"><?= esc($e['employee_code'] . ' - ' . $e['full_name']) ?></option><?php endforeach; ?></select></div>
            <div class="col-6"><input type="text" name="check_out_at" class="form-control" value="<?= gmdate('Y-m-d H:i:s') ?>" /></div>
            <div class="col-6"><input type="number" name="break_minutes" class="form-control" value="30" placeholder="Break mins" /></div>
            <div class="col-12"><button type="submit" class="btn btn-primary w-100">Check Out</button></div>
        </form>
    </div></div></div>
</div>
<div class="card shadow-sm"><div class="card-header"><h5 class="mb-0">Attendance Logs</h5></div><div class="card-body table-responsive">
    <table class="table table-sm table-striped"><thead><tr><th>Date</th><th>Employee</th><th>In</th><th>Out</th><th>Late</th><th>OT</th><th>Geofence</th></tr></thead><tbody>
    <?php foreach ($logs as $l): ?><tr><td><?= esc($l['work_date']) ?></td><td><?= esc($l['full_name']) ?></td><td><?= esc($l['check_in_at']) ?></td><td><?= esc($l['check_out_at'] ?? '-') ?></td><td><?= (int) $l['late_minutes'] ?>m</td><td><?= (int) $l['overtime_minutes'] ?>m</td><td><?= esc($l['geofence_status']) ?></td></tr><?php endforeach; ?>
    </tbody></table>
</div></div>
<?= $this->endSection() ?>
