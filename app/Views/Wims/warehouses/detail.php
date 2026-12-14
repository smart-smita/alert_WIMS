<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted"><a href="<?= base_url('wims/warehouses') ?>">Warehouses</a></li>
<li class="breadcrumb-item text-dark"><?= esc($warehouse['warehouse_code']) ?></li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?= view('Wims/_alerts') ?>

<?php if (!empty($capacity['warnings'])): ?>
    <?php foreach ($capacity['warnings'] as $w): ?>
        <div class="alert alert-warning d-flex align-items-center gap-2">
            <strong>Warning (<?= esc($w['code']) ?>):</strong> <?= esc($w['message']) ?>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-5">
    <div>
        <h2 class="fw-bolder mb-0"><?= esc($warehouse['warehouse_code'] . ' — ' . $warehouse['warehouse_name']) ?></h2>
        <div class="text-muted fs-8">Category: <?= esc($warehouse['category_name'] ?? '-') ?> &middot; Ownership: <?= esc($warehouse['ownership_type'] ?? 'owned') ?></div>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= base_url('wims/warehouses/edit/' . (int) $warehouse['id']) ?>" class="btn btn-sm btn-light">Edit Info</a>
        <form method="post" action="<?= base_url('wims/warehouses/deactivate/' . (int) $warehouse['id']) ?>
    <?= csrf_field() ?>" onsubmit="return confirm('Deactivate warehouse?')">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-sm btn-light-danger">Deactivate</button>
        </form>
    </div>
</div>

<!-- Capacity Summary -->
<div class="row g-4 mb-6">
    <div class="col-md-3"><div class="card card-body py-4"><div class="text-muted fs-8">Floor Area (sq m)</div><div class="fs-3 fw-bold"><?= number_format((float) $capacity['floor_area_sqm'], 2) ?></div></div></div>
    <div class="col-md-3"><div class="card card-body py-4"><div class="text-muted fs-8">Usable / Non-Storage (sq m)</div><div class="fs-5 fw-bold"><?= number_format((float) $capacity['usable_storage_area_sqm'], 2) ?> / <?= number_format((float) $capacity['non_storage_area_sqm'], 2) ?></div></div></div>
    <div class="col-md-3"><div class="card card-body py-4"><div class="text-muted fs-8">Storage Volume (cu m)</div><div class="fs-3 fw-bold"><?= number_format((float) $capacity['storage_volume_cum'], 2) ?></div></div></div>
    <div class="col-md-3"><div class="card card-body py-4"><div class="text-muted fs-8">Positions (Occupied / Available)</div><div class="fs-4 fw-bold"><?= (int) $capacity['occupied_positions'] ?> / <?= (int) $capacity['available_positions'] ?> <span class="fs-8 text-muted">(of <?= (int) $capacity['rack_capacity_positions'] ?>)</span></div></div></div>
</div>

<div class="row g-5">
    <!-- Measurements -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><h3 class="card-title fw-bold">Measurements</h3></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/warehouses/measurements/' . (int) $warehouse['id']) ?>
    <?= csrf_field() ?>">
                    <?= csrf_field() ?>
                    <div class="row g-2 mb-3">
                        <div class="col-3"><label class="fs-9">Length</label><input type="number" step="0.01" name="length_val" class="form-control form-control-sm" value="<?= esc((string) ($measurements['length_val'] ?? '')) ?>" required></div>
                        <div class="col-3"><label class="fs-9">Width</label><input type="number" step="0.01" name="width_val" class="form-control form-control-sm" value="<?= esc((string) ($measurements['width_val'] ?? '')) ?>" required></div>
                        <div class="col-3"><label class="fs-9">Height</label><input type="number" step="0.01" name="height_val" class="form-control form-control-sm" value="<?= esc((string) ($measurements['height_val'] ?? '')) ?>" required></div>
                        <div class="col-3">
                            <label class="fs-9">Unit</label>
                            <select name="length_unit" class="form-select form-select-sm">
                                <option value="m" <?= (($measurements['length_unit'] ?? 'm') === 'm') ? 'selected' : '' ?>>m</option>
                                <option value="ft" <?= (($measurements['length_unit'] ?? '') === 'ft') ? 'selected' : '' ?>>ft</option>
                            </select>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6"><label class="fs-9">Usable Storage Area</label><input type="number" step="0.01" name="usable_storage_area" class="form-control form-control-sm" value="<?= esc((string) ($measurements['usable_storage_area'] ?? '')) ?>"></div>
                        <div class="col-6"><label class="fs-9">Total Floor Area</label><input type="number" step="0.01" name="total_floor_area" class="form-control form-control-sm" value="<?= esc((string) ($measurements['total_floor_area'] ?? '')) ?>"></div>
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary">Save Measurements</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Approved Load Limits -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><h3 class="card-title fw-bold">Approved Engineering Load Limits</h3></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/warehouses/load-limits/' . (int) $warehouse['id']) ?>
    <?= csrf_field() ?>">
                    <?= csrf_field() ?>
                    <div class="row g-2 mb-2">
                        <div class="col-4"><label class="fs-9">Floor (kg/sq m)</label><input type="number" step="0.01" name="floor_limit_kg_sqm" class="form-control form-control-sm" value="<?= esc((string) ($loadLimits['floor_limit_kg_sqm'] ?? '')) ?>"></div>
                        <div class="col-4"><label class="fs-9">Rack (kg)</label><input type="number" step="0.01" name="rack_limit_kg" class="form-control form-control-sm" value="<?= esc((string) ($loadLimits['rack_limit_kg'] ?? '')) ?>"></div>
                        <div class="col-4"><label class="fs-9">Bay (kg)</label><input type="number" step="0.01" name="bay_limit_kg" class="form-control form-control-sm" value="<?= esc((string) ($loadLimits['bay_limit_kg'] ?? '')) ?>"></div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-4"><label class="fs-9">Level (kg)</label><input type="number" step="0.01" name="level_limit_kg" class="form-control form-control-sm" value="<?= esc((string) ($loadLimits['level_limit_kg'] ?? '')) ?>"></div>
                        <div class="col-4"><label class="fs-9">Position (kg)</label><input type="number" step="0.01" name="position_limit_kg" class="form-control form-control-sm" value="<?= esc((string) ($loadLimits['position_limit_kg'] ?? '')) ?>"></div>
                        <div class="col-4"><label class="fs-9">Pallet (kg)</label><input type="number" step="0.01" name="pallet_limit_kg" class="form-control form-control-sm" value="<?= esc((string) ($loadLimits['pallet_limit_kg'] ?? '')) ?>"></div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6"><label class="fs-9 required">Approved By</label><input type="text" name="approved_by_name" class="form-control form-control-sm" value="<?= esc($loadLimits['approved_by_name'] ?? '') ?>" required></div>
                        <div class="col-6"><label class="fs-9 required">Approval Reference</label><input type="text" name="approval_reference" class="form-control form-control-sm" value="<?= esc($loadLimits['approval_reference'] ?? '') ?>" required></div>
                    </div>
                    <button type="submit" class="btn btn-sm btn-warning">Save Approved Limits</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Engineering Documents -->
    <div class="col-12">
        <div class="card">
            <div class="card-header"><h3 class="card-title fw-bold">Engineering &amp; Compliance Documents</h3></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/warehouses/documents/' . (int) $warehouse['id']) ?>
    <?= csrf_field() ?>" enctype="multipart/form-data" class="row g-2 mb-4">
                    <?= csrf_field() ?>
                    <div class="col-md-3"><input type="text" name="title" class="form-control form-control-sm" placeholder="Document Title" required></div>
                    <div class="col-md-3"><input type="text" name="doc_type" class="form-control form-control-sm" value="engineering" placeholder="Type"></div>
                    <div class="col-md-4"><input type="file" name="document" class="form-control form-control-sm" required></div>
                    <div class="col-md-2"><button type="submit" class="btn btn-sm btn-primary w-100">Upload</button></div>
                </form>
                <table class="table table-row-dashed fs-8">
                    <thead><tr class="text-muted fw-bold"><th>Title</th><th>Type</th><th>File</th><th>Size</th><th>Uploaded</th></tr></thead>
                    <tbody>
                        <?php if (empty($documents)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">No documents uploaded.</td></tr>
                        <?php else: foreach ($documents as $d): ?>
                            <tr>
                                <td class="fw-bold"><?= esc($d['title']) ?></td>
                                <td><?= esc($d['doc_type']) ?></td>
                                <td><?= esc($d['original_name']) ?></td>
                                <td><?= number_format(((int) $d['size_bytes']) / 1024, 1) ?> KB</td>
                                <td><?= esc($d['created_at']) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

