<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted"><a href="<?= base_url('wims/locations') ?>">Locations</a></li>
<li class="breadcrumb-item text-dark">Position Detail</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<div class="card mb-5">
    <div class="card-body">
        <form method="get" action="<?= base_url('wims/locations/position') ?>" class="row g-2">
            <div class="col-md-9"><input type="text" name="code" class="form-control form-control-sm" value="<?= esc($query) ?>" placeholder="Scan or enter location code (e.g. WH01-Z01-A01-RR01-RK001-B01-L02-P03)"></div>
            <div class="col-md-3"><button type="submit" class="btn btn-sm btn-primary w-100">Scan / Locate</button></div>
        </form>
    </div>
</div>

<?php if (!$position): ?>
    <div class="alert alert-info">Enter or scan a location code to inspect its hierarchy path, stock, and free capacity.</div>
<?php else: ?>
    <div class="card mb-5">
        <div class="card-header"><h3 class="card-title fw-bold"><code><?= esc($position['location_code']) ?></code></h3></div>
        <div class="card-body">
            <div class="mb-3 fs-8 text-muted">
                Path: <strong><?= esc(($position['warehouse_code'] ?? '') . ' > ' . ($position['zone_code'] ?? '') . ' > ' . ($position['aisle_code'] ?? '') . ' > ' . ($position['row_code'] ?? '') . ' > ' . ($position['rack_code'] ?? '')) ?></strong>
            </div>
            <div class="row g-4 fs-8">
                <div class="col-md-3"><strong>Status:</strong> <?= esc($position['occupancy_status'] ?? $position['position_status']) ?></div>
                <div class="col-md-3"><strong>Rack Inspection:</strong> <?= esc($position['inspection_status'] ?? 'valid') ?></div>
                <div class="col-md-3"><strong>Free Weight:</strong> <?= number_format((float) $position['free_weight_kg'], 2) ?> / <?= number_format((float) $position['max_weight_kg'], 2) ?> kg</div>
                <div class="col-md-3"><strong>Max Volume:</strong> <?= number_format((float) $position['free_volume_cbm'], 2) ?> cbm</div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3 class="card-title fw-bold">Stored Stock in Position</h3></div>
        <div class="card-body pt-0 table-responsive">
            <table class="table table-row-dashed fs-8">
                <thead><tr class="text-muted fw-bold"><th>SKU</th><th>Product</th><th>Batch</th><th>Qty</th><th>Expiry</th><th>Client</th></tr></thead>
                <tbody>
                    <?php if (empty($position['balances'])): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">Position is empty.</td></tr>
                    <?php else: foreach ($position['balances'] as $b): ?>
                        <tr>
                            <td class="fw-bold"><?= esc($b['sku'] ?? '') ?></td>
                            <td><?= esc($b['product_name'] ?? '') ?></td>
                            <td><?= esc($b['batch_no'] ?? '') ?></td>
                            <td class="fw-bold"><?= number_format((float) $b['qty_on_hand'], 2) ?></td>
                            <td><?= esc($b['expiry_date'] ?: '-') ?></td>
                            <td><?= esc($b['client_name'] ?: '-') ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>

