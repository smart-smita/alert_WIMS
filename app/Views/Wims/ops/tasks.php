<?= $this->extend('Wims/layout') ?>
<?= $this->section('breadcrumb_title_li') ?><li class="breadcrumb-item text-muted">Operations</li><li class="breadcrumb-item text-dark">Task Board</li><?= $this->endSection() ?>
<?= $this->section('main_body') ?>
<?php if (session()->getFlashdata('success')): ?><div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div><?php endif; ?>
<?php if (session()->getFlashdata('error')): ?><div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div><?php endif; ?>
<div class="row g-4">
    <div class="col-lg-4"><div class="card shadow-sm"><div class="card-header"><h5 class="mb-0">Assign Task</h5></div><div class="card-body">
        <form method="post" action="<?= base_url('wims/ops/tasks/store') ?>">
    <?= csrf_field() ?>
            <div class="mb-2"><label class="form-label">Warehouse</label><select name="warehouse_id" class="form-select"><?php foreach ($warehouses as $w): ?><option value="<?= (int) $w['id'] ?>"><?= esc(($w['warehouse_code'] ?? '') . ' - ' . ($w['warehouse_name'] ?? '')) ?></option><?php endforeach; ?></select></div>
            <div class="mb-2"><label class="form-label">Task Type</label><select name="task_type" class="form-select"><?php foreach ($taskTypes as $tt): ?><option value="<?= esc($tt) ?>"><?= esc($tt) ?></option><?php endforeach; ?></select></div>
            <div class="mb-2"><label class="form-label">Assignee</label><select name="assigned_employee_id" class="form-select"><?php foreach ($employees as $e): ?><option value="<?= (int) $e['id'] ?>"><?= esc($e['full_name']) ?></option><?php endforeach; ?></select></div>
            <div class="mb-2"><label class="form-label">Title</label><input type="text" name="title" class="form-control" required /></div>
            <div class="mb-2"><label class="form-label">Target Qty</label><input type="number" step="0.01" name="target_qty" class="form-control" value="10" /></div>
            <button type="submit" class="btn btn-primary w-100">Assign Task</button>
        </form>
    </div></div></div>
    <div class="col-lg-8"><div class="card shadow-sm"><div class="card-header"><h5 class="mb-0">Tasks</h5></div><div class="card-body table-responsive">
        <table class="table table-hover"><thead><tr><th>Task #</th><th>Type</th><th>Title</th><th>Assignee</th><th>Qty</th><th>Rate/hr</th><th>Status</th></tr></thead><tbody>
        <?php foreach ($tasks as $t): ?><tr><td><code><?= esc($t['task_no']) ?></code></td><td><?= esc($t['task_type']) ?></td><td><?= esc($t['title']) ?></td><td><?= esc($t['employee_name']) ?></td><td><?= esc($t['completed_qty'] . '/' . $t['target_qty']) ?></td><td><?= esc($t['productivity_rate']) ?></td><td><span class="badge bg-secondary"><?= esc($t['status']) ?></span></td></tr><?php endforeach; ?>
        </tbody></table>
    </div></div></div>
</div>
<?= $this->endSection() ?>
