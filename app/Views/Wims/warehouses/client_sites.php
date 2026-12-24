<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Configuration</li>
<li class="breadcrumb-item text-dark">Client / Site / Location-Wise Warehouses</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?= view('Wims/_alerts') ?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h2 class="fw-bolder text-dark mb-0">Client, Site &amp; Location-Wise Warehouses</h2>
        <div class="text-muted fs-8">Assign Account Managers from ALERT HSE Clients (<code>Masters/Hse_client</code>) and manage warehouses by site &amp; location.</div>
    </div>
    <form method="post" action="<?= base_url('wims/warehouses/sync-alert-clients') ?>" class="d-flex gap-2 align-items-center">
        <?= csrf_field() ?>
        <input type="hidden" name="limit" value="15" />
        <button type="submit" class="btn btn-sm btn-primary">
            <i class="fas fa-sync-alt me-1"></i> Sync 15 ALERT HSE Clients
        </button>
    </form>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="get" action="<?= base_url('wims/warehouses/client-sites') ?>" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label fs-8 fw-bold">Account Manager</label>
                <select name="account_manager" class="form-select form-select-sm">
                    <option value="">-- All Account Managers --</option>
                    <?php foreach ($managers as $m): $nm = $m['user_name']; ?>
                        <option value="<?= esc($nm) ?>" <?= ($filters['account_manager'] ?? '') === $nm ? 'selected' : '' ?>><?= esc($nm) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-5">
                <label class="form-label fs-8 fw-bold">Search (Warehouse / Client / Site / Region)</label>
                <input type="text" name="search" class="form-control form-control-sm" value="<?= esc($filters['search'] ?? '') ?>" placeholder="e.g. Indus, Pune, WH-AC..." />
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-dark w-100">Filter</button>
                <a href="<?= base_url('wims/warehouses/client-sites') ?>" class="btn btn-sm btn-light w-100">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">Warehouses &amp; Account Manager Assignments (<?= count($warehouses) ?>)</h5>
        <span class="text-muted fs-8">ALERT HSE Clients available: <?= count($alertClients) ?> &middot; Locations: <?= count($alertLocs) ?></span>
    </div>
    <div class="card-body table-responsive">
        <table class="table table-hover align-middle fs-7">
            <thead>
                <tr>
                    <th>Warehouse</th>
                    <th>Client / Site</th>
                    <th>Region / Cluster / Location</th>
                    <th>Account Manager</th>
                    <th>Assign Client, Location &amp; Manager</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($warehouses as $w): ?>
                <tr>
                    <td>
                        <a href="<?= base_url('wims/warehouses/view/' . (int) $w['id']) ?>" class="fw-bold text-decoration-none">
                            <?= esc($w['warehouse_code']) ?>
                        </a>
                        <div class="text-muted fs-8"><?= esc($w['warehouse_name']) ?></div>
                    </td>
                    <td>
                        <div class="fw-semibold"><?= esc($w['site_name'] ?: ($w['account_name'] ?: '-')) ?></div>
                        <?php if (!empty($w['alert_client_id'])): ?>
                            <span class="badge bg-light text-primary border">ALERT Client #<?= (int) $w['alert_client_id'] ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div><?= esc(($w['region'] ?: '-') . ' / ' . ($w['cluster'] ?: '-')) ?></div>
                        <div class="text-muted fs-8"><?= esc($w['address'] ?: '-') ?></div>
                    </td>
                    <td>
                        <?php if (!empty($w['account_manager'])): ?>
                            <span class="badge bg-success bg-opacity-15 text-success fw-semibold"><?= esc($w['account_manager']) ?></span>
                        <?php else: ?>
                            <span class="badge bg-warning text-dark">Unassigned</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <form method="post" action="<?= base_url('wims/warehouses/assign-client-site/' . (int) $w['id']) ?>" class="row g-1">
                            <?= csrf_field() ?>
                            <div class="col-md-4">
                                <select name="alert_client_id" class="form-select form-select-sm">
                                    <option value="">-- HSE Client/Site --</option>
                                    <?php foreach ($alertClients as $ac): ?>
                                        <option value="<?= (int) $ac['client_id'] ?>" <?= (int) ($w['alert_client_id'] ?? 0) === (int) $ac['client_id'] ? 'selected' : '' ?>>
                                            <?= esc($ac['client_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <select name="alert_location_id" class="form-select form-select-sm">
                                    <option value="">-- Location --</option>
                                    <?php foreach ($alertLocs as $loc): ?>
                                        <option value="<?= (int) $loc['location_id'] ?>" <?= (int) ($w['alert_location_id'] ?? 0) === (int) $loc['location_id'] ? 'selected' : '' ?>>
                                            <?= esc($loc['location_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <select name="account_manager" class="form-select form-select-sm">
                                    <option value="">-- Auto / Manager --</option>
                                    <?php foreach ($managers as $m): $nm = $m['user_name']; ?>
                                        <option value="<?= esc($nm) ?>" <?= ($w['account_manager'] ?? '') === $nm ? 'selected' : '' ?>><?= esc($nm) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-sm btn-primary w-100">Save</button>
                            </div>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($warehouses === []): ?>
                <tr><td colspan="5" class="text-center text-muted py-6">No warehouses match your filter. Click <strong>Sync 15 ALERT HSE Clients</strong> to import sites.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
