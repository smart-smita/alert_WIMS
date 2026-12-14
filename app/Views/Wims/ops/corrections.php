<?= $this->extend('Wims/layout') ?>
<?= $this->section('breadcrumb_title_li') ?><li class="breadcrumb-item text-muted">Operations</li><li class="breadcrumb-item text-dark">Attendance Corrections</li><?= $this->endSection() ?>
<?= $this->section('main_body') ?>
<?php if (session()->getFlashdata('success')): ?><div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div><?php endif; ?>
<?php if (session()->getFlashdata('error')): ?><div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div><?php endif; ?>
<div class="row g-4">
    <div class="col-lg-4"><div class="card shadow-sm"><div class="card-header"><h5 class="mb-0">Request Correction</h5></div><div class="card-body">
        <form method="post" action="<?= base_url('wims/ops/corrections/store') ?>">
    <?= csrf_field() ?>
            <div class="mb-2"><label class="form-label">Attendance Log</label><select name="attendance_log_id" class="form-select"><?php foreach ($logs as $l): ?><option value="<?= (int) $l['id'] ?>"><?= esc($l['work_date'] . ' - ' . $l['full_name']) ?></option><?php endforeach; ?></select></div>
            <div class="mb-2"><label class="form-label">Corrected Check-In</label><input type="text" name="requested_check_in_at" class="form-control" placeholder="YYYY-MM-DD HH:MM:SS" /></div>
            <div class="mb-2"><label class="form-label">Corrected Check-Out</label><input type="text" name="requested_check_out_at" class="form-control" placeholder="YYYY-MM-DD HH:MM:SS" /></div>
            <div class="mb-2"><label class="form-label">Reason</label><input type="text" name="reason" class="form-control" required /></div>
            <button type="submit" class="btn btn-primary w-100">Submit Request</button>
        </form>
    </div></div></div>
    <div class="col-lg-8"><div class="card shadow-sm"><div class="card-header"><h5 class="mb-0">Supervisor Approval Queue</h5></div><div class="card-body table-responsive">
        <table class="table table-hover"><thead><tr><th>Employee</th><th>Reason</th><th>Status</th><th>Action</th></tr></thead><tbody>
        <?php foreach ($corrections as $c): ?><tr><td><?= esc($c['full_name']) ?></td><td><?= esc($c['reason']) ?></td><td><span class="badge bg-info text-dark"><?= esc($c['status']) ?></span></td><td><?php if ($c['status'] === 'pending'): ?><form method="post" action="<?= base_url('wims/ops/corrections/' . (int) $c['id'] . '/approve') ?>">
    <?= csrf_field() ?><button type="submit" class="btn btn-sm btn-success">Approve</button></form><?php endif; ?></td></tr><?php endforeach; ?>
        </tbody></table>
    </div></div></div>
</div>
<?= $this->endSection() ?>
