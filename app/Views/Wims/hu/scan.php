<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Handling Units</li>
<li class="breadcrumb-item text-dark">Scan &amp; Status</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card shadow-sm">
            <div class="card-header"><h5 class="card-title mb-0">Scan Handling Unit</h5></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/handling-units/scan') ?>
    <?= csrf_field() ?>">
                    <div class="mb-3">
                        <label class="form-label">Scan HU No / SSCC / Barcode</label>
                        <input type="text" name="scan_code" class="form-control form-control-lg" autofocus required placeholder="Scan or type HU / SSCC" />
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Target Position (optional)</label>
                        <select name="to_position_id" class="form-select">
                            <option value="">-- Keep Current Position --</option>
                            <?php foreach ($positions as $p): ?>
                                <option value="<?= (int) $p['id'] ?>"><?= esc($p['location_code']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">New Status (optional)</label>
                        <select name="status" class="form-select">
                            <option value="">-- Keep Current Status --</option>
                            <?php foreach ($statuses as $st): ?>
                                <option value="<?= esc($st) ?>"><?= esc($st) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Notes</label>
                        <input type="text" name="notes" class="form-control" placeholder="Scan checkpoint note" />
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg w-100">Confirm Scan &amp; Record Movement</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="card-header"><h5 class="card-title mb-0">Recent Movements &amp; Scans</h5></div>
            <div class="card-body table-responsive">
                <table class="table table-sm table-striped align-middle">
                    <thead>
                        <tr>
                            <th>Time (UTC)</th>
                            <th>HU No</th>
                            <th>Event</th>
                            <th>Status</th>
                            <th>To Location</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($recent as $r): ?>
                        <tr>
                            <td><?= esc($r['created_at']) ?></td>
                            <td><strong><?= esc($r['hu_no'] ?? '-') ?></strong></td>
                            <td><span class="badge bg-secondary"><?= esc($r['event_type']) ?></span></td>
                            <td><?= esc(($r['from_status'] ?? '-') . ' -> ' . ($r['to_status'] ?? '-')) ?></td>
                            <td><?= esc($r['to_location'] ?? '-') ?></td>
                            <td><?= esc($r['notes'] ?? '') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($recent === []): ?>
                        <tr><td colspan="6" class="text-center text-muted">No scan movements recorded yet.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
