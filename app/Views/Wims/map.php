<?= $this->extend('Layout/base_admin') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted"><a href="<?= base_url('wims') ?>" class="text-muted text-hover-primary">WIMS</a></li>
<li class="breadcrumb-item"><span class="bullet bg-gray-200 w-5px h-2px"></span></li>
<li class="breadcrumb-item text-dark">Visual Map &amp; Elevation</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?= view('Wims/_alerts') ?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-5 gap-3">
    <div>
        <h2 class="fw-bolder text-dark mb-1">Interactive Visual Warehouse Map</h2>
        <div class="text-muted fs-7">Click any rack to inspect its bay/level/position elevation &amp; live stock, or toggle layout editing to drag racks.</div>
    </div>
    <div class="d-flex gap-2 align-items-center">
        <form method="get" action="<?= base_url('wims/map') ?>">
            <select name="warehouse_id" class="form-select form-select-sm w-225px" onchange="this.form.submit()">
                <?php foreach ($warehouses as $w): ?>
                    <option value="<?= $w['id'] ?>" <?= $selectedWhId == $w['id'] ? 'selected' : '' ?>>
                        <?= esc($w['warehouse_code'] . ' - ' . $w['warehouse_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
        <button type="button" id="toggleEditLayoutBtn" class="btn btn-sm btn-light-warning">
            <i class="fas fa-arrows-alt me-1"></i> Edit Layout
        </button>
        <button type="button" id="saveLayoutBtn" class="btn btn-sm btn-success d-none">
            <i class="fas fa-save me-1"></i> Save Positions
        </button>
    </div>
</div>

<!-- Legend -->
<div class="d-flex flex-wrap gap-4 mb-4 fs-8 fw-semibold">
    <span><span class="badge bg-secondary me-1">&nbsp;</span> Empty</span>
    <span><span class="badge bg-primary me-1">&nbsp;</span> Occupied</span>
    <span><span class="badge bg-warning me-1">&nbsp;</span> Reserved</span>
    <span><span class="badge bg-danger me-1">&nbsp;</span> Blocked / Unsafe</span>
    <span><span class="badge bg-info me-1">&nbsp;</span> Quarantine</span>
</div>

<div class="row g-5">
    <!-- 2D Floor Plan -->
    <div class="col-lg-7">
        <div class="card card-flush">
            <div class="card-header">
                <h3 class="card-title fw-bold">2D Warehouse Floor Plan</h3>
            </div>
            <div class="card-body">
                <?php if (empty($racks)): ?>
                    <div class="text-center text-muted py-10">
                        No racks configured for this warehouse yet.
                        <a href="<?= base_url('wims/structure?warehouse_id=' . $selectedWhId) ?>" class="fw-bold">Add Racks</a>
                    </div>
                <?php else: ?>
                    <div id="wimsFloorCanvas" style="position:relative; height:480px; background:linear-gradient(90deg,#f8f9fa 1px,transparent 1px) 0 0 / 20px 20px, linear-gradient(#f8f9fa 1px,transparent 1px) 0 0 / 20px 20px, #ffffff; border:1px solid #e4e6ef; border-radius:8px; overflow:auto;">
                        <?php foreach ($racks as $r):
                            $safetyBorder = $r['safety_status'] === 'Blocked' ? '#F64E60' : ($r['safety_status'] === 'Caution' ? '#FFA800' : ($r['color_hex'] ?: '#3699FF'));
                        ?>
                            <div class="wims-rack-node shadow-sm"
                                 data-rack-id="<?= $r['id'] ?>"
                                 style="position:absolute; left:<?= (int)$r['pos_x'] ?>px; top:<?= (int)$r['pos_y'] ?>px; width:<?= (int)$r['width_px'] ?>px; height:<?= (int)$r['height_px'] ?>px; border:2px solid <?= esc($safetyBorder) ?>; border-radius:6px; background:#fff; padding:6px 8px; cursor:pointer; user-select:none;">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="fw-bolder fs-8 text-dark"><?= esc($r['rack_code']) ?></span>
                                    <span class="badge badge-light-<?= $r['safety_status'] === 'Blocked' ? 'danger' : ($r['safety_status'] === 'Caution' ? 'warning' : 'success') ?> fs-9"><?= esc($r['safety_status']) ?></span>
                                </div>
                                <div class="text-muted fs-9"><?= esc($r['zone_code'] . ' · ' . $r['occupancy_pct'] . '% full') ?></div>
                                <div class="progress h-4px mt-1">
                                    <div class="progress-bar bg-primary" style="width: <?= (int)$r['occupancy_pct'] ?>%"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Rack Elevation Inspector -->
    <div class="col-lg-5">
        <div class="card card-flush h-100">
            <div class="card-header">
                <h3 class="card-title fw-bold" id="rackInspectorTitle">Rack Elevation Inspector</h3>
            </div>
            <div class="card-body" id="rackInspectorBody">
                <div class="text-center text-muted py-12">
                    <i class="fas fa-hand-pointer fs-2x mb-3 d-block"></i>
                    Select a rack on the floor plan to inspect its levels, bays, positions, and stored stock.
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('javascript_section') ?>
<script>
(function() {
    let editMode = false;
    let dragging = null;
    let offsetX = 0, offsetY = 0;

    const canvas = document.getElementById('wimsFloorCanvas');
    const toggleBtn = document.getElementById('toggleEditLayoutBtn');
    const saveBtn = document.getElementById('saveLayoutBtn');

    if (toggleBtn) {
        toggleBtn.addEventListener('click', function() {
            editMode = !editMode;
            toggleBtn.classList.toggle('btn-warning', editMode);
            toggleBtn.classList.toggle('btn-light-warning', !editMode);
            toggleBtn.innerHTML = editMode ? '<i class="fas fa-check me-1"></i> Editing Layout' : '<i class="fas fa-arrows-alt me-1"></i> Edit Layout';
            saveBtn.classList.toggle('d-none', !editMode);
        });
    }

    if (saveBtn) {
        saveBtn.addEventListener('click', function() {
            const racks = [];
            document.querySelectorAll('.wims-rack-node').forEach(el => {
                racks.push({
                    id: parseInt(el.dataset.rackId, 10),
                    pos_x: parseInt(el.style.left, 10) || 0,
                    pos_y: parseInt(el.style.top, 10) || 0
                });
            });
            fetch('<?= base_url('wims/map/save-layout') ?>', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({racks})
            }).then(r => r.json()).then(() => {
                saveBtn.innerHTML = '<i class="fas fa-check me-1"></i> Saved!';
                setTimeout(() => { saveBtn.innerHTML = '<i class="fas fa-save me-1"></i> Save Positions'; }, 1500);
            });
        });
    }

    if (canvas) {
        canvas.addEventListener('mousedown', function(e) {
            const node = e.target.closest('.wims-rack-node');
            if (!node || !editMode) return;
            dragging = node;
            const rect = node.getBoundingClientRect();
            offsetX = e.clientX - rect.left;
            offsetY = e.clientY - rect.top;
        });
        document.addEventListener('mousemove', function(e) {
            if (!dragging || !editMode) return;
            const cRect = canvas.getBoundingClientRect();
            const x = Math.max(0, Math.round((e.clientX - cRect.left - offsetX) / 10) * 10);
            const y = Math.max(0, Math.round((e.clientY - cRect.top - offsetY) / 10) * 10);
            dragging.style.left = x + 'px';
            dragging.style.top = y + 'px';
        });
        document.addEventListener('mouseup', function() {
            dragging = null;
        });

        canvas.addEventListener('click', function(e) {
            if (editMode) return;
            const node = e.target.closest('.wims-rack-node');
            if (!node) return;
            loadRackElevation(node.dataset.rackId);
        });
    }

    function statusClass(st) {
        if (st === 'Occupied') return 'bg-primary text-white';
        if (st === 'Reserved') return 'bg-warning text-dark';
        if (st === 'Blocked') return 'bg-danger text-white';
        if (st === 'Quarantine') return 'bg-info text-white';
        return 'bg-light text-dark border';
    }

    function loadRackElevation(rackId) {
        const body = document.getElementById('rackInspectorBody');
        const title = document.getElementById('rackInspectorTitle');
        body.innerHTML = '<div class="text-center py-8 text-muted">Loading rack elevation...</div>';

        fetch('<?= base_url('wims/map/rack/') ?>/' + rackId)
            .then(r => r.json())
            .then(data => {
                const r = data.rack;
                const positions = data.positions || [];
                title.textContent = r.rack_code + ' (' + r.rack_type + ')';

                const byLevel = {};
                positions.forEach(p => {
                    byLevel[p.level_no] = byLevel[p.level_no] || [];
                    byLevel[p.level_no].push(p);
                });

                const levels = Object.keys(byLevel).sort((a, b) => b - a);
                let html = '<div class="mb-3 fs-8 text-muted">Zone: <strong>' + r.zone_code + '</strong> · Safety: <strong>' + r.safety_status + '</strong></div>';
                levels.forEach(lvl => {
                    html += '<div class="mb-3"><div class="fs-8 fw-bold text-muted mb-1">Level L' + String(lvl).padStart(2, '0') + '</div><div class="d-flex flex-wrap gap-2">';
                    byLevel[lvl].forEach(pos => {
                        const itemsTxt = (pos.items || []).map(i => i.sku + ' (' + i.qty_on_hand + ')').join(', ');
                        const tooltip = pos.location_code + (itemsTxt ? ' — ' + itemsTxt : ' — ' + pos.position_status);
                        html += '<div class="p-2 rounded fs-9 fw-semibold ' + statusClass(pos.position_status) + '" style="min-width:92px; cursor:pointer;" title="' + tooltip + '" onclick="alert(\'' + tooltip.replace(/'/g, "\\'") + '\')">';
                        html += '<div>B' + pos.bay_no + '-P' + pos.position_no + '</div>';
                        html += '<div class="text-truncate" style="max-width:85px;font-size:10px;">' + (itemsTxt || pos.position_status) + '</div>';
                        html += '</div>';
                    });
                    html += '</div></div>';
                });

                body.innerHTML = html;
            });
    }
})();
</script>
<?= $this->endSection() ?>
