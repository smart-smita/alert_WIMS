<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Configuration</li>
<li class="breadcrumb-item text-dark">Warehouse Master</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?= view('Wims/_alerts') ?>

<div class="d-flex justify-content-between align-items-center mb-5">
    <h2 class="fw-bolder text-dark mb-0">Warehouses</h2>
    <div class="d-flex gap-2">
        <a href="<?= base_url('wims/warehouse-categories') ?>" class="btn btn-sm btn-light">Categories</a>
        <a href="<?= base_url('wims/warehouses/create') ?>" class="btn btn-sm btn-primary">New Warehouse</a>
    </div>
</div>

<div class="card">
    <div class="card-body pt-4 table-responsive">
        <table class="table table-row-dashed align-middle fs-7">
            <thead>
                <tr class="text-muted fw-bold text-uppercase">
                    <th>Code</th>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Ownership</th>
                    <th>Manager</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($warehouses)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-6">No warehouses configured yet.</td></tr>
                <?php else: foreach ($warehouses as $w): ?>
                    <tr>
                        <td class="fw-bold"><?= esc($w['warehouse_code']) ?></td>
                        <td><?= esc($w['warehouse_name']) ?></td>
                        <td><?= esc($w['category_name'] ?? '-') ?></td>
                        <td><?= esc($w['ownership_type'] ?? 'owned') ?></td>
                        <td><?= esc($w['manager_name'] ?? '-') ?></td>
                        <td><span class="badge badge-light-<?= $w['status'] === 'active' ? 'success' : 'secondary' ?>"><?= esc((string) $w['status']) ?></span></td>
                        <td class="d-flex gap-2">
                            <a href="<?= base_url('wims/warehouses/view/' . (int) $w['id']) ?>" class="btn btn-xs btn-light-primary">Detail</a>
                            <a href="<?= base_url('wims/warehouses/edit/' . (int) $w['id']) ?>" class="btn btn-xs btn-light">Edit</a>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

