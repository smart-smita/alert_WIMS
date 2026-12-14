<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Inbound</li>
<li class="breadcrumb-item text-dark">Putaway Scan</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?= view('Wims/_alerts') ?>

<h2 class="fw-bolder mb-4">Putaway Tasks (Scan Position &amp; Confirm)</h2>

<div class="row g-4">
    <?php if (empty($tasks)): ?>
        <div class="col-12"><div class="alert alert-info">No putaway tasks pending.</div></div>
    <?php else: foreach ($tasks as $t): ?>
        <div class="col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold fs-5"><?= esc(($t['sku'] ?? '') . ' — ' . ($t['product_name'] ?? '')) ?></span>
                        <span class="badge badge-light-<?= $t['status'] === 'confirmed' ? 'success' : 'warning' ?>"><?= esc($t['status']) ?></span>
                    </div>
                    <div class="mb-3 fs-7">
                        Qty: <strong><?= number_format((float) $t['qty'], 2) ?></strong> &middot;
                        Status: <strong><?= esc($t['stock_status']) ?></strong> &middot;
                        Recommended: <code><?= esc($t['recommended_code'] ?: 'Manual') ?></code>
                    </div>

                    <?php if ($t['status'] === 'pending'): ?>
                        <form method="post" action="<?= base_url('wims/receiving/putaway/confirm/' . (int) $t['id']) ?>
    <?= csrf_field() ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="idempotency_key" value="<?= esc('put-' . $t['id'] . '-' . bin2hex(random_bytes(4))) ?>">
                            <div class="mb-2">
                                <input type="text" name="location_code" class="form-control form-control-lg" value="<?= esc($t['recommended_code'] ?? '') ?>" placeholder="Scan Position Barcode..." required>
                            </div>
                            <div class="mb-3">
                                <input type="text" name="override_reason" class="form-control form-control-sm" placeholder="Override reason (required if different from recommended)">
                            </div>
                            <button type="submit" class="btn btn-primary btn-lg w-100 py-3 fw-bold">Scan &amp; Confirm Putaway</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; endif; ?>
</div>
<?= $this->endSection() ?>

