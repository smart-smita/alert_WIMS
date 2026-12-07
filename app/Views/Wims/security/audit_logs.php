<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Security</li>
<li class="breadcrumb-item text-dark">Audit Logs</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<div class="card">
    <div class="card-header"><h3 class="card-title fw-bold">Immutable Security &amp; Audit Log</h3></div>
    <div class="card-body pt-0 table-responsive">
        <table class="table table-row-dashed align-middle fs-8">
            <thead>
                <tr class="text-muted fw-bold text-uppercase">
                    <th>UTC Time</th>
                    <th>User ID</th>
                    <th>Action</th>
                    <th>Entity</th>
                    <th>IP</th>
                    <th>Request ID</th>
                    <th>After</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-6">No audit entries recorded yet.</td></tr>
                <?php else: foreach ($logs as $l): ?>
                    <tr>
                        <td><?= esc($l['created_at']) ?></td>
                        <td><?= esc((string) ($l['user_id'] ?? '-')) ?></td>
                        <td><span class="badge badge-light-<?= $l['action'] === 'denied' ? 'danger' : 'primary' ?>"><?= esc($l['action']) ?></span></td>
                        <td><?= esc($l['entity_type'] . '#' . ($l['entity_id'] ?? '')) ?></td>
                        <td><?= esc($l['ip_address'] ?? '') ?></td>
                        <td><code><?= esc($l['request_id'] ?? '') ?></code></td>
                        <td class="text-truncate" style="max-width:260px;"><code><?= esc($l['after_json'] ?? '') ?></code></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

