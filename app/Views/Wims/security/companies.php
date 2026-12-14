<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Security</li>
<li class="breadcrumb-item text-dark">Companies</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?= view('Wims/_alerts') ?>

<div class="row g-5">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title fw-bold">Create Company</h3></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/companies/store') ?>
    <?= csrf_field() ?>">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label required fs-8">Company Code</label>
                        <input type="text" name="code" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label required fs-8">Company Name</label>
                        <input type="text" name="name" class="form-control form-control-sm" required>
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary w-100">Create Company</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title fw-bold">Registered Companies</h3></div>
            <div class="card-body pt-0 table-responsive">
                <table class="table table-row-dashed align-middle fs-7">
                    <thead>
                        <tr class="text-muted fw-bold text-uppercase">
                            <th>ID</th>
                            <th>Code</th>
                            <th>Name</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($companies as $c): ?>
                            <tr>
                                <td><?= (int) $c['id'] ?></td>
                                <td class="fw-bold"><?= esc($c['code']) ?></td>
                                <td><?= esc($c['name']) ?></td>
                                <td><span class="badge badge-light-<?= $c['status'] === 'active' ? 'success' : 'secondary' ?>"><?= esc($c['status']) ?></span></td>
                                <td>
                                    <?php if ($c['status'] === 'active'): ?>
                                        <form method="post" action="<?= base_url('wims/companies/deactivate/' . (int) $c['id']) ?>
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

