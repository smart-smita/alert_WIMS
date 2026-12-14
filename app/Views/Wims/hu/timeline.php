<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Handling Units</li>
<li class="breadcrumb-item text-dark"><?= esc($handling_unit['hu_no']) ?> Timeline</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<div class="card shadow-sm mb-4">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h4 class="mb-1"><?= esc($handling_unit['hu_no']) ?> <span class="badge bg-primary"><?= esc($handling_unit['status']) ?></span></h4>
            <div class="text-muted">
                Type: <?= esc($handling_unit['hu_type_name'] ?? '-') ?> |
                SSCC: <code><?= esc($handling_unit['sscc'] ?: 'INTERNAL') ?></code> |
                Location: <strong><?= esc($handling_unit['location_code'] ?? 'UNASSIGNED') ?></strong>
            </div>
        </div>
        <a href="<?= base_url('wims/handling-units') ?>" class="btn btn-light">Back to List</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card shadow-sm mb-4">
            <div class="card-header"><h5 class="card-title mb-0">Contents (Unique item_ref Preserved)</h5></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/handling-units/' . (int) $handling_unit['id'] . '/content') ?>
    <?= csrf_field() ?>" class="row g-2 mb-3">
                    <div class="col-5"><input type="text" name="item_ref" class="form-control form-control-sm" placeholder="Unique item_ref" required /></div>
                    <div class="col-4"><input type="number" step="0.0001" name="qty" class="form-control form-control-sm" value="1" required /></div>
                    <div class="col-3"><button type="submit" class="btn btn-sm btn-primary w-100">Add</button></div>
                </form>
                <table class="table table-sm">
                    <thead><tr><th>Item Ref</th><th>SKU</th><th>Qty</th></tr></thead>
                    <tbody>
                    <?php foreach ($contents as $c): ?>
                        <tr>
                            <td><code><?= esc($c['item_ref']) ?></code></td>
                            <td><?= esc($c['sku'] ?? 'N/A') ?></td>
                            <td><?= esc($c['qty'] . ' ' . $c['uom']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($contents === []): ?>
                        <tr><td colspan="3" class="text-muted text-center">No child items yet.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header"><h5 class="card-title mb-0">Nested Child HUs</h5></div>
            <div class="card-body">
                <ul class="list-group list-group-flush">
                    <?php foreach ($children as $ch): ?>
                        <li class="list-group-item d-flex justify-content-between">
                            <span><?= esc($ch['hu_no']) ?> (<?= esc($ch['hu_type_name'] ?? '') ?>)</span>
                            <span class="badge bg-secondary"><?= esc($ch['status']) ?></span>
                        </li>
                    <?php endforeach; ?>
                    <?php if ($children === []): ?>
                        <li class="list-group-item text-muted">No nested child HUs.</li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="card-header"><h5 class="card-title mb-0">Movement History Timeline</h5></div>
            <div class="card-body table-responsive">
                <table class="table table-striped table-sm">
                    <thead>
                        <tr>
                            <th>UTC Time</th>
                            <th>Event</th>
                            <th>From &rarr; To</th>
                            <th>Status</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($movements as $m): ?>
                        <tr>
                            <td><?= esc($m['created_at']) ?></td>
                            <td><span class="badge bg-dark"><?= esc($m['event_type']) ?></span></td>
                            <td><?= esc(($m['from_location'] ?? '-') . ' -> ' . ($m['to_location'] ?? '-')) ?></td>
                            <td><?= esc(($m['from_status'] ?? '-') . ' -> ' . ($m['to_status'] ?? '-')) ?></td>
                            <td><?= esc($m['notes'] ?? '') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
