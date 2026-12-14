<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Inventory Engine</li>
<li class="breadcrumb-item text-dark">Count Sheets</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?= view('Wims/_alerts') ?>

<div class="row g-5">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title fw-bold">New Count Sheet</h3></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/inv/counts/store') ?>
    <?= csrf_field() ?>">
                    <?= csrf_field() ?>
                    <div class="mb-2">
                        <label class="fs-8">Warehouse</label>
                        <select name="warehouse_id" class="form-select form-select-sm" required>
                            <?php foreach ($warehouses as $w): ?><option value="<?= (int) $w['id'] ?>"><?= esc($w['warehouse_name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="fs-8">Count Type</label>
                        <select name="count_type" class="form-select form-select-sm">
                            <option value="cycle">Cycle Count</option>
                            <option value="partial">Partial Count</option>
                            <option value="full">Full Count</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary w-100">Create Count Sheet</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title fw-bold">Count Sheets</h3></div>
            <div class="card-body pt-0 table-responsive">
                <table class="table table-row-dashed fs-8">
                    <thead><tr class="text-muted fw-bold"><th>Reference</th><th>Type</th><th>Status</th><th>Created</th></tr></thead>
                    <tbody>
                        <?php foreach ($counts as $c): ?>
                            <tr>
                                <td class="fw-bold"><?= esc($c['reference_no']) ?></td>
                                <td><?= esc($c['count_type']) ?></td>
                                <td><span class="badge badge-light-primary"><?= esc($c['status']) ?></span></td>
                                <td><?= esc($c['created_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

