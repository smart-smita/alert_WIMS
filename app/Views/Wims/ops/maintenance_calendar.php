<?= $this->extend('Wims/layout') ?>
<?= $this->section('breadcrumb_title_li') ?><li class="breadcrumb-item text-muted">Operations</li><li class="breadcrumb-item text-dark">Maintenance Calendar</li><?= $this->endSection() ?>
<?= $this->section('main_body') ?>
<?php if (session()->getFlashdata('success')): ?><div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div><?php endif; ?>
<?php if (!empty($alerts)): ?><div class="alert alert-warning"><strong>Due Maintenance Alerts:</strong> <?= count($alerts) ?> plan(s) due within 7 days.</div><?php endif; ?>
<div class="row g-4">
    <div class="col-lg-4"><div class="card shadow-sm"><div class="card-header"><h5 class="mb-0">Schedule Maintenance Plan</h5></div><div class="card-body">
        <form method="post" action="<?= base_url('wims/ops/maintenance-calendar/store') ?>">
    <?= csrf_field() ?>
            <div class="mb-3"><label class="form-label">Equipment</label><select name="equipment_id" class="form-select"><?php foreach ($equipment as $e): ?><option value="<?= (int) $e['id'] ?>"><?= esc($e['asset_code'] . ' - ' . $e['name']) ?></option><?php endforeach; ?></select></div>
            <div class="mb-3"><label class="form-label">Plan Title</label><input type="text" name="plan_title" class="form-control" value="Preventive Service" required /></div>
            <div class="mb-3"><label class="form-label">Interval (days)</label><input type="number" name="interval_days" class="form-control" value="30" /></div>
            <div class="mb-3"><label class="form-label">Next Due Date</label><input type="date" name="next_due_date" class="form-control" value="<?= gmdate('Y-m-d', strtotime('+7 days')) ?>" /></div>
            <button type="submit" class="btn btn-primary w-100">Save Plan</button>
        </form>
    </div></div></div>
    <div class="col-lg-8"><div class="card shadow-sm"><div class="card-header"><h5 class="mb-0">Scheduled Maintenance</h5></div><div class="card-body table-responsive">
        <table class="table table-hover"><thead><tr><th>Asset</th><th>Plan</th><th>Interval</th><th>Next Due</th><th>Status</th></tr></thead><tbody>
        <?php foreach ($plans as $p): ?><tr><td><?= esc($p['asset_code'] . ' - ' . $p['equipment_name']) ?></td><td><?= esc($p['plan_title']) ?></td><td><?= (int) $p['interval_days'] ?>d</td><td><?= esc($p['next_due_date']) ?></td><td><?= esc($p['status']) ?></td></tr><?php endforeach; ?>
        </tbody></table>
    </div></div></div>
</div>
<?= $this->endSection() ?>
