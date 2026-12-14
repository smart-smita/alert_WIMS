<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Inbound</li>
<li class="breadcrumb-item text-dark">Expected Receipts</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?= view('Wims/_alerts') ?>

<div class="row g-5">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title fw-bold">Create Expected Receipt</h3></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/receiving/expected/store') ?>
    <?= csrf_field() ?>">
                    <?= csrf_field() ?>
                    <div class="mb-2">
                        <label class="fs-8">Warehouse</label>
                        <select name="warehouse_id" class="form-select form-select-sm" required>
                            <?php foreach ($warehouses as $w): ?><option value="<?= (int) $w['id'] ?>"><?= esc($w['warehouse_name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2"><label class="fs-8">Receipt No</label><input type="text" name="receipt_no" class="form-control form-control-sm" placeholder="EXP-001"></div>
                    <div class="mb-2"><label class="fs-8">Supplier</label><input type="text" name="supplier_name" class="form-control form-control-sm"></div>
                    <div class="mb-3"><label class="fs-8">Expected Date</label><input type="date" name="expected_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>"></div>
                    <button type="submit" class="btn btn-primary w-100 py-3 fw-bold">Create Expected Receipt</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title fw-bold">Expected Receipts</h3></div>
            <div class="card-body pt-0 table-responsive">
                <table class="table table-row-dashed fs-8">
                    <thead><tr class="text-muted fw-bold"><th>Receipt No</th><th>Supplier</th><th>Expected Date</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php foreach ($receipts as $r): ?>
                            <tr>
                                <td class="fw-bold"><?= esc($r['receipt_no']) ?></td>
                                <td><?= esc($r['supplier_name'] ?? '-') ?></td>
                                <td><?= esc($r['expected_date'] ?? '-') ?></td>
                                <td><span class="badge badge-light-primary"><?= esc($r['status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

