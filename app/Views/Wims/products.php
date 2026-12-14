<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted"><a href="<?= base_url('wims') ?>" class="text-muted text-hover-primary">WIMS</a></li>
<li class="breadcrumb-item"><span class="bullet bg-gray-200 w-5px h-2px"></span></li>
<li class="breadcrumb-item text-dark">Products &amp; SKUs</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?= view('Wims/_alerts') ?>

<div class="row g-5">
    <div class="col-lg-4">
        <div class="card card-flush">
            <div class="card-header"><h3 class="card-title fw-bold">Add Product / SKU</h3></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/products/store') ?>
    <?= csrf_field() ?>">
                    <div class="mb-3">
                        <label class="form-label required fs-8">SKU</label>
                        <input type="text" name="sku" class="form-control form-control-sm" placeholder="SKU-1004" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label required fs-8">Product Name</label>
                        <input type="text" name="product_name" class="form-control form-control-sm" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6"><input type="text" name="gtin" class="form-control form-control-sm" placeholder="GTIN / Barcode"></div>
                        <div class="col-6"><input type="text" name="category" class="form-control form-control-sm" placeholder="Category"></div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-4">
                            <select name="uom" class="form-select form-select-sm">
                                <option value="PCS">PCS</option>
                                <option value="BOX">BOX</option>
                                <option value="PALLET">PALLET</option>
                                <option value="KG">KG</option>
                            </select>
                        </div>
                        <div class="col-4"><input type="number" step="0.01" name="weight_kg" class="form-control form-control-sm" value="1.00" placeholder="Kg"></div>
                        <div class="col-4"><input type="number" step="1" name="min_stock_alert" class="form-control form-control-sm" value="10" placeholder="Min Alert"></div>
                    </div>
                    <?php if (!empty($clients)): ?>
                        <div class="mb-3">
                            <select name="client_name" class="form-select form-select-sm">
                                <option value="">-- Client (Optional) --</option>
                                <?php foreach ($clients as $c): ?>
                                    <option value="<?= esc($c['client_name']) ?>"><?= esc($c['client_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                    <div class="d-flex gap-3 mb-3 fs-8">
                        <label class="form-check form-check-sm"><input class="form-check-input" type="checkbox" name="is_fragile" value="1"> Fragile</label>
                        <label class="form-check form-check-sm"><input class="form-check-input" type="checkbox" name="is_hazardous" value="1"> Hazardous</label>
                        <label class="form-check form-check-sm"><input class="form-check-input" type="checkbox" name="requires_expiry" value="1"> Expiry</label>
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary w-100">Save Product</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card card-flush">
            <div class="card-header"><h3 class="card-title fw-bold">Product Catalog (<?= count($products) ?>)</h3></div>
            <div class="card-body pt-0 table-responsive">
                <table class="table table-row-dashed align-middle fs-7">
                    <thead>
                        <tr class="text-muted fw-bold text-uppercase">
                            <th>SKU</th>
                            <th>Name</th>
                            <th>UOM / Wt</th>
                            <th>Handling Flags</th>
                            <th>Client</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($products)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-6">No products added yet.</td></tr>
                        <?php else: foreach ($products as $p): ?>
                            <tr>
                                <td class="fw-bold"><?= esc($p['sku']) ?></td>
                                <td>
                                    <div><?= esc($p['product_name']) ?></div>
                                    <div class="text-muted fs-8"><?= esc($p['category'] ?? '') ?></div>
                                </td>
                                <td><?= esc($p['uom']) ?> (<?= number_format((float)$p['weight_kg'], 2) ?> kg)</td>
                                <td>
                                    <?php if ($p['is_fragile']): ?><span class="badge badge-light-warning">Fragile</span><?php endif; ?>
                                    <?php if ($p['is_hazardous']): ?><span class="badge badge-light-danger">Hazardous</span><?php endif; ?>
                                    <?php if ($p['requires_expiry']): ?><span class="badge badge-light-info">Expiry</span><?php endif; ?>
                                </td>
                                <td><?= esc($p['client_name'] ?: '-') ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

