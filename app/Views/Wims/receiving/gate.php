<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Inbound</li>
<li class="breadcrumb-item text-dark">Gate Entry</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?= view('Wims/_alerts') ?>

<div class="row g-5">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title fw-bold">Vehicle Gate Entry</h3></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/receiving/gate/store') ?>
    <?= csrf_field() ?>">
                    <?= csrf_field() ?>
                    <div class="mb-2">
                        <label class="fs-8">Warehouse</label>
                        <select name="warehouse_id" class="form-select form-select-sm" required>
                            <?php foreach ($warehouses as $w): ?><option value="<?= (int) $w['id'] ?>"><?= esc($w['warehouse_name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="fs-8">Expected Receipt (Optional)</label>
                        <select name="expected_receipt_id" class="form-select form-select-sm">
                            <option value="">-- Walk-in / Unscheduled --</option>
                            <?php foreach ($expected as $e): ?><option value="<?= (int) $e['id'] ?>"><?= esc($e['receipt_no']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2"><label class="fs-8 required">Vehicle No</label><input type="text" name="vehicle_no" class="form-control form-control-sm" placeholder="MH04AB1234" required></div>
                    <div class="row g-2 mb-3">
                        <div class="col-6"><input type="text" name="driver_name" class="form-control form-control-sm" placeholder="Driver Name"></div>
                        <div class="col-6"><input type="text" name="dock_door" class="form-control form-control-sm" value="DOCK-1" placeholder="Dock"></div>
                    </div>
                    <button type="submit" class="btn btn-success w-100 py-3 fw-bold">Log Gate Entry</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title fw-bold">Gate Logs</h3></div>
            <div class="card-body pt-0 table-responsive">
                <table class="table table-row-dashed fs-8">
                    <thead><tr class="text-muted fw-bold"><th>Vehicle</th><th>Driver</th><th>Dock</th><th>Gate In (UTC)</th></tr></thead>
                    <tbody>
                        <?php foreach ($logs as $l): ?>
                            <tr>
                                <td class="fw-bold"><?= esc($l['vehicle_no']) ?></td>
                                <td><?= esc($l['driver_name'] ?? '-') ?></td>
                                <td><?= esc($l['dock_door'] ?? '-') ?></td>
                                <td><?= esc($l['gate_in_at'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

