<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Security</li>
<li class="breadcrumb-item text-dark">Users</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?= view('Wims/_alerts') ?>

<div class="row g-5">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title fw-bold">Create User</h3></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/users/store') ?>
    <?= csrf_field() ?>">
                    <?= csrf_field() ?>
                    <div class="mb-2">
                        <label class="form-label required fs-8">Username</label>
                        <input type="text" name="username" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label required fs-8">Email</label>
                        <input type="email" name="email" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label required fs-8">Full Name</label>
                        <input type="text" name="full_name" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label required fs-8">Password</label>
                        <input type="password" name="password" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label required fs-8">Role</label>
                        <select name="role_id" class="form-select form-select-sm" required>
                            <?php foreach ($roles as $r): ?>
                                <option value="<?= (int) $r['id'] ?>"><?= esc($r['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary w-100">Create User</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title fw-bold">Company Users</h3></div>
            <div class="card-body pt-0 table-responsive">
                <table class="table table-row-dashed align-middle fs-7">
                    <thead>
                        <tr class="text-muted fw-bold text-uppercase">
                            <th>Username</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td class="fw-bold"><?= esc($u['username']) ?></td>
                                <td><?= esc($u['full_name']) ?></td>
                                <td><?= esc($u['email']) ?></td>
                                <td><span class="badge badge-light-<?= $u['status'] === 'active' ? 'success' : 'secondary' ?>"><?= esc($u['status']) ?></span></td>
                                <td>
                                    <?php if ($u['status'] === 'active'): ?>
                                        <form method="post" action="<?= base_url('wims/users/deactivate/' . (int) $u['id']) ?>
    <?= csrf_field() ?>">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-xs btn-light-danger">Deactivate</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

