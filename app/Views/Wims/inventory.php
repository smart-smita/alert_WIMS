<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted"><a href="<?= base_url('wims') ?>" class="text-muted text-hover-primary">WIMS</a></li>
<li class="breadcrumb-item"><span class="bullet bg-gray-200 w-5px h-2px"></span></li>
<li class="breadcrumb-item text-dark">Inventory &amp; Stock Ledger</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?= view('Wims/_alerts') ?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-5 gap-3">
    <div>
        <h2 class="fw-bolder text-dark mb-1">Inventory Balances &amp; Stock Ledger</h2>
        <div class="text-muted fs-7">Receive inbound stock, transfer between rack positions, and dispatch outbound orders</div>
    </div>
    <form method="get" action="<?= base_url('wims/inventory') ?>">
        <select name="warehouse_id" class="form-select form-select-sm w-250px" onchange="this.form.submit()">
            <?php foreach ($warehouses as $w): ?>
                <option value="<?= $w['id'] ?>" <?= $selectedWhId == $w['id'] ? 'selected' : '' ?>>
                    <?= esc($w['warehouse_code'] . ' - ' . $w['warehouse_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<!-- Operations Row -->
<div class="row g-5 mb-6">
    <!-- Receive -->
    <div class="col-lg-4">
        <div class="card card-flush h-100">
            <div class="card-header"><h3 class="card-title fw-bold text-success">Inbound Receive</h3></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/inventory/receive') ?>
    <?= csrf_field() ?>">
                    <input type="hidden" name="warehouse_id" value="<?= $selectedWhId ?>">
                    <div class="mb-2">
                        <select name="product_id" class="form-select form-select-sm" required>
                            <option value="">-- Select Product --</option>
                            <?php foreach ($products as $p): ?><option value="<?= $p['id'] ?>"><?= esc($p['sku'] . ' - ' . $p['product_name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <select name="position_id" class="form-select form-select-sm" required>
                            <option value="">-- Destination Position --</option>
                            <?php foreach ($positions as $pos): ?><option value="<?= $pos['id'] ?>"><?= esc($pos['location_code'] . ' (' . $pos['position_status'] . ')') ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><input type="number" step="0.01" name="qty" class="form-control form-control-sm" placeholder="Qty" required></div>
                        <div class="col-6"><input type="text" name="batch_no" class="form-control form-control-sm" placeholder="Batch No"></div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6"><input type="date" name="expiry_date" class="form-control form-control-sm"></div>
                        <div class="col-6"><input type="text" name="reference_no" class="form-control form-control-sm" placeholder="GRN Ref"></div>
                    </div>
                    <button type="submit" class="btn btn-sm btn-success w-100">Receive Stock</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Transfer -->
    <div class="col-lg-4">
        <div class="card card-flush h-100">
            <div class="card-header"><h3 class="card-title fw-bold text-primary">Internal Transfer</h3></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/inventory/transfer') ?>
    <?= csrf_field() ?>">
                    <input type="hidden" name="warehouse_id" value="<?= $selectedWhId ?>">
                    <div class="mb-2">
                        <select name="product_id" class="form-select form-select-sm" required>
                            <option value="">-- Select Product --</option>
                            <?php foreach ($products as $p): ?><option value="<?= $p['id'] ?>"><?= esc($p['sku'] . ' - ' . $p['product_name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <select name="from_position_id" class="form-select form-select-sm" required>
                            <option value="">-- From Position --</option>
                            <?php foreach ($positions as $pos): ?><option value="<?= $pos['id'] ?>"><?= esc($pos['location_code'] . ' (' . $pos['position_status'] . ')') ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <select name="to_position_id" class="form-select form-select-sm" required>
                            <option value="">-- To Position --</option>
                            <?php foreach ($positions as $pos): ?><option value="<?= $pos['id'] ?>"><?= esc($pos['location_code'] . ' (' . $pos['position_status'] . ')') ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6"><input type="number" step="0.01" name="qty" class="form-control form-control-sm" placeholder="Qty" required></div>
                        <div class="col-6"><input type="text" name="batch_no" class="form-control form-control-sm" placeholder="Batch (Opt)"></div>
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary w-100">Transfer Stock</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Dispatch -->
    <div class="col-lg-4">
        <div class="card card-flush h-100">
            <div class="card-header"><h3 class="card-title fw-bold text-danger">Outbound Dispatch</h3></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/inventory/dispatch') ?>
    <?= csrf_field() ?>">
                    <input type="hidden" name="warehouse_id" value="<?= $selectedWhId ?>">
                    <div class="mb-2">
                        <select name="product_id" class="form-select form-select-sm" required>
                            <option value="">-- Select Product --</option>
                            <?php foreach ($products as $p): ?><option value="<?= $p['id'] ?>"><?= esc($p['sku'] . ' - ' . $p['product_name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <select name="from_position_id" class="form-select form-select-sm" required>
                            <option value="">-- Pick From Position --</option>
                            <?php foreach ($positions as $pos): ?><option value="<?= $pos['id'] ?>"><?= esc($pos['location_code'] . ' (' . $pos['position_status'] . ')') ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><input type="number" step="0.01" name="qty" class="form-control form-control-sm" placeholder="Qty" required></div>
                        <div class="col-6"><input type="text" name="batch_no" class="form-control form-control-sm" placeholder="Batch (Opt)"></div>
                    </div>
                    <div class="mb-3"><input type="text" name="reference_no" class="form-control form-control-sm" placeholder="Order / Dispatch Ref"></div>
                    <button type="submit" class="btn btn-sm btn-danger w-100">Dispatch Stock</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Balances -->
<div class="card card-flush mb-6">
    <div class="card-header"><h3 class="card-title fw-bold">Live Inventory Balances</h3></div>
    <div class="card-body pt-0 table-responsive">
        <table class="table table-row-dashed align-middle fs-7">
            <thead>
                <tr class="text-muted fw-bold text-uppercase">
                    <th>SKU / Product</th>
                    <th>Location Code</th>
                    <th>Batch</th>
                    <th>Expiry</th>
                    <th>On Hand</th>
                    <th>Reserved</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($balances)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-6">No inventory balances yet.</td></tr>
                <?php else: foreach ($balances as $b): if ((float)$b['qty_on_hand'] <= 0) continue; ?>
                    <tr>
                        <td><strong><?= esc($b['sku']) ?></strong> &mdash; <?= esc($b['product_name']) ?></td>
                        <td><span class="badge badge-light-dark"><?= esc($b['location_code']) ?></span></td>
                        <td><?= esc($b['batch_no'] ?? '-') ?></td>
                        <td><?= esc(($b['expiry_date'] ?? '') ?: '-') ?></td>
                        <td class="fw-bold"><?= number_format((float)$b['qty_on_hand'], 2) ?> <?= esc($b['uom']) ?></td>
                        <td><?= number_format((float)$b['qty_reserved'], 2) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Ledger -->
<div class="card card-flush">
    <div class="card-header"><h3 class="card-title fw-bold">Immutable Stock Ledger (Last 50)</h3></div>
    <div class="card-body pt-0 table-responsive">
        <table class="table table-row-dashed align-middle fs-7">
            <thead>
                <tr class="text-muted fw-bold text-uppercase">
                    <th>Time</th>
                    <th>Type</th>
                    <th>Reference</th>
                    <th>Product</th>
                    <th>From &rarr; To</th>
                    <th>Batch</th>
                    <th>Qty</th>
                    <th>By</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($ledger)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-6">No transactions recorded yet.</td></tr>
                <?php else: foreach ($ledger as $t): ?>
                    <tr>
                        <td><?= esc($t['created_at']) ?></td>
                        <td><span class="badge badge-light-primary"><?= esc($t['txn_type']) ?></span></td>
                        <td><?= esc($t['reference_no']) ?></td>
                        <td><?= esc($t['sku'] . ' - ' . $t['product_name']) ?></td>
                        <td><?= esc(($t['from_code'] ?: 'INBOUND') . ' → ' . ($t['to_code'] ?: 'OUTBOUND')) ?></td>
                        <td><?= esc($t['batch_no'] ?? '-') ?></td>
                        <td class="fw-bold"><?= number_format((float)$t['qty'], 2) ?></td>
                        <td><?= esc($t['performed_by_name'] ?? ('User #' . ($t['created_by'] ?? '-'))) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

