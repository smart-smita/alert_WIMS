<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Inbound</li>
<li class="breadcrumb-item text-dark">Receiving &amp; Inspection</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?= view('Wims/_alerts') ?>

<div class="row g-5">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title fw-bold">1. Start GRN</h3></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/receiving/grn/start') ?>
    <?= csrf_field() ?>">
                    <?= csrf_field() ?>
                    <div class="mb-2">
                        <label class="fs-8">Warehouse</label>
                        <select name="warehouse_id" class="form-select form-select-sm" required>
                            <?php foreach ($warehouses as $w): ?><option value="<?= (int) $w['id'] ?>"><?= esc($w['warehouse_name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3"><label class="fs-8">GRN No</label><input type="text" name="grn_no" class="form-control form-control-sm" placeholder="GRN-001"></div>
                    <button type="submit" class="btn btn-primary w-100 py-3 fw-bold">Start Unloading</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title fw-bold">2. Quantity, Batch/Expiry &amp; Quality Inspection</h3></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/receiving/grn/inspect') ?>
    <?= csrf_field() ?>" class="row g-3">
                    <?= csrf_field() ?>
                    <div class="col-md-4">
                        <label class="fs-8">GRN</label>
                        <select name="goods_receipt_id" class="form-select form-select-sm" required>
                            <?php foreach ($grns as $g): ?><option value="<?= (int) $g['id'] ?>"><?= esc($g['grn_no']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="fs-8">Product</label>
                        <select name="product_id" class="form-select form-select-sm" required>
                            <?php foreach ($products as $p): ?><option value="<?= (int) $p['id'] ?>"><?= esc($p['sku'] . ' - ' . $p['product_name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="fs-8">Received Qty</label>
                        <input type="number" step="0.0001" name="received_qty" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-4"><label class="fs-8">Batch No</label><input type="text" name="batch_no" class="form-control form-control-sm"></div>
                    <div class="col-md-4"><label class="fs-8">Expiry Date</label><input type="date" name="expiry_date" class="form-control form-control-sm"></div>
                    <div class="col-md-4">
                        <label class="fs-8">Inspection Result</label>
                        <select name="inspection_status" class="form-select form-select-sm">
                            <option value="passed">Passed (Available)</option>
                            <option value="failed_quarantine">Failed -> Quarantine</option>
                            <option value="failed_damaged">Failed -> Damaged</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-success w-100 py-3 fw-bold">Record Inspection &amp; Generate Putaway Task</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

