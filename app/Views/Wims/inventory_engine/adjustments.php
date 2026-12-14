<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Inventory Engine</li>
<li class="breadcrumb-item text-dark">Adjustments</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?= view('Wims/_alerts') ?>

<div class="row g-5">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title fw-bold">Request Adjustment</h3></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/inv/adjustments/request') ?>
    <?= csrf_field() ?>">
                    <?= csrf_field() ?>
                    <div class="mb-2">
                        <label class="fs-8">Warehouse</label>
                        <select name="warehouse_id" class="form-select form-select-sm" required>
                            <?php foreach ($warehouses as $w): ?><option value="<?= (int) $w['id'] ?>"><?= esc($w['warehouse_name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="fs-8">Position</label>
                        <select name="position_id" class="form-select form-select-sm" required>
                            <?php foreach ($positions as $pos): ?><option value="<?= (int) $pos['id'] ?>"><?= esc($pos['location_code']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="fs-8">Product</label>
                        <select name="product_id" class="form-select form-select-sm" required>
                            <?php foreach ($products as $p): ?><option value="<?= (int) $p['id'] ?>"><?= esc($p['sku']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2"><label class="fs-8">Qty Delta (+/-)</label><input type="number" step="0.0001" name="qty_delta" class="form-control form-control-sm" required></div>
                    <div class="mb-3"><label class="fs-8">Reason</label><input type="text" name="reason_notes" class="form-control form-control-sm" required></div>
                    <button type="submit" class="btn btn-sm btn-primary w-100">Submit Request</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title fw-bold">Adjustment Requests</h3></div>
            <div class="card-body pt-0 table-responsive">
                <table class="table table-row-dashed fs-8">
                    <thead><tr class="text-muted fw-bold"><th>ID</th><th>Delta</th><th>Reason</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php foreach ($requests as $r): ?>
                            <tr>
                                <td>#<?= (int) $r['id'] ?></td>
                                <td class="fw-bold"><?= number_format((float) $r['qty_delta'], 4) ?></td>
                                <td><?= esc($r['reason_notes']) ?></td>
                                <td><span class="badge badge-light-<?= $r['status'] === 'approved' ? 'success' : 'warning' ?>"><?= esc($r['status']) ?></span></td>
                                <td>
                                    <?php if ($r['status'] === 'pending'): ?>
                                        <form method="post" action="<?= base_url('wims/inv/adjustments/approve/' . (int) $r['id']) ?>
    <?= csrf_field() ?>">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-xs btn-light-success">Approve</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

