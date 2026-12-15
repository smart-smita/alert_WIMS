<?= $this->extend('Wims/layout') ?>
<?= $this->section('breadcrumb_title_li') ?><li class="breadcrumb-item text-muted">Operations</li><li class="breadcrumb-item text-dark">Equipment</li><?= $this->endSection() ?>
<?= $this->section('main_body') ?>
<?php if (session()->getFlashdata('success')): ?><div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div><?php endif; ?>
<?php if (session()->getFlashdata('error')): ?><div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div><?php endif; ?>
<div class="row g-4">
    <div class="col-lg-4"><div class="card shadow-sm"><div class="card-header"><h5 class="mb-0">Register Equipment</h5></div><div class="card-body">
        <form method="post" action="<?= base_url('wims/ops/equipment/store') ?>">
    <?= csrf_field() ?>
            <div class="mb-3"><label class="form-label">Warehouse</label><select name="warehouse_id" class="form-select"><?php foreach ($warehouses as $w): ?><option value="<?= (int) $w['id'] ?>"><?= esc(($w['warehouse_code'] ?? '') . ' - ' . ($w['warehouse_name'] ?? '')) ?></option><?php endforeach; ?></select></div>
            <div class="mb-3"><label class="form-label">Type</label><select name="equipment_type_id" class="form-select"><?php foreach ($types as $t): ?><option value="<?= (int) $t['id'] ?>"><?= esc($t['name']) ?></option><?php endforeach; ?></select></div>
            <div class="mb-3"><label class="form-label">Asset Code</label><input type="text" name="asset_code" class="form-control" required /></div>
            <div class="mb-3"><label class="form-label">Name</label><input type="text" name="name" class="form-control" required /></div>
            <button type="submit" class="btn btn-primary w-100">Register Equipment</button>
        </form>
    </div></div></div>
    <div class="col-lg-8"><div class="card shadow-sm"><div class="card-header"><h5 class="mb-0">Equipment Register</h5></div><div class="card-body table-responsive">
        <table class="table table-hover"><thead><tr><th>Asset</th><th>Name</th><th>Type</th><th>Status</th><th>Next Maint.</th></tr></thead><tbody>
        <?php foreach ($equipment as $e): ?><tr><td><code><?= esc($e['asset_code']) ?></code></td><td><?= esc($e['name']) ?></td><td><?= esc($e['type_name'] ?? '-') ?></td><td><span class="badge bg-info text-dark"><?= esc($e['status']) ?></span></td><td><?= esc($e['next_maintenance_at'] ?? '-') ?></td></tr><?php endforeach; ?>
        </tbody></table>
    </div></div></div>
</div>
<?= $this->endSection() ?>
