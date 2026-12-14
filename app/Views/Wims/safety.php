<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted"><a href="<?= base_url('wims') ?>" class="text-muted text-hover-primary">WIMS</a></li>
<li class="breadcrumb-item"><span class="bullet bg-gray-200 w-5px h-2px"></span></li>
<li class="breadcrumb-item text-dark">Rack Safety Inspections</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?= view('Wims/_alerts') ?>

<div class="row g-5">
    <div class="col-lg-4">
        <div class="card card-flush">
            <div class="card-header"><h3 class="card-title fw-bold">Report Rack Inspection / Damage</h3></div>
            <div class="card-body">
                <form method="post" action="<?= base_url('wims/safety/store') ?>
    <?= csrf_field() ?>">
                    <input type="hidden" name="warehouse_id" value="<?= $selectedWhId ?>">
                    <div class="mb-2">
                        <label class="form-label required fs-8">Rack</label>
                        <select name="rack_id" class="form-select form-select-sm" required>
                            <option value="">-- Select Rack --</option>
                            <?php foreach ($racks as $r): ?><option value="<?= $r['id'] ?>"><?= esc($r['rack_code'] . ' (' . $r['rack_type'] . ')') ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fs-8">Specific Position (Optional)</label>
                        <select name="position_id" class="form-select form-select-sm">
                            <option value="">-- Entire Rack --</option>
                            <?php foreach ($positions as $pos): ?><option value="<?= $pos['id'] ?>"><?= esc($pos['location_code']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label fs-8">Severity</label>
                            <select name="severity" class="form-select form-select-sm">
                                <option value="Low">Low</option>
                                <option value="Medium">Medium</option>
                                <option value="High">High</option>
                                <option value="Critical">Critical (Auto-Block)</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label fs-8">Date</label>
                            <input type="date" name="inspection_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label required fs-8">Finding Title</label>
                        <input type="text" name="finding_title" class="form-control form-control-sm" placeholder="e.g. Bent upright post" required>
                    </div>
                    <div class="mb-2">
                        <textarea name="finding_details" class="form-control form-control-sm" rows="2" placeholder="Details..."></textarea>
                    </div>
                    <div class="form-check form-check-sm mb-3">
                        <input class="form-check-input" type="checkbox" name="blocks_location" value="1" id="blockChk">
                        <label class="form-check-label fs-8" for="blockChk">Block rack/position from putaway</label>
                    </div>
                    <button type="submit" class="btn btn-sm btn-danger w-100">Submit Inspection Finding</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card card-flush">
            <div class="card-header"><h3 class="card-title fw-bold">Rack Inspection &amp; Safety Log</h3></div>
            <div class="card-body pt-0 table-responsive">
                <table class="table table-row-dashed align-middle fs-7">
                    <thead>
                        <tr class="text-muted fw-bold text-uppercase">
                            <th>Date</th>
                            <th>Rack / Position</th>
                            <th>Finding</th>
                            <th>Severity</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($inspections)): ?>
                            <tr><td colspan="6" class="text-center text-muted py-6">No rack inspections logged yet.</td></tr>
                        <?php else: foreach ($inspections as $i):
                            $sev = $i['severity'] === 'Critical' ? 'danger' : ($i['severity'] === 'High' ? 'warning' : 'primary');
                        ?>
                            <tr>
                                <td><?= esc($i['inspection_date']) ?></td>
                                <td>
                                    <div class="fw-bold"><?= esc($i['rack_code']) ?></div>
                                    <div class="text-muted fs-8"><?= esc($i['location_code'] ?: 'Entire Rack') ?></div>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?= esc($i['finding_title']) ?></div>
                                    <div class="text-muted fs-8"><?= esc($i['finding_details']) ?></div>
                                </td>
                                <td><span class="badge badge-light-<?= $sev ?>"><?= esc($i['severity']) ?></span></td>
                                <td>
                                    <span class="badge badge-light-<?= $i['inspection_status'] === 'Cleared' ? 'success' : 'dark' ?>"><?= esc($i['inspection_status']) ?></span>
                                </td>
                                <td>
                                    <?php if ($i['inspection_status'] !== 'Cleared'): ?>
                                        <form method="post" action="<?= base_url('wims/safety/clear/' . $i['id']) ?>
    <?= csrf_field() ?>" onsubmit="return confirm('Verify repair and clear safety block?')">
                                            <button type="submit" class="btn btn-xs btn-light-success">Verify &amp; Clear</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted fs-8">Cleared by <?= esc($i['cleared_by']) ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

