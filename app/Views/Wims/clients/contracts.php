<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Clients &amp; Space</li>
<li class="breadcrumb-item text-dark">Contracts</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?= view('Wims/_alerts') ?>

<div class="row g-5">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title fw-bold">Add Contract</h3></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/client-contracts/store') ?>
    <?= csrf_field() ?>">
                    <?= csrf_field() ?>
                    <div class="mb-2">
                        <label class="fs-8 required">Client</label>
                        <select name="client_id" class="form-select form-select-sm" required>
                            <?php foreach ($clients as $c): ?><option value="<?= (int) $c['id'] ?>"><?= esc($c['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="fs-8 required">Warehouse</label>
                        <select name="warehouse_id" class="form-select form-select-sm" required>
                            <?php foreach ($warehouses as $w): ?><option value="<?= (int) $w['id'] ?>"><?= esc($w['warehouse_name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2"><label class="fs-8 required">Contract No</label><input type="text" name="contract_no" class="form-control form-control-sm" required></div>
                    <div class="row g-2 mb-3">
                        <div class="col-6"><label class="fs-9">Start</label><input type="date" name="start_date" class="form-control form-control-sm" required></div>
                        <div class="col-6"><label class="fs-9">End</label><input type="date" name="end_date" class="form-control form-control-sm"></div>
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary w-100">Save Contract</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title fw-bold">Client Contracts</h3></div>
            <div class="card-body pt-0 table-responsive">
                <table class="table table-row-dashed fs-7">
                    <thead><tr class="text-muted fw-bold"><th>Contract No</th><th>Client</th><th>Warehouse</th><th>Term</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php foreach ($contracts as $ct): ?>
                            <tr>
                                <td class="fw-bold"><?= esc($ct['contract_no']) ?></td>
                                <td><?= esc($ct['client_name'] ?? '') ?></td>
                                <td><?= esc($ct['warehouse_name'] ?? '') ?></td>
                                <td><?= esc($ct['start_date'] . ' → ' . ($ct['end_date'] ?: 'Open')) ?></td>
                                <td><span class="badge badge-light-success"><?= esc($ct['status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

