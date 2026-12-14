<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Outbound</li>
<li class="breadcrumb-item text-dark">Packing &amp; Labels</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?= view('Wims/_alerts') ?>

<div class="row g-5">
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header"><h3 class="card-title fw-bold">Pack Allocated Orders</h3></div>
            <div class="card-body">
                <?php foreach ($orders as $o): if ($o['status'] === 'allocated' || $o['status'] === 'picking'): ?>
                    <form method="post" action="<?= base_url('wims/outbound/pack/' . (int) $o['id']) ?>
    <?= csrf_field() ?>" class="border rounded p-3 mb-3">
                        <?= csrf_field() ?>
                        <div class="fw-bold mb-2"><?= esc($o['order_no'] . ' — ' . $o['customer_name']) ?></div>
                        <div class="row g-2 mb-2">
                            <div class="col-6"><input type="text" name="package_no" class="form-control form-control-sm" placeholder="PKG No (Auto)"></div>
                            <div class="col-6"><input type="number" step="0.1" name="weight_kg" class="form-control form-control-sm" placeholder="Weight (kg)"></div>
                        </div>
                        <button type="submit" class="btn btn-sm btn-primary w-100">Pack Order</button>
                    </form>
                <?php endif; endforeach; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card">
            <div class="card-header"><h3 class="card-title fw-bold">Packages</h3></div>
            <div class="card-body pt-0 table-responsive">
                <table class="table table-row-dashed fs-8">
                    <thead><tr><th>Package No</th><th>Weight (kg)</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php foreach ($packages as $p): ?>
                            <tr>
                                <td class="fw-bold"><?= esc($p['package_no']) ?></td>
                                <td><?= number_format((float) $p['weight_kg'], 2) ?></td>
                                <td><span class="badge badge-light-primary"><?= esc($p['status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

