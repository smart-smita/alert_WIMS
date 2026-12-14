<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Catalogue</li>
<li class="breadcrumb-item text-dark">Products &amp; Handling Rules</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?= view('Wims/_alerts') ?>

<div class="row g-5">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title fw-bold">Add Product</h3></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/catalogue/store') ?>
    <?= csrf_field() ?>" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <div class="mb-2"><label class="fs-8 required">SKU</label><input type="text" name="sku" class="form-control form-control-sm" required></div>
                    <div class="mb-2"><label class="fs-8 required">Product Name</label><input type="text" name="product_name" class="form-control form-control-sm" required></div>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><input type="text" name="gtin" class="form-control form-control-sm" placeholder="GTIN"></div>
                        <div class="col-6"><input type="text" name="uom" class="form-control form-control-sm" value="PCS" placeholder="UOM"></div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-4"><input type="number" step="0.01" name="length_cm" class="form-control form-control-sm" placeholder="L cm"></div>
                        <div class="col-4"><input type="number" step="0.01" name="width_cm" class="form-control form-control-sm" placeholder="W cm"></div>
                        <div class="col-4"><input type="number" step="0.01" name="weight_kg" class="form-control form-control-sm" value="1" placeholder="Kg"></div>
                    </div>
                    <div class="mb-3"><label class="fs-8">Product Image</label><input type="file" name="image" class="form-control form-control-sm"></div>
                    <button type="submit" class="btn btn-sm btn-primary w-100">Save Product</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title fw-bold">Products &amp; Handling Flags</h3></div>
            <div class="card-body pt-0 table-responsive">
                <table class="table table-row-dashed fs-8">
                    <thead><tr class="text-muted fw-bold"><th>SKU</th><th>Name</th><th>Pick Rule</th><th>Flags</th><th>Quick Rules</th></tr></thead>
                    <tbody>
                        <?php foreach ($products as $p): ?>
                            <tr>
                                <td class="fw-bold"><?= esc($p['sku']) ?></td>
                                <td><?= esc($p['product_name']) ?></td>
                                <td><?= esc($p['pick_rule'] ?? 'FEFO') ?></td>
                                <td>
                                    <?php if (!empty($p['is_fragile'])): ?><span class="badge badge-light-warning">Fragile</span><?php endif; ?>
                                    <?php if (!empty($p['is_hazardous'])): ?><span class="badge badge-light-danger">Hazardous</span><?php endif; ?>
                                    <?php if (!empty($p['is_perishable'])): ?><span class="badge badge-light-info">Perishable</span><?php endif; ?>
                                </td>
                                <td>
                                    <form method="post" action="<?= base_url('wims/catalogue/rules/' . (int) $p['id']) ?>
    <?= csrf_field() ?>" class="d-flex gap-2 align-items-center">
                                        <?= csrf_field() ?>
                                        <label class="fs-9"><input type="checkbox" name="is_fragile" value="1" <?= !empty($p['is_fragile']) ? 'checked' : '' ?>> Fragile</label>
                                        <label class="fs-9"><input type="checkbox" name="is_hazardous" value="1" <?= !empty($p['is_hazardous']) ? 'checked' : '' ?>> Haz</label>
                                        <label class="fs-9"><input type="checkbox" name="is_perishable" value="1" <?= !empty($p['is_perishable']) ? 'checked' : '' ?>> Perish</label>
                                        <button type="submit" class="btn btn-xs btn-light-primary">Save</button>
                                    </form>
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

