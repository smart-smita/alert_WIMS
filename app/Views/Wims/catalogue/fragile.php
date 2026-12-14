<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Catalogue</li>
<li class="breadcrumb-item text-dark">Fragile &amp; Hazardous Inventory</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<div class="card">
    <div class="card-header"><h3 class="card-title fw-bold">Fragile &amp; Hazardous Products</h3></div>
    <div class="card-body pt-0 table-responsive">
        <table class="table table-row-dashed fs-8">
            <thead><tr class="text-muted fw-bold"><th>SKU</th><th>Product Name</th><th>Fragile</th><th>Hazardous</th><th>Pick Rule</th></tr></thead>
            <tbody>
                <?php if (empty($products)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-6">No fragile or hazardous products configured.</td></tr>
                <?php else: foreach ($products as $p): ?>
                    <tr>
                        <td class="fw-bold"><?= esc($p['sku']) ?></td>
                        <td><?= esc($p['product_name']) ?></td>
                        <td><?= !empty($p['is_fragile']) ? 'Yes (Fragile)' : 'No' ?></td>
                        <td><?= !empty($p['is_hazardous']) ? 'Yes (Hazardous)' : 'No' ?></td>
                        <td><?= esc($p['pick_rule'] ?? 'FEFO') ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

