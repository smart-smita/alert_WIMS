<?= $this->extend('Wims/layout') ?>
<?= $this->section('breadcrumb_title_li') ?><li class="breadcrumb-item text-muted">Operations</li><li class="breadcrumb-item text-dark">Shifts</li><?= $this->endSection() ?>
<?= $this->section('main_body') ?>
<?php if (session()->getFlashdata('success')): ?><div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div><?php endif; ?>
<div class="row g-4">
    <div class="col-lg-4"><div class="card shadow-sm"><div class="card-header"><h5 class="mb-0">Create Shift</h5></div><div class="card-body">
        <form method="post" action="<?= base_url('wims/ops/shifts/store') ?>">
    <?= csrf_field() ?>
            <div class="mb-2"><label class="form-label">Warehouse</label><select name="warehouse_id" class="form-select"><?php foreach ($warehouses as $w): ?><option value="<?= (int) $w['id'] ?>"><?= esc(($w['warehouse_code'] ?? '') . ' - ' . ($w['warehouse_name'] ?? '')) ?></option><?php endforeach; ?></select></div>
            <div class="mb-2"><label class="form-label">Code</label><input type="text" name="code" class="form-control" required /></div>
            <div class="mb-2"><label class="form-label">Name</label><input type="text" name="name" class="form-control" required /></div>
            <div class="mb-2"><label class="form-label">Start Time</label><input type="time" name="start_time" class="form-control" value="09:00" /></div>
            <div class="mb-2"><label class="form-label">End Time</label><input type="time" name="end_time" class="form-control" value="17:00" /></div>
            <div class="mb-2"><label class="form-label">Weekly Off</label><input type="text" name="weekly_off_day" class="form-control" value="Sunday" /></div>
            <button type="submit" class="btn btn-primary w-100">Create Shift</button>
        </form>
    </div></div></div>
    <div class="col-lg-8"><div class="card shadow-sm"><div class="card-header"><h5 class="mb-0">Shifts</h5></div><div class="card-body table-responsive">
        <table class="table table-hover"><thead><tr><th>Code</th><th>Name</th><th>Hours</th><th>Grace</th><th>Weekly Off</th></tr></thead><tbody>
        <?php foreach ($shifts as $s): ?><tr><td><code><?= esc($s['code']) ?></code></td><td><?= esc($s['name']) ?></td><td><?= esc($s['start_time'] . ' - ' . $s['end_time']) ?></td><td><?= (int) $s['grace_minutes'] ?>m</td><td><?= esc($s['weekly_off_day']) ?></td></tr><?php endforeach; ?>
        </tbody></table>
    </div></div></div>
</div>
<?= $this->endSection() ?>
