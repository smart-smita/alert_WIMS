<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Visual Warehouse</li>
<li class="breadcrumb-item text-dark">2D SVG Map</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h2 class="fw-bolder text-dark mb-0">2D SVG Warehouse Map &amp; Rack Elevation</h2>
        <div class="text-muted fs-8">Origin: South-West corner (0,0) in metres &middot; Zoom, pan, search, and switch layers</div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <input type="text" id="svgSearchInput" class="form-control form-control-sm w-175px" placeholder="Search code / rack...">
        <button type="button" id="svgSearchBtn" class="btn btn-sm btn-light-primary">Locate</button>
        <select id="svgLayerSelect" class="form-select form-select-sm w-150px">
            <option value="occupancy">Layer: Occupancy</option>
            <option value="capacity">Layer: Capacity</option>
            <option value="client">Layer: Client</option>
            <option value="expiry">Layer: Expiry (Separate)</option>
            <option value="rack_safety">Layer: Rack Safety (Separate)</option>
            <option value="damage">Layer: Damage</option>
            <option value="maintenance">Layer: Maintenance</option>
            <option value="movement">Layer: Movement</option>
        </select>
        <form method="get" action="<?= base_url('wims/visual/2d') ?>">
            <select name="warehouse_id" class="form-select form-select-sm w-200px" onchange="this.form.submit()">
                <?php foreach ($warehouses as $w): ?>
                    <option value="<?= (int) $w['id'] ?>" <?= $selectedWhId == $w['id'] ? 'selected' : '' ?>><?= esc($w['warehouse_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>
</div>

<!-- Colour + Text Legend (never colour alone) -->
<div class="d-flex flex-wrap gap-3 mb-3 fs-8 fw-semibold">
    <span><span class="badge bg-success me-1">Normal</span> Green = Normal</span>
    <span><span class="badge bg-warning text-dark me-1">Attention</span> Yellow = Attention</span>
    <span><span class="badge text-white me-1" style="background:#f97316;">Repair</span> Orange = Repair</span>
    <span><span class="badge bg-danger me-1">Blocked</span> Red = Blocked</span>
    <span><span class="badge bg-primary me-1">Selected</span> Blue = Selected</span>
    <span><span class="badge bg-secondary me-1">Inactive</span> Grey = Inactive</span>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title fw-bold">Floor Plan (SVG)</h3>
                <div class="d-flex gap-1">
                    <button type="button" class="btn btn-xs btn-light" id="zoomInBtn">+</button>
                    <button type="button" class="btn btn-xs btn-light" id="zoomOutBtn">-</button>
                    <button type="button" class="btn btn-xs btn-light" id="resetPanBtn">Reset</button>
                </div>
            </div>
            <div class="card-body p-2">
                <svg id="wimsSvgMap" width="100%" height="500" style="background:#f8fafc;border:1px solid #cbd5e1;border-radius:6px;cursor:grab;"></svg>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header"><h3 class="card-title fw-bold" id="elevTitle">Rack Elevation</h3></div>
            <div class="card-body" id="elevBody">
                <div class="text-muted text-center py-10">Click a rack on the SVG map to view its bays, levels, and positions.</div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('javascript_section') ?>
<script>
(function() {
    const whId = <?= (int) $selectedWhId ?>;
    if (!whId) return;

    const svg = document.getElementById('wimsSvgMap');
    const layerSel = document.getElementById('svgLayerSelect');
    let sceneData = null;
    let overlayData = {};
    let selectedObjId = null;
    let highlightRackId = null;
    let zoom = 1;
    let panX = 0, panY = 0;
    let isPanning = false, startX = 0, startY = 0;

    const COLOR_HEX = {
        green: '#22c55e',
        yellow: '#eab308',
        orange: '#f97316',
        red: '#ef4444',
        blue: '#3b82f6',
        grey: '#94a3b8'
    };

    function loadAll() {
        Promise.all([
            fetch('<?= base_url('api/v1/warehouses/') ?>' + whId + '/scene').then(r => r.json()),
            fetch('<?= base_url('api/v1/warehouses/') ?>' + whId + '/scene/overlay?layer=' + encodeURIComponent(layerSel.value)).then(r => r.json())
        ]).then(([sRes, oRes]) => {
            sceneData = sRes.data;
            overlayData = (oRes.data && oRes.data.items) ? oRes.data.items : {};
            renderSvg();
        });
    }

    function renderSvg() {
        if (!sceneData) return;
        const len = sceneData.dimensions.length_m || 60;
        const wid = sceneData.dimensions.width_m || 40;
        const scale = 12; // 12 px per metre
        const vbW = (len * scale) / zoom;
        const vbH = (wid * scale) / zoom;
        svg.setAttribute('viewBox', `${panX} ${panY} ${vbW} ${vbH}`);

        let html = `<rect x="0" y="0" width="${len * scale}" height="${wid * scale}" fill="#ffffff" stroke="#334155" stroke-width="2"/>`;
        (sceneData.objects || []).forEach(obj => {
            const x = parseFloat(obj.x) * scale;
            const w = parseFloat(obj.width) * scale;
            const d = parseFloat(obj.depth) * scale;
            // Origin at south-west: invert Z for SVG top-down Y
            const y = (wid - parseFloat(obj.z) - parseFloat(obj.depth)) * scale;

            const refId = parseInt(obj.ref_id || 0, 10);
            const state = overlayData[refId] || { color: 'green', status_text: 'Normal' };
            const isSel = selectedObjId === parseInt(obj.id, 10) || (highlightRackId && highlightRackId === refId);
            const fillHex = isSel ? COLOR_HEX.blue : (COLOR_HEX[state.color] || COLOR_HEX.green);

            html += `<g class="svg-map-obj" data-id="${obj.id}" data-ref="${refId}" style="cursor:pointer;">
                <rect x="${x}" y="${y}" width="${w}" height="${d}" fill="${fillHex}" fill-opacity="0.22" stroke="${fillHex}" stroke-width="2" rx="3"/>
                <text x="${x + 4}" y="${y + 14}" font-size="11" font-weight="bold" fill="#0f172a">${obj.label || obj.object_type}</text>
                <text x="${x + 4}" y="${y + 26}" font-size="9" fill="#334155">${state.status_text}</text>
            </g>`;
        });
        svg.innerHTML = html;

        svg.querySelectorAll('.svg-map-obj').forEach(g => {
            g.addEventListener('click', function(e) {
                e.stopPropagation();
                selectedObjId = parseInt(this.dataset.id, 10);
                const rackId = parseInt(this.dataset.ref, 10);
                renderSvg();
                if (rackId > 0) loadElevation(rackId);
            });
        });
    }

    function loadElevation(rackId) {
        const body = document.getElementById('elevBody');
        const title = document.getElementById('elevTitle');
        body.innerHTML = '<div class="text-muted py-6 text-center">Loading elevation...</div>';
        fetch('<?= base_url('api/v1/racks/') ?>' + rackId + '/elevation')
            .then(r => r.json())
            .then(res => {
                const d = res.data;
                title.textContent = 'Rack ' + d.rack.rack_code + ' Elevation';
                const byLevel = {};
                (d.positions || []).forEach(p => {
                    byLevel[p.level_no] = byLevel[p.level_no] || [];
                    byLevel[p.level_no].push(p);
                });
                let html = '';
                Object.keys(byLevel).sort((a, b) => b - a).forEach(lvl => {
                    html += `<div class="mb-3"><div class="fs-8 fw-bold mb-1">Level L${String(lvl).padStart(2, '0')}</div><div class="d-flex flex-wrap gap-2">`;
                    byLevel[lvl].forEach(pos => {
                        const qty = parseFloat(pos.qty_sum || 0);
                        const cls = qty > 0 ? 'bg-primary text-white' : 'bg-light text-dark border';
                        html += `<a href="<?= base_url('wims/locations/position/') ?>${encodeURIComponent(pos.location_code)}" class="p-2 rounded text-decoration-none fs-9 ${cls}">
                            <div class="fw-bold">B${pos.bay_no}-P${pos.position_no}</div>
                            <div>Qty: ${qty}</div>
                        </a>`;
                    });
                    html += '</div></div>';
                });
                body.innerHTML = html || '<div class="text-muted">No positions in this rack.</div>';
            });
    }

    layerSel.addEventListener('change', loadAll);
    document.getElementById('zoomInBtn').addEventListener('click', () => { zoom = Math.min(4, zoom * 1.25); renderSvg(); });
    document.getElementById('zoomOutBtn').addEventListener('click', () => { zoom = Math.max(0.4, zoom / 1.25); renderSvg(); });
    document.getElementById('resetPanBtn').addEventListener('click', () => { zoom = 1; panX = 0; panY = 0; renderSvg(); });

    svg.addEventListener('mousedown', e => { isPanning = true; startX = e.clientX; startY = e.clientY; });
    window.addEventListener('mousemove', e => {
        if (!isPanning) return;
        panX -= (e.clientX - startX) / zoom;
        panY -= (e.clientY - startY) / zoom;
        startX = e.clientX; startY = e.clientY;
        renderSvg();
    });
    window.addEventListener('mouseup', () => { isPanning = false; });

    document.getElementById('svgSearchBtn').addEventListener('click', () => {
        const q = document.getElementById('svgSearchInput').value.trim();
        if (!q) return;
        fetch('<?= base_url('api/v1/search/locate?q=') ?>' + encodeURIComponent(q))
            .then(r => r.json())
            .then(res => {
                if (res.data && res.data.length > 0) {
                    highlightRackId = parseInt(res.data[0].rack_id, 10);
                    renderSvg();
                    loadElevation(highlightRackId);
                }
            });
    });

    loadAll();
})();
</script>
<?= $this->endSection() ?>

