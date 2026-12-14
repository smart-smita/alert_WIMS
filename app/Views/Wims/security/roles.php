<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Security</li>
<li class="breadcrumb-item text-dark">Roles &amp; Permissions</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?= view('Wims/_alerts') ?>

<div class="row g-5">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title fw-bold">Roles</h3></div>
            <div class="list-group list-group-flush">
                <?php foreach ($roles as $r): ?>
                    <a href="<?= base_url('wims/roles?role_id=' . (int) $r['id']) ?>"
                       class="list-group-item list-group-item-action d-flex justify-content-between align-items-center <?= (int) $selectedRoleId === (int) $r['id'] ? 'active' : '' ?>">
                        <span><?= esc($r['name']) ?></span>
                        <?php if ((int) $r['is_read_only'] === 1): ?>
                            <span class="badge bg-secondary">Read-Only</span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title fw-bold">Permission Matrix</h3></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/roles/permissions/' . (int) $selectedRoleId) ?>
    <?= csrf_field() ?>">
                    <?= csrf_field() ?>
                    <div class="row g-3 mb-4">
                        <?php foreach ($permissions as $p): ?>
                            <div class="col-md-6">
                                <label class="form-check form-check-sm">
                                    <input class="form-check-input" type="checkbox" name="permission_ids[]" value="<?= (int) $p['id'] ?>"
                                        <?= in_array((int) $p['id'], $assignedPermIds, true) ? 'checked' : '' ?>>
                                    <span class="form-check-label fs-8">
                                        <strong><?= esc($p['code']) ?></strong> &mdash; <?= esc($p['description'] ?? '') ?>
                                    </span>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary">Save Role Permissions</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

