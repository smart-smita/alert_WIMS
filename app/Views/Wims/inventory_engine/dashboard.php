<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Inventory Engine</li>
<li class="breadcrumb-item text-dark">Dashboard</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?= view('Wims/_alerts') ?>

<div class="d-flex justify-content-between align-items-center mb-5">
    <h2 class="fw-bolder mb-0">Live Inventory Balances</h2>
    <div class="d-flex gap-2">
        <form method="get" action="<?= base_url('wims/inv') ?>">
            <select name="warehouse_id" class="form-select form-select-sm w-200px" onchange="this.form.submit()">
                <option value="0">All Warehouses</option>
                <?php foreach ($warehouses as $w): ?>
                    <option value="<?= (int) $w['id'] ?>" <?= $selectedWhId == $w['id'] ? 'selected' : '' ?>><?= esc($w['warehouse_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
        <a href="<?= base_url('wims/inv/transfer') ?>" class="btn btn-sm btn-primary">Receive / Transfer / Issue</a>
    </div>
</div>

<div class="card">
    <div class="card-body pt-4 table-responsive">
        <table class="table table-row-dashed fs-8">
            <thead><tr class="text-muted fw-bold"><th>Rack / Bin</th><th>Product</th><th>Status</th><th>On Hand</th><th>Reserved</th><th>Available</th></tr></thead>
            <tbody>
                <?php if (empty($balances)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-6">No stock balances found.</td></tr>
                <?php else: foreach ($balances as $b): ?>
                    <tr>
                        <td><span class="badge badge-light-dark"><?= esc($b['location_code'] ?? '') ?></span> (<?= esc($b['rack_code'] ?? '') ?>)</td>
                        <td><strong><?= esc($b['sku'] ?? '') ?></strong> &mdash; <?= esc($b['product_name'] ?? '') ?></td>
                        <td><span class="badge badge-light-primary"><?= esc($b['status']) ?></span></td>
                        <td class="fw-bold"><?= number_format((float) $b['qty_on_hand'], 4) ?></td>
                        <td><?= number_format((float) $b['qty_reserved'], 4) ?></td>
                        <td class="fw-bold text-success"><?= number_format((float) $b['qty_available'], 4) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

