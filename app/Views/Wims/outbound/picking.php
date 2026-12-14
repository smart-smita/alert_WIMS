<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Outbound</li>
<li class="breadcrumb-item text-dark">Pick Lists</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?= view('Wims/_alerts') ?>

<h2 class="fw-bolder mb-4">Pick List Execution</h2>
<div class="row g-4">
    <?php foreach ($lines as $l): ?>
        <div class="col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2">
                        <strong><?= esc(($l['sku'] ?? '') . ' — ' . ($l['product_name'] ?? '')) ?></strong>
                        <span class="badge badge-light-<?= $l['status'] === 'picked' ? 'success' : 'warning' ?>"><?= esc($l['status']) ?></span>
                    </div>
                    <div class="fs-8 mb-3">
                        Pick List: <strong><?= esc($l['pick_list_no'] ?? '') ?></strong> &middot;
                        From: <code><?= esc($l['location_code'] ?? '') ?></code> &middot;
                        Target Qty: <strong><?= number_format((float) $l['target_qty'], 2) ?></strong>
                    </div>
                    <?php if ($l['status'] === 'pending'): ?>
                        <form method="post" action="<?= base_url('wims/outbound/pick/' . (int) $l['id']) ?>
    <?= csrf_field() ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="product_id" value="<?= (int) $l['product_id'] ?>">
                            <div class="row g-2 mb-2">
                                <div class="col-7"><input type="text" name="location_code" class="form-control form-control-sm" value="<?= esc($l['location_code'] ?? '') ?>" placeholder="Scan Location" required></div>
                                <div class="col-5"><input type="number" step="0.0001" name="picked_qty" class="form-control form-control-sm" value="<?= esc((string) $l['target_qty']) ?>" required></div>
                            </div>
                            <button type="submit" class="btn btn-primary w-100 py-2 fw-bold">Scan &amp; Confirm Pick</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?= $this->endSection() ?>

