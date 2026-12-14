<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted"><a href="<?= base_url('wims/warehouses') ?>">Warehouses</a></li>
<li class="breadcrumb-item text-dark"><?= $warehouse ? 'Edit' : 'Create' ?></li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?= view('Wims/_alerts') ?>

<div class="card">
    <div class="card-header"><h3 class="card-title fw-bold"><?= $warehouse ? 'Edit Warehouse' : 'Create Warehouse' ?></h3></div>
    <div class="card-body">
        <form method="post" action="<?= $warehouse ? base_url('wims/warehouses/update/' . (int) $warehouse['id']) : base_url('wims/warehouses/store') ?>
    <?= csrf_field() ?>">
            <?= csrf_field() ?>
            <div class="row g-4">
                <div class="col-md-4">
                    <label class="form-label required fs-8">Warehouse Code</label>
                    <input type="text" name="warehouse_code" class="form-control form-control-sm" value="<?= esc($warehouse['warehouse_code'] ?? '') ?>" <?= $warehouse ? 'readonly' : 'required' ?>>
                </div>
                <div class="col-md-8">
                    <label class="form-label required fs-8">Warehouse Name</label>
                    <input type="text" name="warehouse_name" class="form-control form-control-sm" value="<?= esc($warehouse['warehouse_name'] ?? '') ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fs-8">Category</label>
                    <select name="category_id" class="form-select form-select-sm">
                        <option value="">-- Select Category --</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int) $c['id'] ?>" <?= ((int) ($warehouse['category_id'] ?? 0) === (int) $c['id']) ? 'selected' : '' ?>>
                                <?= esc($c['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fs-8">Ownership Type</label>
                    <select name="ownership_type" class="form-select form-select-sm">
                        <?php foreach (['owned' => 'Owned', 'leased' => 'Leased', 'third_party' => 'Third Party'] as $val => $lbl): ?>
                            <option value="<?= $val ?>" <?= (($warehouse['ownership_type'] ?? 'owned') === $val) ? 'selected' : '' ?>><?= $lbl ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fs-8">Operating Hours</label>
                    <input type="text" name="operating_hours" class="form-control form-control-sm" value="<?= esc($warehouse['operating_hours'] ?? '') ?>" placeholder="06:00 - 22:00">
                </div>
                <div class="col-md-4">
                    <label class="form-label fs-8">Manager Name</label>
                    <input type="text" name="manager_name" class="form-control form-control-sm" value="<?= esc($warehouse['manager_name'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fs-8">Contact Phone</label>
                    <input type="text" name="contact_phone" class="form-control form-control-sm" value="<?= esc($warehouse['contact_phone'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fs-8">Contact Email</label>
                    <input type="email" name="contact_email" class="form-control form-control-sm" value="<?= esc($warehouse['contact_email'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fs-8">GPS Latitude</label>
                    <input type="text" name="gps_lat" class="form-control form-control-sm" value="<?= esc((string) ($warehouse['gps_lat'] ?? '')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fs-8">GPS Longitude</label>
                    <input type="text" name="gps_lng" class="form-control form-control-sm" value="<?= esc((string) ($warehouse['gps_lng'] ?? '')) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label fs-8">Address</label>
                    <textarea name="address" class="form-control form-control-sm" rows="2"><?= esc($warehouse['address'] ?? '') ?></textarea>
                </div>
            </div>
            <div class="mt-5 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary">Save Warehouse</button>
                <a href="<?= base_url('wims/warehouses') ?>" class="btn btn-sm btn-light">Cancel</a>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

