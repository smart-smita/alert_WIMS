<?= $this->extend('Wims/layout') ?>
<?= $this->section('breadcrumb_title_li') ?><li class="breadcrumb-item text-muted">Billing</li><li class="breadcrumb-item text-dark">Rate Cards &amp; Taxes</li><?= $this->endSection() ?>
<?= $this->section('main_body') ?>
<?php if (session()->getFlashdata('success')): ?><div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div><?php endif; ?>
<?php if (session()->getFlashdata('error')): ?><div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div><?php endif; ?>
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card shadow-sm mb-4"><div class="card-header"><h5 class="mb-0">New Rate Card</h5></div><div class="card-body">
            <form method="post" action="<?= base_url('wims/billing/rate-cards/store') ?>
    <?= csrf_field() ?>" class="row g-2">
                <div class="col-md-6"><label class="form-label">Code</label><input type="text" name="code" class="form-control" required /></div>
                <div class="col-md-6"><label class="form-label">Name</label><input type="text" name="name" class="form-control" required /></div>
                <div class="col-md-6"><label class="form-label">Client (optional)</label><select name="client_id" class="form-select"><option value="">-- Company Default --</option><?php foreach ($clients as $c): ?><option value="<?= (int) $c['id'] ?>"><?= esc($c['name']) ?></option><?php endforeach; ?></select></div>
                <div class="col-md-6"><label class="form-label">Charge Type</label><select name="charge_type" class="form-select"><?php foreach ($charges as $ch): ?><option value="<?= esc($ch) ?>"><?= esc($ch) ?></option><?php endforeach; ?></select></div>
                <div class="col-md-4"><label class="form-label">Basis</label><select name="basis" class="form-select"><?php foreach ($bases as $b): ?><option value="<?= esc($b) ?>"><?= esc($b) ?></option><?php endforeach; ?></select></div>
                <div class="col-md-4"><label class="form-label">Rate</label><input type="number" step="0.01" name="rate_amount" class="form-control" value="1.00" /></div>
                <div class="col-md-4"><label class="form-label">Min Charge</label><input type="number" step="0.01" name="minimum_charge" class="form-control" value="0.00" /></div>
                <div class="col-12 mt-2"><button type="submit" class="btn btn-primary w-100">Create Rate Card</button></div>
            </form>
        </div></div>
    </div>
    <div class="col-lg-6">
        <div class="card shadow-sm mb-4"><div class="card-header"><h5 class="mb-0">Company Tax Rules (Configurable)</h5></div><div class="card-body">
            <form method="post" action="<?= base_url('wims/billing/taxes/store') ?>
    <?= csrf_field() ?>" class="row g-2 mb-3">
                <div class="col-3"><input type="text" name="code" class="form-control" placeholder="GST" required /></div>
                <div class="col-5"><input type="text" name="name" class="form-control" placeholder="Goods & Services Tax" required /></div>
                <div class="col-2"><input type="number" step="0.01" name="rate_percent" class="form-control" placeholder="18" required /></div>
                <div class="col-2"><button type="submit" class="btn btn-dark w-100">Add</button></div>
            </form>
            <table class="table table-sm"><thead><tr><th>Code</th><th>Name</th><th>Rate %</th></tr></thead><tbody>
            <?php foreach ($taxes as $t): ?><tr><td><code><?= esc($t['code']) ?></code></td><td><?= esc($t['name']) ?></td><td><?= esc($t['rate_percent']) ?>%</td></tr><?php endforeach; ?>
            </tbody></table>
        </div></div>
    </div>
</div>
<?= $this->endSection() ?>
