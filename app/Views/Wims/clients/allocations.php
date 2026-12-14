<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Clients &amp; Space</li>
<li class="breadcrumb-item text-dark">Space Allocations</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?= view('Wims/_alerts') ?>

<div class="row g-5">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title fw-bold">Allocate Space</h3></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/space-allocations/store') ?>
    <?= csrf_field() ?>">
                    <?= csrf_field() ?>
                    <div class="mb-2">
                        <label class="fs-8 required">Client</label>
                        <select name="client_id" class="form-select form-select-sm" required>
                            <?php foreach ($clients as $c): ?><option value="<?= (int) $c['id'] ?>"><?= esc($c['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="fs-8 required">Warehouse</label>
                        <select name="warehouse_id" class="form-select form-select-sm" required>
                            <?php foreach ($warehouses as $w): ?><option value="<?= (int) $w['id'] ?>"><?= esc($w['warehouse_name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="fs-9">Scope Level</label>
                            <select name="scope_level" class="form-select form-select-sm">
                                <?php foreach (['warehouse', 'zone', 'aisle', 'rack_row', 'rack', 'bay', 'position'] as $lvl): ?>
                                    <option value="<?= $lvl ?>"><?= esc($lvl) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6"><label class="fs-9">Scope ID</label><input type="number" name="scope_id" class="form-control form-control-sm" required></div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><label class="fs-9">Area (sq m)</label><input type="number" step="0.01" name="area_sqm" class="form-control form-control-sm" value="0"></div>
                        <div class="col-6"><label class="fs-9">Pallets</label><input type="number" step="1" name="pallets_cap" class="form-control form-control-sm" value="0"></div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><label class="fs-9">Volume (cbm)</label><input type="number" step="0.01" name="volume_cbm" class="form-control form-control-sm" value="0"></div>
                        <div class="col-6"><label class="fs-9">Weight (kg)</label><input type="number" step="0.01" name="weight_kg" class="form-control form-control-sm" value="0"></div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6"><label class="fs-9">Valid From</label><input type="date" name="valid_from" class="form-control form-control-sm" required></div>
                        <div class="col-6"><label class="fs-9">Valid To</label><input type="date" name="valid_to" class="form-control form-control-sm" required></div>
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary w-100">Save Allocation</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title fw-bold">Active Allocations</h3></div>
            <div class="card-body pt-0 table-responsive">
                <table class="table table-row-dashed fs-8">
                    <thead><tr class="text-muted fw-bold"><th>Client</th><th>Warehouse</th><th>Scope</th><th>Area (sq m)</th><th>Pallets</th><th>Validity</th></tr></thead>
                    <tbody>
                        <?php foreach ($allocations as $a): ?>
                            <tr>
                                <td class="fw-bold"><?= esc($a['client_name'] ?? '') ?></td>
                                <td><?= esc($a['warehouse_name'] ?? '') ?></td>
                                <td><?= esc($a['scope_level'] . '#' . $a['scope_id']) ?></td>
                                <td><?= number_format((float) $a['area_sqm'], 2) ?></td>
                                <td><?= number_format((float) $a['pallets_cap'], 0) ?></td>
                                <td><?= esc($a['valid_from'] . ' → ' . $a['valid_to']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

