<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Configuration</li>
<li class="breadcrumb-item text-dark">Location Hierarchy</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?= view('Wims/_alerts') ?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-5 gap-3">
    <div>
        <h2 class="fw-bolder text-dark mb-1">Location Hierarchy &amp; Bulk Rack Generator</h2>
        <div class="text-muted fs-8">Warehouse &rarr; Zone &rarr; Aisle &rarr; Rack Row &rarr; Rack &rarr; Bay &rarr; Level &rarr; Position</div>
    </div>
    <div class="d-flex gap-2">
        <form method="get" action="<?= base_url('wims/locations/position') ?>" class="d-flex gap-2">
            <input type="text" name="code" class="form-control form-control-sm" placeholder="Scan / Search Location Code...">
            <button type="submit" class="btn btn-sm btn-light-primary">Locate</button>
        </form>
        <form method="get" action="<?= base_url('wims/locations') ?>">
            <select name="warehouse_id" class="form-select form-select-sm w-225px" onchange="this.form.submit()">
                <?php foreach ($warehouses as $w): ?>
                    <option value="<?= (int) $w['id'] ?>" <?= $selectedWhId == $w['id'] ? 'selected' : '' ?>>
                        <?= esc($w['warehouse_code'] . ' - ' . $w['warehouse_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>
</div>

<!-- Add Nodes Row -->
<div class="row g-4 mb-6">
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-header"><h3 class="card-title fw-bold">1. Add Zone</h3></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/locations/zone') ?>
    <?= csrf_field() ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="warehouse_id" value="<?= $selectedWhId ?>">
                    <div class="row g-2 mb-2">
                        <div class="col-4"><input type="text" name="zone_code" class="form-control form-control-sm" placeholder="Z01" required></div>
                        <div class="col-8"><input type="text" name="zone_name" class="form-control form-control-sm" placeholder="Zone Name" required></div>
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary w-100" <?= $selectedWhId <= 0 ? 'disabled' : '' ?>>Add Zone</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-header"><h3 class="card-title fw-bold">2. Add Aisle</h3></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/locations/aisle') ?>
    <?= csrf_field() ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="warehouse_id" value="<?= $selectedWhId ?>">
                    <div class="mb-2">
                        <select name="zone_id" class="form-select form-select-sm" required>
                            <?php foreach ($tree['zones'] as $z): ?><option value="<?= (int) $z['id'] ?>"><?= esc($z['zone_code'] . ' - ' . $z['zone_name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-4"><input type="text" name="aisle_code" class="form-control form-control-sm" placeholder="A01" required></div>
                        <div class="col-8"><input type="text" name="aisle_name" class="form-control form-control-sm" placeholder="Aisle Name"></div>
                    </div>
                    <button type="submit" class="btn btn-sm btn-info w-100" <?= empty($tree['zones']) ? 'disabled' : '' ?>>Add Aisle</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-header"><h3 class="card-title fw-bold">3. Add Rack Row</h3></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/locations/rack-row') ?>
    <?= csrf_field() ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="warehouse_id" value="<?= $selectedWhId ?>">
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <select name="zone_id" class="form-select form-select-sm" required>
                                <?php foreach ($tree['zones'] as $z): ?><option value="<?= (int) $z['id'] ?>"><?= esc($z['zone_code']) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <select name="aisle_id" class="form-select form-select-sm" required>
                                <?php foreach ($tree['aisles'] as $a): ?><option value="<?= (int) $a['id'] ?>"><?= esc($a['aisle_code']) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-4"><input type="text" name="row_code" class="form-control form-control-sm" placeholder="RR01" required></div>
                        <div class="col-8"><input type="text" name="row_name" class="form-control form-control-sm" placeholder="Row Name"></div>
                    </div>
                    <button type="submit" class="btn btn-sm btn-secondary w-100" <?= empty($tree['aisles']) ? 'disabled' : '' ?>>Add Rack Row</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Bulk Rack Generator -->
<div class="card mb-6">
    <div class="card-header"><h3 class="card-title fw-bold">4. Bulk Rack &amp; Position Generator (Atomic)</h3></div>
    <div class="card-body">
        <form method="post" action="<?= base_url('wims/locations/generate-rack') ?>
    <?= csrf_field() ?>" class="row g-3">
            <?= csrf_field() ?>
            <input type="hidden" name="warehouse_id" value="<?= $selectedWhId ?>">
            <div class="col-md-2">
                <label class="fs-9">Zone</label>
                <select name="zone_id" class="form-select form-select-sm" required>
                    <?php foreach ($tree['zones'] as $z): ?><option value="<?= (int) $z['id'] ?>"><?= esc($z['zone_code']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="fs-9">Aisle</label>
                <select name="aisle_id" class="form-select form-select-sm">
                    <option value="">-- Manual --</option>
                    <?php foreach ($tree['aisles'] as $a): ?><option value="<?= (int) $a['id'] ?>"><?= esc($a['aisle_code']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="fs-9">Rack Row</label>
                <select name="rack_row_id" class="form-select form-select-sm">
                    <option value="">-- Manual --</option>
                    <?php foreach ($tree['rack_rows'] as $rr): ?><option value="<?= (int) $rr['id'] ?>"><?= esc($rr['row_code']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2"><label class="fs-9 required">Rack Code</label><input type="text" name="rack_code" class="form-control form-control-sm" placeholder="RK001" required></div>
            <div class="col-md-2">
                <label class="fs-9">Rack Type</label>
                <select name="rack_type" class="form-select form-select-sm">
                    <?php foreach ($rackTypes as $rt): ?><option value="<?= esc($rt['code']) ?>"><?= esc($rt['name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2"><label class="fs-9">Max Load (kg)</label><input type="number" name="max_load_kg" class="form-control form-control-sm" value="5000"></div>
            <div class="col-md-2"><label class="fs-9">Bays</label><input type="number" name="bays_count" class="form-control form-control-sm" value="4" min="1" max="50"></div>
            <div class="col-md-2"><label class="fs-9">Levels</label><input type="number" name="levels_count" class="form-control form-control-sm" value="3" min="1" max="30"></div>
            <div class="col-md-2"><label class="fs-9">Positions / Level</label><input type="number" name="positions_per_bay" class="form-control form-control-sm" value="2" min="1" max="30"></div>
            <div class="col-md-2 d-flex align-items-end"><button type="submit" class="btn btn-sm btn-success w-100" <?= empty($tree['zones']) ? 'disabled' : '' ?>>Generate</button></div>
        </form>
    </div>
</div>

<!-- Racks List -->
<div class="card">
    <div class="card-header"><h3 class="card-title fw-bold">Racks in Warehouse</h3></div>
    <div class="card-body pt-0 table-responsive">
        <table class="table table-row-dashed align-middle fs-7">
            <thead>
                <tr class="text-muted fw-bold text-uppercase">
                    <th>Rack Code</th>
                    <th>Type</th>
                    <th>Bays &times; Levels &times; Pos</th>
                    <th>Inspection Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($tree['racks'])): ?>
                    <tr><td colspan="5" class="text-center text-muted py-6">No racks generated yet.</td></tr>
                <?php else: foreach ($tree['racks'] as $r): ?>
                    <tr>
                        <td class="fw-bold"><?= esc($r['rack_code']) ?></td>
                        <td><?= esc($r['rack_type']) ?></td>
                        <td><?= (int) $r['bays_count'] ?> &times; <?= (int) $r['levels_count'] ?> &times; <?= (int) $r['positions_per_bay'] ?></td>
                        <td>
                            <span class="badge badge-light-<?= ($r['inspection_status'] ?? 'valid') === 'blocked' ? 'danger' : 'success' ?>">
                                <?= esc($r['inspection_status'] ?? 'valid') ?>
                            </span>
                        </td>
                        <td class="d-flex gap-2">
                            <a href="<?= base_url('wims/locations/rack/' . (int) $r['id']) ?>" class="btn btn-xs btn-light-primary">Detail</a>
                            <a href="<?= base_url('wims/locations/labels/' . (int) $r['id']) ?>" target="_blank" class="btn btn-xs btn-light">Labels</a>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

