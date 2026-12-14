<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Configuration</li>
<li class="breadcrumb-item text-dark">Warehouse Categories</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?= view('Wims/_alerts') ?>

<div class="row g-5">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title fw-bold">Add Category</h3></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/warehouse-categories/store') ?>
    <?= csrf_field() ?>">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label required fs-8">Code</label>
                        <input type="text" name="code" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label required fs-8">Name</label>
                        <input type="text" name="name" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fs-8">Description</label>
                        <input type="text" name="description" class="form-control form-control-sm">
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary w-100">Add Category</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title fw-bold">Warehouse Categories</h3></div>
            <div class="card-body pt-0 table-responsive">
                <table class="table table-row-dashed align-middle fs-7">
                    <thead>
                        <tr class="text-muted fw-bold text-uppercase">
                            <th>Code</th>
                            <th>Name</th>
                            <th>Description</th>
                            <th>Update</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $c): ?>
                            <tr>
                                <td class="fw-bold"><code><?= esc($c['code']) ?></code></td>
                                <td><?= esc($c['name']) ?></td>
                                <td class="text-muted"><?= esc($c['description'] ?? '') ?></td>
                                <td>
                                    <form method="post" action="<?= base_url('wims/warehouse-categories/update/' . (int) $c['id']) ?>
    <?= csrf_field() ?>" class="d-flex gap-2">
                                        <?= csrf_field() ?>
                                        <input type="text" name="name" value="<?= esc($c['name']) ?>" class="form-control form-control-sm">
                                        <button type="submit" class="btn btn-xs btn-light-primary">Save</button>
                                    </form>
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

