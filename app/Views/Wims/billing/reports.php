<?= $this->extend('Wims/layout') ?>
<?= $this->section('breadcrumb_title_li') ?><li class="breadcrumb-item text-muted">Billing &amp; Reports</li><li class="breadcrumb-item text-dark">Reports &amp; Export</li><?= $this->endSection() ?>
<?= $this->section('main_body') ?>
<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="get" action="<?= base_url('wims/billing/reports') ?>" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Report</label>
                <select name="report" class="form-select">
                    <?php foreach ($reports as $k => $meta): ?>
                        <option value="<?= esc($k) ?>" <?= $reportKey === $k ? 'selected' : '' ?>><?= esc($meta['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2"><label class="form-label">From</label><input type="date" name="date_from" class="form-control" value="<?= esc($filters['date_from'] ?? '') ?>" /></div>
            <div class="col-md-2"><label class="form-label">To</label><input type="date" name="date_to" class="form-control" value="<?= esc($filters['date_to'] ?? '') ?>" /></div>
            <div class="col-md-2"><label class="form-label">Search</label><input type="text" name="search" class="form-control" value="<?= esc($filters['search'] ?? '') ?>" /></div>
            <div class="col-md-3 d-flex gap-1">
                <button type="submit" class="btn btn-primary">Filter</button>
                <button type="submit" name="export" value="excel" class="btn btn-success">Excel</button>
                <button type="submit" name="export" value="pdf" class="btn btn-danger">PDF</button>
            </div>
        </form>
    </div>
</div>
<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between">
        <h5 class="mb-0"><?= esc($result['title']) ?></h5>
        <span class="text-muted">Total rows: <?= (int) $result['total'] ?></span>
    </div>
    <div class="card-body table-responsive">
        <?php if (!empty($result['rows'])): ?>
            <table class="table table-sm table-striped">
                <thead><tr><?php foreach (array_keys($result['rows'][0]) as $col): ?><th><?= esc($col) ?></th><?php endforeach; ?></tr></thead>
                <tbody>
                <?php foreach ($result['rows'] as $r): ?>
                    <tr><?php foreach ($r as $v): ?><td><?= esc((string) ($v ?? '')) ?></td><?php endforeach; ?></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="text-muted text-center py-4">No matching records for this report.</div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
