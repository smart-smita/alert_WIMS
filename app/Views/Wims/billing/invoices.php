<?= $this->extend('Wims/layout') ?>
<?= $this->section('breadcrumb_title_li') ?><li class="breadcrumb-item text-muted">Billing</li><li class="breadcrumb-item text-dark">Invoices &amp; Payments</li><?= $this->endSection() ?>
<?= $this->section('main_body') ?>
<?php if (session()->getFlashdata('success')): ?><div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div><?php endif; ?>
<?php if (session()->getFlashdata('error')): ?><div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div><?php endif; ?>
<div class="row g-4">
    <div class="col-lg-4"><div class="card shadow-sm"><div class="card-header"><h5 class="mb-0">Generate Draft Invoice</h5></div><div class="card-body">
        <form method="post" action="<?= base_url('wims/billing/invoices/generate') ?>">
    <?= csrf_field() ?>
            <div class="mb-2"><label class="form-label">Client</label><select name="client_id" class="form-select"><?php foreach ($clients as $c): ?><option value="<?= (int) $c['id'] ?>"><?= esc($c['name']) ?></option><?php endforeach; ?></select></div>
            <div class="mb-2"><label class="form-label">Warehouse</label><select name="warehouse_id" class="form-select"><?php foreach ($warehouses as $w): ?><option value="<?= (int) $w['id'] ?>"><?= esc(($w['warehouse_code'] ?? '') . ' - ' . ($w['warehouse_name'] ?? '')) ?></option><?php endforeach; ?></select></div>
            <div class="mb-2"><label class="form-label">Period Start</label><input type="date" name="period_start" class="form-control" value="<?= gmdate('Y-m-01') ?>" /></div>
            <div class="mb-2"><label class="form-label">Period End</label><input type="date" name="period_end" class="form-control" value="<?= gmdate('Y-m-d') ?>" /></div>
            <button type="submit" class="btn btn-primary w-100">Generate Draft</button>
        </form>
    </div></div></div>
    <div class="col-lg-8"><div class="card shadow-sm"><div class="card-header"><h5 class="mb-0">Invoices</h5></div><div class="card-body table-responsive">
        <table class="table table-hover align-middle"><thead><tr><th>Invoice #</th><th>Client</th><th>Total</th><th>Balance</th><th>Status</th><th>Pay</th></tr></thead><tbody>
        <?php foreach ($invoices as $i): ?>
            <tr>
                <td><code><?= esc($i['invoice_no']) ?></code></td>
                <td><?= esc($i['client_name'] ?? '-') ?></td>
                <td><?= esc($i['grand_total']) ?></td>
                <td><strong><?= esc($i['balance_due']) ?></strong></td>
                <td><span class="badge bg-info text-dark"><?= esc($i['status']) ?></span></td>
                <td>
                    <?php if ((float) $i['balance_due'] > 0): ?>
                    <form method="post" action="<?= base_url('wims/billing/invoices/' . (int) $i['id'] . '/pay') ?>" class="d-flex gap-1">
    <?= csrf_field() ?>
                        <input type="number" step="0.01" name="amount" class="form-control form-control-sm" value="<?= esc($i['balance_due']) ?>" style="width:90px" />
                        <button type="submit" class="btn btn-sm btn-success">Pay</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody></table>
    </div></div></div>
</div>
<?= $this->endSection() ?>
