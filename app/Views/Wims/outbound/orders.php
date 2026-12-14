<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Outbound</li>
<li class="breadcrumb-item text-dark">Dispatch Orders</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?= view('Wims/_alerts') ?>

<div class="row g-5">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title fw-bold">Create Dispatch Order</h3></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/outbound/orders/store') ?>
    <?= csrf_field() ?>">
                    <?= csrf_field() ?>
                    <div class="mb-2">
                        <label class="fs-8">Warehouse</label>
                        <select name="warehouse_id" class="form-select form-select-sm" required>
                            <?php foreach ($warehouses as $w): ?><option value="<?= (int) $w['id'] ?>"><?= esc($w['warehouse_name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2"><label class="fs-8 required">Customer Name</label><input type="text" name="customer_name" class="form-control form-control-sm" required></div>
                    <div class="mb-2">
                        <label class="fs-8 required">Product</label>
                        <select name="product_id" class="form-select form-select-sm" required>
                            <?php foreach ($products as $p): ?><option value="<?= (int) $p['id'] ?>"><?= esc($p['sku'] . ' - ' . $p['product_name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3"><label class="fs-8 required">Requested Qty</label><input type="number" step="0.0001" name="qty" class="form-control form-control-sm" required></div>
                    <button type="submit" class="btn btn-primary w-100 py-3 fw-bold">Create Order</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title fw-bold">Dispatch Orders</h3></div>
            <div class="card-body pt-0 table-responsive">
                <table class="table table-row-dashed fs-8">
                    <thead><tr class="text-muted fw-bold"><th>Order No</th><th>Customer</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($orders as $o): ?>
                            <tr>
                                <td class="fw-bold"><?= esc($o['order_no']) ?></td>
                                <td><?= esc($o['customer_name']) ?></td>
                                <td><span class="badge badge-light-primary"><?= esc($o['status']) ?></span></td>
                                <td class="d-flex gap-2">
                                    <?php if ($o['status'] === 'draft'): ?>
                                        <form method="post" action="<?= base_url('wims/outbound/allocate/' . (int) $o['id']) ?>
    <?= csrf_field() ?>">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-xs btn-light-success">Allocate (FEFO)</button>
                                        </form>
                                    <?php endif; ?>
                                    <a href="<?= base_url('wims/outbound/document/' . (int) $o['id']) ?>" target="_blank" class="btn btn-xs btn-light">Document</a>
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

