<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Rack Safety</li>
<li class="breadcrumb-item text-dark">Rack Status History &amp; QR</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="get" action="<?= base_url('wims/safety/history') ?>" class="row g-2 align-items-center">
            <div class="col-md-9">
                <input type="text" name="qr" class="form-control" placeholder="Scan or paste Rack / Position QR Token (no sensitive data)" value="<?= esc($_GET['qr'] ?? '') ?>" />
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100">Lookup QR Token</button>
            </div>
        </form>
        <?php if (!empty($qrRes)): ?>
            <div class="alert alert-info mt-3 mb-0">
                <strong>Rack:</strong> <?= esc($qrRes['rack']['rack_code']) ?> |
                <strong>Status:</strong> <?= esc($qrRes['rack']['inspection_status'] ?? 'valid') ?> |
                <strong>Open Actions:</strong> <?= count($qrRes['open_actions']) ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header"><h5 class="card-title mb-0">Rack Status History</h5></div>
    <div class="card-body table-responsive">
        <table class="table table-striped table-sm">
            <thead><tr><th>UTC Time</th><th>Rack / Position</th><th>From &rarr; To</th><th>Reason</th><th>Source</th></tr></thead>
            <tbody>
            <?php foreach ($history as $h): ?>
                <tr>
                    <td><?= esc($h['created_at']) ?></td>
                    <td><?= esc(($h['rack_code'] ?? '-') . ($h['location_code'] ? ' / ' . $h['location_code'] : '')) ?></td>
                    <td><?= esc($h['from_status'] . ' -> ' . $h['to_status']) ?></td>
                    <td><?= esc($h['reason']) ?></td>
                    <td><?= esc($h['source_type']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($history === []): ?>
                <tr><td colspan="5" class="text-center text-muted">No status changes recorded yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
