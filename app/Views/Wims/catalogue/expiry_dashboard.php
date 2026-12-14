<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Catalogue</li>
<li class="breadcrumb-item text-dark">Expiry Dashboard</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?= view('Wims/_alerts') ?>

<div class="row g-5 mb-5">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><h3 class="card-title fw-bold">Add Product Batch</h3></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/expiry/batch') ?>
    <?= csrf_field() ?>" class="row g-2">
                    <?= csrf_field() ?>
                    <div class="col-md-4">
                        <select name="product_id" class="form-select form-select-sm" required>
                            <?php foreach ($products as $p): ?><option value="<?= (int) $p['id'] ?>"><?= esc($p['sku']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3"><input type="text" name="batch_no" class="form-control form-control-sm" placeholder="Batch No" required></div>
                    <div class="col-md-3"><input type="date" name="expiry_date" class="form-control form-control-sm" required></div>
                    <div class="col-md-2"><button type="submit" class="btn btn-sm btn-primary w-100">Add</button></div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><h3 class="card-title fw-bold">Configure Expiry Thresholds (Days)</h3></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/expiry/threshold') ?>
    <?= csrf_field() ?>" class="row g-2">
                    <?= csrf_field() ?>
                    <div class="col-md-3">
                        <select name="scope_type" class="form-select form-select-sm">
                            <option value="company">Company Default</option>
                            <option value="product">Product</option>
                            <option value="category">Category</option>
                        </select>
                    </div>
                    <div class="col-md-2"><input type="number" name="scope_id" class="form-control form-control-sm" value="0" placeholder="ID"></div>
                    <div class="col-md-2"><input type="number" name="yellow_days" class="form-control form-control-sm" value="30" placeholder="Yellow"></div>
                    <div class="col-md-2"><input type="number" name="orange_days" class="form-control form-control-sm" value="15" placeholder="Orange"></div>
                    <div class="col-md-1"><input type="number" name="red_days" class="form-control form-control-sm" value="7" placeholder="Red"></div>
                    <div class="col-md-2"><button type="submit" class="btn btn-sm btn-warning w-100">Save</button></div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><h3 class="card-title fw-bold">Live Batch Expiry Monitor (Computed at Read Time)</h3></div>
    <div class="card-body pt-0 table-responsive">
        <table class="table table-row-dashed fs-8">
            <thead><tr class="text-muted fw-bold"><th>Batch</th><th>Product</th><th>Expiry Date</th><th>Days Remaining</th><th>Colour &amp; Status</th><th>State</th><th>Trace</th></tr></thead>
            <tbody>
                <?php foreach ($batches as $b):
                    $c = $b['expiry']['colour'];
                    $cls = $c === 'red' ? 'danger' : ($c === 'orange' ? 'warning' : ($c === 'yellow' ? 'warning' : 'success'));
                ?>
                    <tr>
                        <td class="fw-bold"><?= esc($b['batch_no']) ?></td>
                        <td><?= esc(($b['sku'] ?? '') . ' - ' . ($b['product_name'] ?? '')) ?></td>
                        <td><?= esc($b['expiry_date'] ?? '-') ?></td>
                        <td class="fw-bold"><?= $b['expiry']['days_remaining'] !== null ? (int) $b['expiry']['days_remaining'] . ' days' : '-' ?></td>
                        <td><span class="badge badge-light-<?= $cls ?>"><?= esc(strtoupper($c) . ' — ' . $b['expiry']['status_text']) ?></span></td>
                        <td><?= esc($b['status']) ?></td>
                        <td><a href="<?= base_url('wims/recall-trace/' . (int) $b['id']) ?>" class="btn btn-xs btn-light-primary">Recall Trace</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

