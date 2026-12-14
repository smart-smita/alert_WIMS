<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Handling Units</li>
<li class="breadcrumb-item text-dark">Label Print</li>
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
            <div class="card-header"><h5 class="card-title mb-0">Generate Barcode / QR Label</h5></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/handling-units/labels/print') ?>
    <?= csrf_field() ?>">
                    <div class="mb-3">
                        <label class="form-label">Handling Unit</label>
                        <select name="handling_unit_id" class="form-select" required>
                            <?php foreach ($units as $u): ?>
                                <option value="<?= (int) $u['id'] ?>"><?= esc($u['hu_no'] . ($u['sscc'] ? ' | SSCC ' . $u['sscc'] : '')) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Template</label>
                        <select name="template_id" class="form-select">
                            <?php foreach ($templates as $t): ?>
                                <option value="<?= (int) $t['id'] ?>"><?= esc($t['name'] . ' (' . $t['barcode_format'] . ')') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Format Override (optional)</label>
                        <select name="barcode_format" class="form-select">
                            <option value="">-- Use Template Default --</option>
                            <option value="code128">Code 128</option>
                            <option value="gs1_128">GS1-128</option>
                            <option value="qr">QR Code</option>
                            <option value="code128_qr">Code 128 + QR</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Copies</label>
                        <input type="number" name="copies" class="form-control" value="1" min="1" max="100" />
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Generate &amp; Print Label</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <?php if (!empty($preview)): ?>
            <div class="card shadow-sm mb-4 border-primary">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Label Preview (<?= esc($preview['barcode_format']) ?>)</h5>
                    <button type="button" class="btn btn-sm btn-dark" onclick="window.print()">Print</button>
                </div>
                <div class="card-body">
                    <?= $preview['rendered_html'] ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm">
            <div class="card-header"><h5 class="card-title mb-0">Recent Print Jobs</h5></div>
            <div class="card-body table-responsive">
                <table class="table table-sm">
                    <thead><tr><th>HU No</th><th>Template</th><th>Format</th><th>Value</th><th>Copies</th><th>Printed At</th></tr></thead>
                    <tbody>
                    <?php foreach ($jobs as $j): ?>
                        <tr>
                            <td><?= esc($j['hu_no'] ?? '-') ?></td>
                            <td><?= esc($j['template_name'] ?? '-') ?></td>
                            <td><code><?= esc($j['barcode_format']) ?></code></td>
                            <td><code><?= esc($j['barcode_value']) ?></code></td>
                            <td><?= (int) $j['copies'] ?></td>
                            <td><?= esc($j['printed_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($jobs === []): ?>
                        <tr><td colspan="6" class="text-center text-muted">No print jobs yet.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
