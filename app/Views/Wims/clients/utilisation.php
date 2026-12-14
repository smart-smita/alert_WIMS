<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Clients &amp; Space</li>
<li class="breadcrumb-item text-dark">Client Utilisation</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?= view('Wims/_alerts') ?>

<div class="card mb-5">
    <div class="card-body">
        <form method="get" action="<?= base_url('wims/client-utilisation') ?>" class="row g-3 align-items-end">
            <div class="col-md-5">
                <label class="fs-8">Client</label>
                <select name="client_id" class="form-select form-select-sm">
                    <?php foreach ($clients as $c): ?>
                        <option value="<?= (int) $c['id'] ?>" <?= $clientId == $c['id'] ? 'selected' : '' ?>><?= esc($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-5">
                <label class="fs-8">Warehouse</label>
                <select name="warehouse_id" class="form-select form-select-sm">
                    <?php foreach ($warehouses as $w): ?>
                        <option value="<?= (int) $w['id'] ?>" <?= $whId == $w['id'] ? 'selected' : '' ?>><?= esc($w['warehouse_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-sm btn-primary w-100">Calculate</button>
            </div>
        </form>
    </div>
</div>

<?php if ($measures !== null): ?>
    <div class="row g-4">
        <div class="col-md-3"><div class="card card-body"><div class="text-muted fs-8">1. Total Area (sq m)</div><div class="fs-3 fw-bold"><?= number_format((float) $measures['total'], 2) ?></div></div></div>
        <div class="col-md-3"><div class="card card-body"><div class="text-muted fs-8">2. Usable Area (sq m)</div><div class="fs-3 fw-bold"><?= number_format((float) $measures['usable'], 2) ?></div></div></div>
        <div class="col-md-3"><div class="card card-body"><div class="text-muted fs-8">3. Allocated (sq m)</div><div class="fs-3 fw-bold text-primary"><?= number_format((float) $measures['allocated'], 2) ?></div></div></div>
        <div class="col-md-3"><div class="card card-body"><div class="text-muted fs-8">4. Reserved (sq m)</div><div class="fs-3 fw-bold text-warning"><?= number_format((float) $measures['reserved'], 2) ?></div></div></div>
        <div class="col-md-4"><div class="card card-body"><div class="text-muted fs-8">5. Occupied (sq m)</div><div class="fs-3 fw-bold text-danger"><?= number_format((float) $measures['occupied'], 2) ?></div></div></div>
        <div class="col-md-4"><div class="card card-body"><div class="text-muted fs-8">6. Available Within Allocation</div><div class="fs-3 fw-bold text-success"><?= number_format((float) $measures['available_within_allocation'], 2) ?></div></div></div>
        <div class="col-md-4"><div class="card card-body"><div class="text-muted fs-8">7. Unallocated Warehouse Space</div><div class="fs-3 fw-bold"><?= number_format((float) $measures['unallocated'], 2) ?></div></div></div>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>

