<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted"><a href="<?= base_url('wims') ?>" class="text-muted text-hover-primary">WIMS</a></li>
<li class="breadcrumb-item"><span class="bullet bg-gray-200 w-5px h-2px"></span></li>
<li class="breadcrumb-item text-dark">Warehouses &amp; Racks</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?= view('Wims/_alerts') ?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-6 gap-3">
    <div>
        <h2 class="fw-bolder text-dark mb-1">Warehouse Structure &amp; Bulk Rack Generator</h2>
        <div class="text-muted fs-7">Configure warehouses, zones, and auto-generate Bays &times; Levels &times; Positions</div>
    </div>
    <form method="get" action="<?= base_url('wims/structure') ?>">
        <select name="warehouse_id" class="form-select form-select-sm w-250px" onchange="this.form.submit()">
            <?php foreach ($warehouses as $w): ?>
                <option value="<?= $w['id'] ?>" <?= $selectedWhId == $w['id'] ? 'selected' : '' ?>>
                    <?= esc($w['warehouse_code'] . ' - ' . $w['warehouse_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<div class="row g-5 mb-6">
    <!-- Add Warehouse -->
    <div class="col-lg-4">
        <div class="card card-flush h-100">
            <div class="card-header"><h3 class="card-title fw-bold">1. Add Warehouse</h3></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/structure/warehouse') ?>">
    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label required fs-8">Warehouse Code</label>
                        <input type="text" name="warehouse_code" class="form-control form-control-sm" placeholder="e.g. WH02" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label required fs-8">Warehouse Name</label>
                        <input type="text" name="warehouse_name" class="form-control form-control-sm" placeholder="Pune Chakan Hub" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6"><input type="text" name="region" class="form-control form-control-sm" placeholder="Region"></div>
                        <div class="col-6"><input type="text" name="cluster" class="form-control form-control-sm" placeholder="Cluster"></div>
                    </div>
                    <div class="mb-3">
                        <input type="text" name="address" class="form-control form-control-sm" placeholder="Address">
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary w-100">Create Warehouse</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Add Zone -->
    <div class="col-lg-4">
        <div class="card card-flush h-100">
            <div class="card-header"><h3 class="card-title fw-bold">2. Add Zone</h3></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/structure/zone') ?>">
    <?= csrf_field() ?>
                    <input type="hidden" name="warehouse_id" value="<?= $selectedWhId ?>">
                    <div class="mb-3">
                        <label class="form-label required fs-8">Zone Code</label>
                        <input type="text" name="zone_code" class="form-control form-control-sm" placeholder="e.g. Z01" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label required fs-8">Zone Name</label>
                        <input type="text" name="zone_name" class="form-control form-control-sm" placeholder="Ambient High-Bay" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-8">
                            <select name="zone_type" class="form-select form-select-sm">
                                <option value="Ambient">Ambient</option>
                                <option value="Cold">Cold Storage</option>
                                <option value="Hazardous">Hazardous</option>
                                <option value="Quarantine">Quarantine</option>
                                <option value="Staging">Staging</option>
                            </select>
                        </div>
                        <div class="col-4">
                            <input type="color" name="color_hex" class="form-control form-control-sm form-control-color w-100" value="#3699FF">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-sm btn-info w-100" <?= $selectedWhId <= 0 ? 'disabled' : '' ?>>Add Zone</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Bulk Rack Generator -->
    <div class="col-lg-4">
        <div class="card card-flush h-100">
            <div class="card-header"><h3 class="card-title fw-bold">3. Bulk Rack Generator</h3></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/structure/rack') ?>">
    <?= csrf_field() ?>
                    <input type="hidden" name="warehouse_id" value="<?= $selectedWhId ?>">
                    <div class="mb-2">
                        <label class="form-label required fs-8">Zone</label>
                        <select name="zone_id" class="form-select form-select-sm" required>
                            <?php foreach ($zones as $z): ?>
                                <option value="<?= $z['id'] ?>"><?= esc($z['zone_code'] . ' - ' . $z['zone_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-4"><input type="text" name="aisle_code" class="form-control form-control-sm" value="A01" placeholder="Aisle"></div>
                        <div class="col-4"><input type="text" name="rack_row" class="form-control form-control-sm" value="RR01" placeholder="Row"></div>
                        <div class="col-4"><input type="text" name="rack_code" class="form-control form-control-sm" placeholder="RK005" required></div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <select name="rack_type" class="form-select form-select-sm">
                                <option value="Selective">Selective</option>
                                <option value="Drive-In">Drive-In</option>
                                <option value="Cantilever">Cantilever</option>
                                <option value="Mezzanine">Mezzanine</option>
                                <option value="Floor">Floor</option>
                            </select>
                        </div>
                        <div class="col-6"><input type="number" name="max_load_kg" class="form-control form-control-sm" value="5000" placeholder="Max Kg"></div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-4"><label class="fs-9 text-muted">Bays</label><input type="number" name="bays_count" class="form-control form-control-sm" value="4" min="1" max="30"></div>
                        <div class="col-4"><label class="fs-9 text-muted">Levels</label><input type="number" name="levels_count" class="form-control form-control-sm" value="3" min="1" max="15"></div>
                        <div class="col-4"><label class="fs-9 text-muted">Pos/Bay</label><input type="number" name="positions_per_bay" class="form-control form-control-sm" value="2" min="1" max="10"></div>
                    </div>
                    <button type="submit" class="btn btn-sm btn-success w-100" <?= empty($zones) ? 'disabled' : '' ?>>Generate Rack &amp; Positions</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Existing Racks Table -->
<div class="card card-flush">
    <div class="card-header"><h3 class="card-title fw-bold">Configured Racks</h3></div>
    <div class="card-body pt-0 table-responsive">
        <table class="table table-row-dashed align-middle fs-7">
            <thead>
                <tr class="text-muted fw-bold text-uppercase">
                    <th>Rack Code</th>
                    <th>Zone</th>
                    <th>Aisle / Row</th>
                    <th>Type</th>
                    <th>Matrix (B &times; L &times; P)</th>
                    <th>Safety</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($racks)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-6">No racks created yet.</td></tr>
                <?php else: foreach ($racks as $r): ?>
                    <tr>
                        <td class="fw-bold"><?= esc($r['rack_code']) ?></td>
                        <td><?= esc($r['zone_code'] . ' - ' . $r['zone_name']) ?></td>
                        <td><?= esc($r['aisle_code'] . ' / ' . $r['rack_row']) ?></td>
                        <td><?= esc($r['rack_type']) ?></td>
                        <td><?= (int)$r['bays_count'] ?> &times; <?= (int)$r['levels_count'] ?> &times; <?= (int)$r['positions_per_bay'] ?> (= <?= (int)$r['bays_count'] * (int)$r['levels_count'] * (int)$r['positions_per_bay'] ?> positions)</td>
                        <td><span class="badge badge-light-<?= $r['safety_status'] === 'Blocked' ? 'danger' : ($r['safety_status'] === 'Caution' ? 'warning' : 'success') ?>"><?= esc($r['safety_status']) ?></span></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

