<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Inventory Engine</li>
<li class="breadcrumb-item text-dark">Stock Ledger</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?= view('Wims/_alerts') ?>

<div class="d-flex justify-content-between align-items-center mb-5">
    <h2 class="fw-bolder mb-0">Immutable Stock Ledger</h2>
    <form method="get" action="<?= base_url('wims/inv/ledger') ?>" class="d-flex gap-2">
        <select name="txn_type" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">All Types</option>
            <?php foreach (['opening', 'receive', 'issue', 'transfer', 'reserve', 'release', 'adjust', 'reverse'] as $t): ?>
                <option value="<?= $t ?>" <?= $type === $t ? 'selected' : '' ?>><?= esc($t) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<div class="card">
    <div class="card-body pt-4 table-responsive">
        <table class="table table-row-dashed fs-8">
            <thead><tr class="text-muted fw-bold"><th>UTC Time</th><th>Type</th><th>Idempotency Key</th><th>Product</th><th>From &rarr; To</th><th>Qty</th><th>Reason</th></tr></thead>
            <tbody>
                <?php foreach ($txns as $t): ?>
                    <tr>
                        <td><?= esc($t['created_at']) ?></td>
                        <td><span class="badge badge-light-primary"><?= esc($t['txn_type']) ?></span></td>
                        <td><code><?= esc($t['idempotency_key']) ?></code></td>
                        <td><?= esc(($t['sku'] ?? '') . ' - ' . ($t['product_name'] ?? '')) ?></td>
                        <td><?= esc(($t['from_code'] ?: 'IN') . ' → ' . ($t['to_code'] ?: 'OUT')) ?></td>
                        <td class="fw-bold"><?= number_format((float) $t['qty'], 4) ?></td>
                        <td><?= esc($t['reason'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

