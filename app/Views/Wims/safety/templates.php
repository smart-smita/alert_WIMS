<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Rack Safety</li>
<li class="breadcrumb-item text-dark">Inspection Templates</li>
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
            <div class="card-header"><h5 class="card-title mb-0">New Inspection Template</h5></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/safety/templates/store') ?>">
    <?= csrf_field() ?>
                    <div class="mb-3"><label class="form-label">Code</label><input type="text" name="code" class="form-control" required placeholder="INSP-MONTHLY" /></div>
                    <div class="mb-3"><label class="form-label">Name</label><input type="text" name="name" class="form-control" required placeholder="Monthly Structural Check" /></div>
                    <div class="mb-3"><label class="form-label">Frequency (days)</label><input type="number" name="frequency_days" class="form-control" value="30" min="1" /></div>
                    <div class="mb-3"><label class="form-label">Initial Checklist Question</label><input type="text" name="question_text" class="form-control" placeholder="Are upright frames plumb and undamaged?" /></div>
                    <div class="mb-3">
                        <label class="form-label">Default Severity on Fail</label>
                        <select name="default_severity" class="form-select">
                            <option>Critical</option><option>High</option><option selected>Medium</option><option>Low</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Create Template</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header"><h5 class="card-title mb-0">Templates</h5></div>
            <div class="card-body table-responsive">
                <table class="table table-hover">
                    <thead><tr><th>Code</th><th>Name</th><th>Frequency</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($templates as $t): ?>
                        <tr>
                            <td><code><?= esc($t['code']) ?></code></td>
                            <td><?= esc($t['name']) ?></td>
                            <td>Every <?= (int) $t['frequency_days'] ?> day(s)</td>
                            <td><span class="badge bg-success"><?= $t['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($templates === []): ?>
                        <tr><td colspan="4" class="text-center text-muted">No templates yet.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
