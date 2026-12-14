<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted"><a href="<?= base_url('wims/locations') ?>">Locations</a></li>
<li class="breadcrumb-item text-dark"><?= esc($rack['rack_code']) ?></li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?= view('Wims/_alerts') ?>

<div class="d-flex justify-content-between align-items-center mb-5">
    <div>
        <h2 class="fw-bolder mb-0">Rack <?= esc($rack['rack_code']) ?> (<?= esc($rack['rack_type']) ?>)</h2>
        <div class="text-muted fs-8">Inspection Status: <strong><?= esc($rack['inspection_status'] ?? 'valid') ?></strong> &middot; Bays: <?= count($bays) ?> &middot; Positions: <?= count($positions) ?></div>
    </div>
    <a href="<?= base_url('wims/locations/labels/' . (int) $rack['id']) ?>" target="_blank" class="btn btn-sm btn-primary">Print Barcode &amp; QR Labels</a>
</div>

<div class="card">
    <div class="card-body pt-4 table-responsive">
        <table class="table table-row-dashed align-middle fs-8">
            <thead>
                <tr class="text-muted fw-bold text-uppercase">
                    <th>Location Code</th>
                    <th>Bay / Level / Pos</th>
                    <th>Max Weight (kg)</th>
                    <th>Occupancy</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($positions as $p): ?>
                    <tr>
                        <td class="fw-bold"><code><?= esc($p['location_code']) ?></code></td>
                        <td>B<?= (int) $p['bay_no'] ?> &middot; L<?= (int) $p['level_no'] ?> &middot; P<?= (int) $p['position_no'] ?></td>
                        <td><?= number_format((float) $p['max_weight_kg'], 2) ?></td>
                        <td><span class="badge badge-light-<?= ($p['occupancy_status'] ?? 'empty') === 'empty' ? 'secondary' : 'primary' ?>"><?= esc($p['occupancy_status'] ?? $p['position_status']) ?></span></td>
                        <td><a href="<?= base_url('wims/locations/position/' . urlencode($p['location_code'])) ?>" class="btn btn-xs btn-light-primary">Inspect</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

