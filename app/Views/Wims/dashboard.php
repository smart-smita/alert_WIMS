<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted"><a href="<?= base_url('wims') ?>" class="text-muted text-hover-primary">WIMS</a></li>
<li class="breadcrumb-item"><span class="bullet bg-gray-200 w-5px h-2px"></span></li>
<li class="breadcrumb-item text-dark">Dashboard</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?= view('Wims/_alerts') ?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-6 gap-3">
    <div>
        <h2 class="fw-bolder text-dark mb-1">Warehouse Inventory Management System (WIMS)</h2>
        <div class="text-muted fs-7">Live occupancy, stock ledger, expiry alerts, and rack safety overview</div>
    </div>
    <div class="d-flex gap-2 align-items-center">
        <form method="get" action="<?= base_url('wims') ?>" class="d-flex gap-2">
            <select name="warehouse_id" class="form-select form-select-sm w-225px" onchange="this.form.submit()">
                <option value="0">All Warehouses (<?= count($warehouses) ?>)</option>
                <?php foreach ($warehouses as $w): ?>
                    <option value="<?= $w['id'] ?>" <?= $selectedWhId == $w['id'] ? 'selected' : '' ?>>
                        <?= esc($w['warehouse_code'] . ' - ' . $w['warehouse_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
        <?php if (empty($warehouses)): ?>
            <form method="post" action="<?= base_url('wims/seed-demo') ?>">
    <?= csrf_field() ?>
                <button type="submit" class="btn btn-sm btn-primary">
                    <i class="fas fa-magic me-1"></i> Load Demo Warehouse
                </button>
            </form>
        <?php endif; ?>
        <a href="<?= base_url('wims/visual/2d?warehouse_id=' . (int) $selectedWhId) ?>" class="btn btn-sm text-white" style="background:linear-gradient(135deg,#0ea5e9,#2563eb);">
            <i class="fas fa-vector-square me-1"></i> 2D Map
        </a>
        <a href="<?= base_url('wims/visual/3d?warehouse_id=' . (int) $selectedWhId) ?>" class="btn btn-sm text-white" style="background:linear-gradient(135deg,#8b5cf6,#6366f1);">
            <i class="fas fa-cube me-1"></i> 3D Warehouse
        </a>
    </div>
</div>

<!-- 3D Multi-Color KPI Row -->
<div class="row g-4 mb-6">
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 h-100 text-white" style="background:linear-gradient(135deg,#3b82f6 0%,#4f46e5 100%);box-shadow:0 12px 24px rgba(59,130,246,0.28);">
            <div class="card-body py-5 d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-white text-opacity-75 fw-semibold fs-7">Warehouses / Racks</div>
                    <div class="fs-2 fw-bolder mt-1"><?= count($warehouses) ?> <span class="fs-6 fw-normal text-white text-opacity-75">/ <?= $totalRacks ?> racks</span></div>
                </div>
                <span class="rounded-3 p-3 bg-white bg-opacity-20"><i class="fas fa-warehouse fs-2 text-white"></i></span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 h-100 text-white" style="background:linear-gradient(135deg,#10b981 0%,#059669 100%);box-shadow:0 12px 24px rgba(16,185,129,0.28);">
            <div class="card-body py-5 d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-white text-opacity-75 fw-semibold fs-7">Position Occupancy</div>
                    <div class="fs-2 fw-bolder mt-1"><?= $occupancyPct ?>%</div>
                    <div class="text-white text-opacity-75 fs-8 mt-1"><?= $counts['Occupied'] ?> occupied / <?= $totalPositions ?> positions</div>
                </div>
                <span class="rounded-3 p-3 bg-white bg-opacity-20"><i class="fas fa-chart-pie fs-2 text-white"></i></span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 h-100 text-white" style="background:linear-gradient(135deg,#06b6d4 0%,#0284c7 100%);box-shadow:0 12px 24px rgba(6,182,212,0.28);">
            <div class="card-body py-5 d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-white text-opacity-75 fw-semibold fs-7">Total Stock On-Hand</div>
                    <div class="fs-2 fw-bolder mt-1"><?= number_format($totalUnits, 2) ?></div>
                    <div class="text-white text-opacity-75 fs-8 mt-1"><?= $counts['Empty'] ?> empty &middot; <?= $counts['Reserved'] ?> reserved</div>
                </div>
                <span class="rounded-3 p-3 bg-white bg-opacity-20"><i class="fas fa-boxes fs-2 text-white"></i></span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 h-100 text-white" style="background:linear-gradient(135deg,#f43f5e 0%,#e11d48 100%);box-shadow:0 12px 24px rgba(244,63,94,0.28);">
            <div class="card-body py-5 d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-white text-opacity-75 fw-semibold fs-7">Safety Blocked Positions</div>
                    <div class="fs-2 fw-bolder mt-1"><?= $counts['Blocked'] ?></div>
                    <div class="text-white text-opacity-75 fs-8 mt-1"><?= count($openFindings) ?> open rack findings</div>
                </div>
                <span class="rounded-3 p-3 bg-white bg-opacity-20"><i class="fas fa-shield-alt fs-2 text-white"></i></span>
            </div>
        </div>
    </div>
</div>

<div class="row g-5 mb-6">
    <!-- Expiring Stock -->
    <div class="col-lg-6">
        <div class="card card-flush h-100">
            <div class="card-header">
                <h3 class="card-title fw-bold">Expiry Alerts (Next 30 Days)</h3>
                <div class="card-toolbar">
                    <a href="<?= base_url('wims/inventory') ?>" class="btn btn-sm btn-light">Open Inventory</a>
                </div>
            </div>
            <div class="card-body pt-0 table-responsive">
                <table class="table table-row-dashed align-middle fs-7">
                    <thead>
                        <tr class="text-muted fw-bold text-uppercase">
                            <th>SKU / Product</th>
                            <th>Location</th>
                            <th>Batch</th>
                            <th>Qty</th>
                            <th>Expiry</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($expiringItems)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-6">No batches expiring within 30 days.</td></tr>
                        <?php else: foreach ($expiringItems as $item):
                            $daysLeft = (int) floor((strtotime($item['expiry_date']) - strtotime(date('Y-m-d'))) / 86400);
                            $badge = $daysLeft <= 7 ? 'danger' : ($daysLeft <= 15 ? 'warning' : 'info');
                        ?>
                            <tr>
                                <td>
                                    <div class="fw-bold"><?= esc($item['sku']) ?></div>
                                    <div class="text-muted fs-8"><?= esc($item['product_name']) ?></div>
                                </td>
                                <td><span class="badge badge-light-dark"><?= esc($item['location_code']) ?></span></td>
                                <td><?= esc($item['batch_no']) ?></td>
                                <td class="fw-bold"><?= number_format((float)$item['qty_on_hand'], 2) ?></td>
                                <td><span class="badge badge-light-<?= $badge ?>"><?= esc($item['expiry_date']) ?> (<?= $daysLeft ?>d)</span></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Open Safety Findings -->
    <div class="col-lg-6">
        <div class="card card-flush h-100">
            <div class="card-header">
                <h3 class="card-title fw-bold">Open Rack Safety Findings</h3>
                <div class="card-toolbar">
                    <a href="<?= base_url('wims/safety') ?>" class="btn btn-sm btn-light-danger">Safety Console</a>
                </div>
            </div>
            <div class="card-body pt-0 table-responsive">
                <table class="table table-row-dashed align-middle fs-7">
                    <thead>
                        <tr class="text-muted fw-bold text-uppercase">
                            <th>Rack</th>
                            <th>Finding</th>
                            <th>Severity</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($openFindings)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-6">All racks clear — no open safety findings.</td></tr>
                        <?php else: foreach ($openFindings as $f):
                            $sevColor = $f['severity'] === 'Critical' ? 'danger' : ($f['severity'] === 'High' ? 'warning' : 'primary');
                        ?>
                            <tr>
                                <td>
                                    <div class="fw-bold"><?= esc($f['rack_code']) ?></div>
                                    <div class="text-muted fs-8"><?= esc($f['warehouse_name']) ?></div>
                                </td>
                                <td><?= esc($f['finding_title']) ?></td>
                                <td><span class="badge badge-light-<?= $sevColor ?>"><?= esc($f['severity']) ?></span></td>
                                <td><span class="badge badge-light-dark"><?= esc($f['inspection_status']) ?></span></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Recent Ledger -->
<div class="card card-flush">
    <div class="card-header">
        <h3 class="card-title fw-bold">Recent Stock Ledger Movements</h3>
    </div>
    <div class="card-body pt-0 table-responsive">
        <table class="table table-row-dashed align-middle fs-7">
            <thead>
                <tr class="text-muted fw-bold text-uppercase">
                    <th>Time</th>
                    <th>Type</th>
                    <th>Ref</th>
                    <th>Product</th>
                    <th>From &rarr; To</th>
                    <th>Qty</th>
                    <th>User</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recentTxns)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-6">No stock movements recorded yet.</td></tr>
                <?php else: foreach ($recentTxns as $t): ?>
                    <tr>
                        <td><?= esc($t['created_at']) ?></td>
                        <td><span class="badge badge-light-primary"><?= esc($t['txn_type']) ?></span></td>
                        <td><?= esc($t['reference_no']) ?></td>
                        <td><?= esc($t['sku'] . ' - ' . $t['product_name']) ?></td>
                        <td><?= esc(($t['from_code'] ?: 'INBOUND') . ' → ' . ($t['to_code'] ?: 'OUTBOUND')) ?></td>
                        <td class="fw-bold"><?= number_format((float)$t['qty'], 2) ?></td>
                        <td><?= esc($t['performed_by_name'] ?? ('User #' . ($t['created_by'] ?? '-'))) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

