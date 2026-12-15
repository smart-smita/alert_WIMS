<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Rack Safety</li>
<li class="breadcrumb-item text-dark">Inspection Schedule</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-header"><h5 class="card-title mb-0">Schedule Inspection</h5></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/safety/schedule/store') ?>">
    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label">Warehouse</label>
                        <select name="warehouse_id" class="form-select" required>
                            <?php foreach ($warehouses as $w): ?><option value="<?= (int) $w['id'] ?>"><?= esc(($w['warehouse_code'] ?? '') . ' - ' . ($w['warehouse_name'] ?? '')) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Rack</label>
                        <select name="rack_id" class="form-select" required>
                            <?php foreach ($racks as $r): ?><option value="<?= (int) $r['id'] ?>"><?= esc($r['rack_code']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Template</label>
                        <select name="template_id" class="form-select">
                            <option value="">-- Ad-hoc --</option>
                            <?php foreach ($templates as $t): ?><option value="<?= (int) $t['id'] ?>"><?= esc($t['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3"><label class="form-label">Scheduled Date</label><input type="date" name="scheduled_date" class="form-control" value="<?= gmdate('Y-m-d') ?>" /></div>
                    <div class="mb-3"><label class="form-label">Due Date</label><input type="date" name="due_date" class="form-control" value="<?= gmdate('Y-m-d', strtotime('+7 days')) ?>" /></div>
                    <button type="submit" class="btn btn-primary w-100">Schedule Inspection</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header"><h5 class="card-title mb-0">Scheduled &amp; Overdue Inspections</h5></div>
            <div class="card-body table-responsive">
                <table class="table table-hover">
                    <thead><tr><th>Rack</th><th>Template</th><th>Due Date</th><th>Severity</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($inspections as $i): ?>
                        <tr>
                            <td><?= esc($i['rack_code'] ?? '-') ?></td>
                            <td><?= esc($i['template_name'] ?? $i['finding_title']) ?></td>
                            <td><?= esc($i['due_date'] ?? $i['inspection_date']) ?></td>
                            <td><?= esc($i['severity']) ?></td>
                            <td><span class="badge <?= ($i['inspection_status'] === 'overdue' || $i['inspection_status'] === 'Open') ? 'bg-danger' : 'bg-info text-dark' ?>"><?= esc($i['inspection_status']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
