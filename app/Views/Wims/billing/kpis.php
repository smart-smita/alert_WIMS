<?= $this->extend('Wims/layout') ?>
<?= $this->section('breadcrumb_title_li') ?><li class="breadcrumb-item text-muted">Billing &amp; Reports</li><li class="breadcrumb-item text-dark">KPI Dashboard</li><?= $this->endSection() ?>
<?= $this->section('main_body') ?>
<div class="row g-3">
    <?php foreach ($kpis as $label => $val): ?>
        <div class="col-sm-6 col-lg-3">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted text-uppercase small fw-bold"><?= esc(str_replace('_', ' ', $label)) ?></div>
                    <div class="fs-2 fw-bold mt-1"><?= esc((string) $val) ?></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?= $this->endSection() ?>
