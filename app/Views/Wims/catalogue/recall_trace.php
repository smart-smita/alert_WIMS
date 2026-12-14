<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Catalogue</li>
<li class="breadcrumb-item text-dark">Batch Recall Trace</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<div class="card mb-5">
    <div class="card-body">
        <form method="get" action="<?= base_url('wims/recall-trace') ?>" class="row g-2">
            <div class="col-md-9">
                <select name="batch_id" class="form-select form-select-sm">
                    <?php foreach ($batches as $b): ?>
                        <option value="<?= (int) $b['id'] ?>"><?= esc($b['batch_no'] . ' (' . ($b['sku'] ?? '') . ')') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3"><button type="submit" class="btn btn-sm btn-danger w-100">Trace Batch</button></div>
        </form>
    </div>
</div>

<?php if ($trace !== null): ?>
    <div class="row g-5">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header"><h3 class="card-title fw-bold">Positions Holding Batch <?= esc($trace['batch']['batch_no']) ?></h3></div>
                <div class="card-body pt-0 table-responsive">
                    <table class="table table-row-dashed fs-8">
                        <thead><tr><th>Location</th><th>Qty On Hand</th></tr></thead>
                        <tbody>
                            <?php foreach ($trace['positions'] as $p): ?>
                                <tr><td><code><?= esc($p['location_code'] ?? '') ?></code></td><td><?= number_format((float) $p['qty_on_hand'], 2) ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header"><h3 class="card-title fw-bold">Dispatches for Batch</h3></div>
                <div class="card-body pt-0 table-responsive">
                    <table class="table table-row-dashed fs-8">
                        <thead><tr><th>Reference</th><th>Qty</th><th>Date</th></tr></thead>
                        <tbody>
                            <?php foreach ($trace['dispatches'] as $d): ?>
                                <tr><td><?= esc($d['reference_no'] ?? '') ?></td><td><?= number_format((float) $d['qty'], 2) ?></td><td><?= esc($d['created_at'] ?? '') ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>

