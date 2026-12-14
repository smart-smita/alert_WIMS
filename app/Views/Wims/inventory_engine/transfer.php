<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Inventory Engine</li>
<li class="breadcrumb-item text-dark">Stock Movement</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?= view('Wims/_alerts') ?>

<div class="card">
    <div class="card-header"><h3 class="card-title fw-bold">Receive / Transfer / Issue (Idempotent &amp; Locked)</h3></div>
    <div class="card-body">
        <form method="post" action="<?= base_url('wims/inv/transfer') ?>
    <?= csrf_field() ?>" class="row g-3">
            <?= csrf_field() ?>
            <input type="hidden" name="idempotency_key" value="<?= esc(bin2hex(random_bytes(8))) ?>">
            <div class="col-md-3">
                <label class="fs-8">Operation</label>
                <select name="op" class="form-select form-select-sm">
                    <option value="transfer">Transfer</option>
                    <option value="receive">Receive</option>
                    <option value="issue">Issue</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="fs-8">Product</label>
                <select name="product_id" class="form-select form-select-sm" required>
                    <?php foreach ($products as $p): ?><option value="<?= (int) $p['id'] ?>"><?= esc($p['sku'] . ' - ' . $p['product_name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="fs-8">From Position</label>
                <select name="from_position_id" class="form-select form-select-sm">
                    <option value="">-- N/A for Receive --</option>
                    <?php foreach ($positions as $pos): ?><option value="<?= (int) $pos['id'] ?>"><?= esc($pos['location_code']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="fs-8">To Position</label>
                <select name="to_position_id" class="form-select form-select-sm">
                    <option value="">-- N/A for Issue --</option>
                    <?php foreach ($positions as $pos): ?><option value="<?= (int) $pos['id'] ?>"><?= esc($pos['location_code']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3"><label class="fs-8">Qty</label><input type="number" step="0.0001" name="qty" class="form-control form-control-sm" required></div>
            <div class="col-md-6"><label class="fs-8">Reason</label><input type="text" name="reason" class="form-control form-control-sm" value="Standard movement"></div>
            <div class="col-md-3 d-flex align-items-end"><button type="submit" class="btn btn-sm btn-primary w-100">Execute</button></div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

