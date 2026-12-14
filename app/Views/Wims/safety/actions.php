<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Rack Safety</li>
<li class="breadcrumb-item text-dark">Corrective Actions</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<div class="card shadow-sm">
    <div class="card-header"><h5 class="card-title mb-0">Corrective Actions</h5></div>
    <div class="card-body table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Rack / Position</th>
                    <th>Title</th>
                    <th>Severity</th>
                    <th>Source</th>
                    <th>Target Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($actions as $a): ?>
                <tr>
                    <td><?= esc(($a['rack_code'] ?? '-') . ($a['location_code'] ? ' / ' . $a['location_code'] : '')) ?></td>
                    <td><?= esc($a['title']) ?></td>
                    <td><span class="badge <?= $a['severity'] === 'Critical' ? 'bg-danger' : 'bg-warning text-dark' ?>"><?= esc($a['severity']) ?></span></td>
                    <td><?= esc($a['source_type'] . ' #' . $a['source_id']) ?></td>
                    <td><?= esc($a['target_date'] ?? '-') ?></td>
                    <td><span class="badge bg-info text-dark"><?= esc($a['status']) ?></span></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($actions === []): ?>
                <tr><td colspan="6" class="text-center text-muted">No corrective actions yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
