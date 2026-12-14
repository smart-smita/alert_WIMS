<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Outbound</li>
<li class="breadcrumb-item text-dark">Loading &amp; Gate-Out</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?= view('Wims/_alerts') ?>

<div class="row g-5">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><h3 class="card-title fw-bold">Load Vehicle &amp; Gate-Out</h3></div>
            <div class="card-body">
                <?php foreach ($orders as $o): if (in_array($o['status'], ['packed', 'loaded'], true)): ?>
                    <div class="border rounded p-3 mb-3">
                        <div class="fw-bold mb-2"><?= esc($o['order_no'] . ' (' . $o['status'] . ')') ?></div>
                        <?php if ($o['status'] === 'packed'): ?>
                            <form method="post" action="<?= base_url('wims/outbound/load/' . (int) $o['id']) ?>
    <?= csrf_field() ?>" class="row g-2">
                                <?= csrf_field() ?>
                                <div class="col-5"><input type="text" name="vehicle_no" class="form-control form-control-sm" placeholder="Vehicle No" required></div>
                                <div class="col-4"><input type="text" name="driver_name" class="form-control form-control-sm" placeholder="Driver"></div>
                                <div class="col-3"><button type="submit" class="btn btn-sm btn-info w-100">Load</button></div>
                            </form>
                        <?php elseif ($o['status'] === 'loaded'): ?>
                            <form method="post" action="<?= base_url('wims/outbound/gate-out/' . (int) $o['id']) ?>
    <?= csrf_field() ?>">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-danger w-100 py-2 fw-bold">Confirm Gate-Out &amp; Dispatch</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endif; endforeach; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><h3 class="card-title fw-bold">Gate-Out Logs</h3></div>
            <div class="card-body pt-0 table-responsive">
                <table class="table table-row-dashed fs-8">
                    <thead><tr><th>Gate Pass</th><th>Vehicle</th><th>Gate Out (UTC)</th></tr></thead>
                    <tbody>
                        <?php foreach ($logs as $l): ?>
                            <tr>
                                <td class="fw-bold"><?= esc($l['gate_pass_no']) ?></td>
                                <td><?= esc($l['vehicle_no']) ?></td>
                                <td><?= esc($l['gate_out_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

