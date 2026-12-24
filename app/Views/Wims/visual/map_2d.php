<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Visual Warehouse</li>
<li class="breadcrumb-item text-dark">2D SVG Map</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?php
$kpis = $kpis ?? [
    'warehouses' => count($warehouses ?? []),
    'racks'      => 0,
    'stock_qty'  => 0,
    'safety'     => 0,
    'occ_pct'    => 0,
];
?>
<style>
.wims2d-shell {
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.wims2d-topbar {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 10px 14px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
}
.wims2d-toggle-group {
    display: inline-flex;
    background: #f1f5f9;
    padding: 4px;
    border-radius: 10px;
    gap: 4px;
}
.wims2d-toggle-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 14px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    color: #475569;
    transition: all .15s ease;
}
.wims2d-toggle-btn.active {
    background: #1d6feb;
    color: #ffffff;
    box-shadow: 0 2px 6px rgba(29, 111, 235, 0.3);
}
.wims2d-toggle-btn:not(.active):hover {
    color: #0f172a;
    background: #e2e8f0;
}
.wims2d-icon-btn {
    width: 34px;
    height: 34px;
    border-radius: 8px;
    border: 1px solid #e2e8f0;
    background: #ffffff;
    color: #334155;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    font-size: 14px;
    text-decoration: none;
    transition: all .15s ease;
}
.wims2d-icon-btn:hover {
    background: #f1f5f9;
    border-color: #cbd5e1;
    color: #0f172a;
}
.wims2d-live-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    border-radius: 999px;
    background: #ecfdf5;
    border: 1px solid #a7f3d0;
    color: #047857;
    font-size: 12px;
    font-weight: 700;
}
.wims2d-live-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #10b981;
    box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.2);
}
.wims2d-workspace {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 370px;
    gap: 14px;
    align-items: stretch;
}
@media (max-width: 1199px) {
    .wims2d-workspace {
        grid-template-columns: 1fr;
    }
}
.wims2d-stage {
    position: relative;
    height: 580px;
    border-radius: 16px;
    overflow: hidden;
    background: #e2e8f0;
    border: 1px solid #cbd5e1;
    box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08);
}
#wimsSvgMap {
    width: 100%;
    height: 100%;
    display: block;
    cursor: grab;
    background: linear-gradient(180deg, #eef2f6 0%, #e2e8f0 100%);
}
#wimsSvgMap:active {
    cursor: grabbing;
}
.wims2d-legend {
    position: absolute;
    top: 14px;
    right: 14px;
    z-index: 5;
    background: rgba(15, 23, 42, 0.86);
    backdrop-filter: blur(8px);
    border: 1px solid rgba(255, 255, 255, 0.12);
    border-radius: 12px;
    padding: 10px 14px;
    color: #f8fafc;
    font-size: 12px;
    display: flex;
    flex-direction: column;
    gap: 6px;
    min-width: 148px;
}
.wims2d-legend-item {
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 500;
}
.wims2d-dot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    flex-shrink: 0;
}
.wims2d-tooltip {
    position: absolute;
    z-index: 7;
    pointer-events: none;
    background: rgba(15, 35, 66, 0.94);
    border: 1px solid #38bdf8;
    border-radius: 8px;
    padding: 6px 10px;
    color: #ffffff;
    font-size: 11.5px;
    white-space: nowrap;
    box-shadow: 0 6px 16px rgba(15, 23, 42, 0.25);
    display: none;
}
.wims2d-hint {
    position: absolute;
    left: 14px;
    bottom: 14px;
    z-index: 5;
    background: rgba(15, 23, 42, 0.76);
    color: #e2e8f0;
    font-size: 11px;
    padding: 5px 10px;
    border-radius: 8px;
    pointer-events: none;
}
.wims2d-panel {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    box-shadow: 0 8px 24px rgba(15, 23, 42, 0.06);
    height: 580px;
}
.wims2d-panel-header {
    background: linear-gradient(135deg, #0f294a 0%, #163b6b 100%);
    color: #ffffff;
    padding: 14px 16px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.wims2d-panel-body {
    padding: 14px 16px;
    overflow-y: auto;
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.wims2d-occ-card {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 10px 12px;
    display: flex;
    align-items: center;
    gap: 12px;
}
.wims2d-elev-level {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 8px;
}
.wims2d-elev-grid {
    display: grid;
    gap: 6px;
}
.wims2d-pos-cell {
    border: 1px solid #cbd5e1;
    background: #ffffff;
    border-radius: 7px;
    padding: 5px 6px;
    font-size: 11px;
    text-align: left;
    cursor: pointer;
    transition: all .12s ease;
}
.wims2d-pos-cell:hover, .wims2d-pos-cell.active {
    border-color: #1d6feb;
    box-shadow: 0 0 0 2px rgba(29, 111, 235, 0.18);
}
.wims2d-pos-cell.occupied {
    background: #eff6ff;
    border-color: #60a5fa;
}
.wims2d-pos-cell.blocked {
    background: #fef2f2;
    border-color: #f87171;
}
.wims2d-kv {
    display: flex;
    justify-content: space-between;
    font-size: 12px;
    padding: 2px 0;
}
.wims2d-kv .k { color: #64748b; }
.wims2d-kv .v { color: #0f172a; font-weight: 600; }
.wims2d-kpis {
    display: grid;
    grid-template-columns: repeat(6, minmax(0, 1fr));
    gap: 12px;
}
@media (max-width: 1399px) {
    .wims2d-kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}
@media (max-width: 767px) {
    .wims2d-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
.wims2d-kpi-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 12px 14px;
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
    color: inherit;
    transition: transform .12s ease, box-shadow .12s ease;
}
.wims2d-kpi-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(15, 23, 42, 0.06);
}
.wims2d-kpi-icon {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    flex-shrink: 0;
}
</style>

<div class="wims2d-shell">
    <!-- Top Control Bar -->
    <div class="wims2d-topbar">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="wims2d-toggle-group">
                <a href="<?= base_url('wims/visual/3d?warehouse_id=' . (int) $selectedWhId) ?>" class="wims2d-toggle-btn">
                    <i class="bi bi-box-seam"></i> 3D View
                </a>
                <a href="<?= base_url('wims/visual/2d?warehouse_id=' . (int) $selectedWhId) ?>" class="wims2d-toggle-btn active">
                    <i class="bi bi-map"></i> 2D Map
                </a>
            </div>

            <div class="d-flex align-items-center gap-1">
                <button type="button" class="wims2d-icon-btn" id="resetPanBtn" title="Reset Floor View"><i class="bi bi-house"></i></button>
                <button type="button" class="wims2d-icon-btn" id="zoomInBtn" title="Zoom In"><i class="bi bi-plus-lg"></i></button>
                <button type="button" class="wims2d-icon-btn" id="zoomOutBtn" title="Zoom Out"><i class="bi bi-dash-lg"></i></button>
                <button type="button" class="wims2d-icon-btn" id="fullscreen2dBtn" title="Fullscreen"><i class="bi bi-arrows-fullscreen"></i></button>
                <button type="button" class="wims2d-icon-btn" id="refresh2dBtn" title="Refresh Map"><i class="bi bi-arrow-clockwise"></i></button>
                <a href="<?= base_url('wims/visual/editor?warehouse_id=' . (int) $selectedWhId) ?>" class="btn btn-sm btn-light-dark ms-1 fw-semibold">
                    <i class="bi bi-sliders me-1"></i>Layout Editor
                </a>
            </div>

            <select id="svgLayerSelect" class="form-select form-select-sm w-auto">
                <option value="occupancy">Layer: Occupancy</option>
                <option value="capacity">Layer: Capacity</option>
                <option value="client">Layer: Client</option>
                <option value="expiry">Layer: Expiry (Separate)</option>
                <option value="rack_safety">Layer: Rack Safety (Separate)</option>
                <option value="damage">Layer: Damage</option>
                <option value="maintenance">Layer: Maintenance</option>
                <option value="movement">Layer: Movement</option>
            </select>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="input-group input-group-sm" style="width: 220px;">
                <input type="text" id="svgSearchInput" class="form-control" placeholder="Search Rack, SKU, or Location...">
                <button type="button" id="svgSearchBtn" class="btn btn-primary"><i class="bi bi-search"></i></button>
            </div>

            <form method="get" action="<?= base_url('wims/visual/2d') ?>" class="m-0">
                <select name="warehouse_id" class="form-select form-select-sm" style="min-width: 170px;" onchange="this.form.submit()">
                    <?php foreach ($warehouses as $w): ?>
                        <option value="<?= (int) $w['id'] ?>" <?= $selectedWhId == $w['id'] ? 'selected' : '' ?>><?= esc($w['warehouse_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </form>

            <span class="wims2d-live-pill">
                <span class="wims2d-live-dot"></span> Live
            </span>
        </div>
    </div>

    <!-- Main 2D SVG Stage + Right Rack Elevation Panel -->
    <div class="wims2d-workspace">
        <div class="wims2d-stage" id="wims2dStage">
            <svg id="wimsSvgMap"></svg>

            <!-- Floating Dark Glass Legend (Always colour + text) -->
            <div class="wims2d-legend">
                <div class="wims2d-legend-item"><span class="wims2d-dot" style="background:#22c55e;"></span> Normal / Empty</div>
                <div class="wims2d-legend-item"><span class="wims2d-dot" style="background:#3b82f6;"></span> Occupied / Selected</div>
                <div class="wims2d-legend-item"><span class="wims2d-dot" style="background:#eab308;"></span> Attention</div>
                <div class="wims2d-legend-item"><span class="wims2d-dot" style="background:#f97316;"></span> Repair</div>
                <div class="wims2d-legend-item"><span class="wims2d-dot" style="background:#ef4444;"></span> Blocked</div>
                <div class="wims2d-legend-item"><span class="wims2d-dot" style="background:#94a3b8;"></span> Inactive</div>
            </div>

            <div id="wims2dTooltip" class="wims2d-tooltip"></div>
            <div class="wims2d-hint">Origin: South-West (0,0) m &middot; Drag to Pan &middot; Scroll to Zoom &middot; Click Rack for Elevation</div>
        </div>

        <!-- Right Rack Elevation Panel -->
        <div class="wims2d-panel">
            <div class="wims2d-panel-header">
                <div class="fw-bold fs-5" id="elevTitle">Rack Elevation</div>
                <span class="badge bg-white bg-opacity-25 text-white fs-9" id="elevHeaderBadge">Select Rack</span>
            </div>
            <div class="wims2d-panel-body" id="elevBody">
                <div class="text-muted text-center py-5">
                    <i class="bi bi-grid-3x3-gap fs-1 d-block mb-2 text-primary opacity-50"></i>
                    Click a rack on the 2D SVG map to view its bays, levels, and positions.
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom Live KPI Strip + Quick Actions -->
    <div class="wims2d-kpis">
        <a href="<?= base_url('wims/warehouses') ?>" class="wims2d-kpi-card">
            <div class="wims2d-kpi-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-building"></i></div>
            <div>
                <div class="text-muted fs-8">Total Warehouses</div>
                <div class="fw-bolder fs-4 text-dark"><?= number_format((int) $kpis['warehouses']) ?></div>
            </div>
        </a>
        <a href="<?= base_url('wims/locations') ?>" class="wims2d-kpi-card">
            <div class="wims2d-kpi-icon bg-success bg-opacity-10 text-success"><i class="bi bi-grid-3x3-gap"></i></div>
            <div>
                <div class="text-muted fs-8">Total Racks</div>
                <div class="fw-bolder fs-4 text-dark"><?= number_format((int) $kpis['racks']) ?></div>
            </div>
        </a>
        <a href="<?= base_url('wims/inventory') ?>" class="wims2d-kpi-card">
            <div class="wims2d-kpi-icon bg-warning bg-opacity-10 text-warning"><i class="bi bi-box2-heart"></i></div>
            <div>
                <div class="text-muted fs-8">Total Stock Items</div>
                <div class="fw-bolder fs-4 text-dark"><?= number_format((float) $kpis['stock_qty'], 0) ?></div>
            </div>
        </a>
        <a href="<?= base_url('wims/safety/inspections') ?>" class="wims2d-kpi-card">
            <div class="wims2d-kpi-icon bg-danger bg-opacity-10 text-danger"><i class="bi bi-shield-exclamation"></i></div>
            <div>
                <div class="text-muted fs-8">Safety Alerts</div>
                <div class="fw-bolder fs-4 text-dark"><?= number_format((int) $kpis['safety']) ?></div>
            </div>
        </a>
        <a href="<?= base_url('wims/reports') ?>" class="wims2d-kpi-card">
            <div class="wims2d-kpi-icon bg-info bg-opacity-10 text-info"><i class="bi bi-pie-chart"></i></div>
            <div>
                <div class="text-muted fs-8">Occupancy</div>
                <div class="fw-bolder fs-4 text-dark"><?= number_format((float) $kpis['occ_pct'], 1) ?>%</div>
            </div>
        </a>
        <div class="wims2d-kpi-card flex-column align-items-start justify-content-center gap-1" style="cursor:default;">
            <div class="fw-bold fs-8 text-dark"><i class="bi bi-lightning-charge-fill text-primary me-1"></i>Quick Actions</div>
            <div class="d-flex flex-wrap gap-2 fs-8">
                <a href="<?= base_url('wims/receiving') ?>" class="text-primary fw-semibold text-decoration-none">Add Stock</a>
                <span class="text-muted">|</span>
                <a href="<?= base_url('wims/inventory/transfer') ?>" class="text-primary fw-semibold text-decoration-none">Transfer</a>
                <span class="text-muted">|</span>
                <a href="<?= base_url('wims/safety/inspections') ?>" class="text-primary fw-semibold text-decoration-none">Inspection</a>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('javascript_section') ?>
<script>
(function() {
    const whId = <?= (int) $selectedWhId ?>;
    const baseUrl = '<?= rtrim(base_url(), '/') ?>';
    const sceneUrl = baseUrl + '/api/v1/warehouses/' + whId + '/scene';
    const overlayBase = baseUrl + '/api/v1/warehouses/' + whId + '/scene/overlay';
    const rackElevBase = baseUrl + '/api/v1/racks/';
    const searchUrl = baseUrl + '/api/v1/search/locate';

    const svg = document.getElementById('wimsSvgMap');
    const tooltip = document.getElementById('wims2dTooltip');
    const PX = 14; // 1 metre = 14 SVG units
    let sceneData = <?= json_encode($initialScene ?? null) ?>;
    let overlayData = <?= json_encode(($initialOverlay['items'] ?? null) ?? new stdClass()) ?>;
    let selectedRackId = null;
    let viewBox = { x: -20, y: -20, w: 900, h: 600 };
    let isPanning = false, startPt = { x: 0, y: 0 };

    const COLORS = {
        normal:    { fill: '#dcfce7', stroke: '#16a34a', bar: '#22c55e', label: 'Normal' },
        occupied:  { fill: '#dbeafe', stroke: '#2563eb', bar: '#3b82f6', label: 'Occupied' },
        attention: { fill: '#fef9c3', stroke: '#ca8a04', bar: '#eab308', label: 'Attention' },
        repair:    { fill: '#ffedd5', stroke: '#ea580c', bar: '#f97316', label: 'Repair' },
        blocked:   { fill: '#fee2e2', stroke: '#dc2626', bar: '#ef4444', label: 'Blocked' },
        selected:  { fill: '#cffafe', stroke: '#06b6d4', bar: '#06b6d4', label: 'Selected' },
        inactive:  { fill: '#f1f5f9', stroke: '#64748b', bar: '#94a3b8', label: 'Inactive' }
    };

    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
    }

    function applyViewBox() {
        svg.setAttribute('viewBox', `${viewBox.x} ${viewBox.y} ${viewBox.w} ${viewBox.h}`);
    }

    function svgEl(tag, attrs = {}, text = null) {
        const el = document.createElementNS('http://www.w3.org/2000/svg', tag);
        for (const [k, v] of Object.entries(attrs)) el.setAttribute(k, v);
        if (text !== null) el.textContent = text;
        return el;
    }

    function getRackList() {
        const raw = (sceneData && sceneData.racks) ? sceneData.racks : [];
        return Array.isArray(raw) ? raw : Object.values(raw);
    }

    function getObjList() {
        const raw = (sceneData && sceneData.objects) ? sceneData.objects : [];
        return Array.isArray(raw) ? raw : Object.values(raw);
    }

    async function loadScene(forceRefresh = false) {
        const layer = document.getElementById('svgLayerSelect').value;
        if (forceRefresh || !sceneData || layer !== 'occupancy') {
            const [sRes, oRes] = await Promise.all([
                fetch(sceneUrl),
                fetch(overlayBase + '?layer=' + encodeURIComponent(layer))
            ]);
            const [sJson, oJson] = await Promise.all([sRes.json(), oRes.json()]);
            sceneData = sJson.data || sJson;
            const oPayload = oJson.data || oJson;
            overlayData = oPayload.items || {};
        }

        const dims = (sceneData && sceneData.dimensions) ? sceneData.dimensions : { length_m: 60, width_m: 40 };
        const L = parseFloat(dims.length_m) || 60;
        const W = parseFloat(dims.width_m) || 40;
        viewBox = { x: -30, y: -30, w: L * PX + 60, h: W * PX + 60 };
        applyViewBox();
        renderMap();

        const racks = getRackList();
        if (selectedRackId) {
            loadElevation(selectedRackId);
        } else if (racks.length > 0) {
            selectedRackId = racks[0].id;
            renderMap();
            loadElevation(selectedRackId);
        }
    }

    function renderMap() {
        svg.innerHTML = '';
        if (!sceneData) return;
        const dims = sceneData.dimensions || { length_m: 60, width_m: 40 };
        const L = (parseFloat(dims.length_m) || 60) * PX;
        const W = (parseFloat(dims.width_m) || 40) * PX;

        // Concrete warehouse floor + grid
        const defs = svgEl('defs');
        const pat = svgEl('pattern', { id: 'gridPat', width: PX * 2, height: PX * 2, patternUnits: 'userSpaceOnUse' });
        pat.appendChild(svgEl('path', { d: `M ${PX * 2} 0 L 0 0 0 ${PX * 2}`, fill: 'none', stroke: '#cbd5e1', 'stroke-width': '0.8' }));
        defs.appendChild(pat);
        svg.appendChild(defs);

        svg.appendChild(svgEl('rect', { x: 0, y: 0, width: L, height: W, fill: '#f8fafc', stroke: '#1e293b', 'stroke-width': 3, rx: 4 }));
        svg.appendChild(svgEl('rect', { x: 0, y: 0, width: L, height: W, fill: 'url(#gridPat)' }));

        // Yellow safety aisle perimeter lines (matching 3D scene)
        svg.appendChild(svgEl('rect', { x: 14, y: 14, width: L - 28, height: W - 28, fill: 'none', stroke: '#facc15', 'stroke-width': 2.5, 'stroke-dasharray': '10,6' }));

        const objects = getObjList();
        const racks = getRackList();
        const rackMap = {};
        racks.forEach(r => { rackMap[r.id] = r; });

        // Render zones & docks first
        objects.forEach(o => {
            if (o.object_type === 'rack') return;
            const x = parseFloat(o.x) * PX;
            const y = W - (parseFloat(o.z) + parseFloat(o.depth)) * PX;
            const w = parseFloat(o.width) * PX;
            const h = parseFloat(o.depth) * PX;
            const g = svgEl('g');

            if (o.object_type === 'zone') {
                g.appendChild(svgEl('rect', { x, y, width: w, height: h, fill: 'rgba(59,130,246,0.04)', stroke: '#60a5fa', 'stroke-dasharray': '7,5', 'stroke-width': 1.6, rx: 6 }));
                g.appendChild(svgEl('text', { x: x + 10, y: y + 18, fill: '#1d4ed8', 'font-size': 12, 'font-weight': 700 }, o.label || 'Zone'));
            } else {
                const isDock = o.object_type === 'dock';
                g.appendChild(svgEl('rect', {
                    x, y, width: w, height: h,
                    fill: isDock ? '#ccfbf1' : '#ffedd5',
                    stroke: isDock ? '#0d9488' : '#ea580c',
                    'stroke-width': 1.8, rx: 5
                }));
                g.appendChild(svgEl('text', { x: x + 10, y: y + 20, fill: '#0f172a', 'font-size': 11.5, 'font-weight': 700 }, o.label || o.object_type));
            }
            svg.appendChild(g);
        });

        // Render racks
        objects.filter(o => o.object_type === 'rack').forEach(o => {
            const x = parseFloat(o.x) * PX;
            const y = W - (parseFloat(o.z) + parseFloat(o.depth)) * PX;
            const w = Math.max(24, parseFloat(o.width) * PX);
            const h = Math.max(18, parseFloat(o.depth) * PX);
            const r = rackMap[o.ref_id] || {};
            const ov = overlayData[o.ref_id] || {};
            const isSel = selectedRackId == o.ref_id;

            let st = ov.status || 'normal';
            if (st === 'normal' && (ov.pct || 0) > 0) st = 'occupied';
            const col = isSel ? COLORS.selected : (COLORS[st] || COLORS.normal);
            const pct = Math.min(100, Math.round(ov.pct || 0));

            const g = svgEl('g', { style: 'cursor:pointer;' });
            g.addEventListener('click', () => {
                selectedRackId = o.ref_id;
                renderMap();
                loadElevation(o.ref_id);
            });
            g.addEventListener('mousemove', e => {
                const rect = document.getElementById('wims2dStage').getBoundingClientRect();
                tooltip.style.left = (e.clientX - rect.left + 14) + 'px';
                tooltip.style.top = (e.clientY - rect.top - 10) + 'px';
                tooltip.innerHTML = `<strong>${escapeHtml(r.rack_code || o.label || 'Rack')}</strong> &middot; ${col.label} (${pct}%)`;
                tooltip.style.display = 'block';
            });
            g.addEventListener('mouseleave', () => { tooltip.style.display = 'none'; });

            // Selection glow
            if (isSel) {
                g.appendChild(svgEl('rect', { x: x - 4, y: y - 4, width: w + 8, height: h + 8, fill: 'none', stroke: '#06b6d4', 'stroke-width': 3, rx: 6 }));
            }

            g.appendChild(svgEl('rect', { x, y, width: w, height: h, fill: col.fill, stroke: col.stroke, 'stroke-width': isSel ? 2.5 : 1.8, rx: 4 }));

            // Bay dividers (blue upright accent)
            const bays = parseInt(r.bays_count || 3, 10);
            for (let b = 1; b < bays; b++) {
                const bx = x + (w / bays) * b;
                g.appendChild(svgEl('line', { x1: bx, y1: y + 2, x2: bx, y2: y + h - 2, stroke: col.stroke, 'stroke-opacity': 0.35, 'stroke-width': 1 }));
            }

            // Occupancy mini progress bar at bottom of rack
            const barW = Math.max(0, (w - 8) * (pct / 100));
            g.appendChild(svgEl('rect', { x: x + 4, y: y + h - 6, width: w - 8, height: 3, fill: 'rgba(15,23,42,0.1)', rx: 1.5 }));
            if (barW > 0) {
                g.appendChild(svgEl('rect', { x: x + 4, y: y + h - 6, width: barW, height: 3, fill: col.bar, rx: 1.5 }));
            }

            g.appendChild(svgEl('text', { x: x + 6, y: y + 14, fill: '#0f172a', 'font-size': 11, 'font-weight': 800 }, r.rack_code || o.label || 'Rack'));
            g.appendChild(svgEl('text', { x: x + 6, y: y + 26, fill: '#334155', 'font-size': 9.5, 'font-weight': 600 }, `${col.label} (${pct}%)`));
            svg.appendChild(g);
        });
    }

    async function loadElevation(rackId) {
        const body = document.getElementById('elevBody');
        const titleEl = document.getElementById('elevTitle');
        const badgeEl = document.getElementById('elevHeaderBadge');
        body.innerHTML = '<div class="text-muted text-center py-4">Loading elevation...</div>';

        const res = await fetch(rackElevBase + rackId + '/elevation');
        const rJson = await res.json();
        const data = rJson.data || rJson;
        if (!data || !data.rack) {
            body.innerHTML = '<div class="alert alert-danger">Rack not found.</div>';
            return;
        }
        const r = data.rack;
        const positions = data.positions || [];
        titleEl.textContent = 'Rack ' + r.rack_code + ' Elevation';
        badgeEl.textContent = (r.inspection_status || 'valid').toUpperCase();

        const totalPos = positions.length;
        const occPos = positions.filter(p => parseFloat(p.qty_sum || 0) > 0).length;
        const occPct = totalPos > 0 ? Math.round((occPos / totalPos) * 100) : 0;
        const rDash = 2 * Math.PI * 24;
        const rOffset = rDash * (1 - occPct / 100);

        const levels = {};
        positions.forEach(p => {
            levels[p.level_no] = levels[p.level_no] || [];
            levels[p.level_no].push(p);
        });

        let html = `
            <div class="d-flex justify-content-between align-items-center border-bottom pb-2">
                <div class="fs-8 text-muted">
                    Type: <strong class="text-dark">${escapeHtml(r.rack_type_name || r.rack_type || 'Selective')}</strong> &middot;
                    Bays×Levels: <strong class="text-dark">${r.bays_count}×${r.levels_count}</strong><br>
                    Max Load: <strong class="text-dark">${r.max_load_kg || 0} kg</strong>
                </div>
                <span class="badge ${r.inspection_status === 'blocked' ? 'bg-danger' : 'bg-success'}">${escapeHtml(r.inspection_status || 'valid')}</span>
            </div>

            <div class="wims2d-occ-card">
                <svg width="58" height="58" viewBox="0 0 58 58">
                    <circle cx="29" cy="29" r="24" fill="none" stroke="#e2e8f0" stroke-width="6"/>
                    <circle cx="29" cy="29" r="24" fill="none" stroke="#10b981" stroke-width="6"
                        stroke-dasharray="${rDash.toFixed(1)}" stroke-dashoffset="${rOffset.toFixed(1)}"
                        stroke-linecap="round" transform="rotate(-90 29 29)"/>
                    <text x="29" y="33" text-anchor="middle" font-size="12" font-weight="800" fill="#0f172a">${occPct}%</text>
                </svg>
                <div class="flex-grow-1">
                    <div class="text-muted fs-8">Occupancy (${occPos}/${totalPos} positions)</div>
                    <div class="fw-bolder fs-4 text-dark">${occPct}%</div>
                    <div class="progress h-6px mt-1"><div class="progress-bar bg-success" style="width:${occPct}%"></div></div>
                </div>
            </div>
        `;

        Object.keys(levels).sort((a, b) => b - a).forEach(lvl => {
            const cols = levels[lvl].length;
            html += `<div class="wims2d-elev-level">
                <div class="fw-bold fs-8 text-dark mb-1">Level L${String(lvl).padStart(2, '0')}</div>
                <div class="wims2d-elev-grid" style="grid-template-columns: repeat(${Math.min(cols, 3)}, minmax(0, 1fr));">`;
            levels[lvl].forEach(p => {
                const qty = parseFloat(p.qty_sum || 0);
                const isBlocked = p.position_status === 'blocked';
                const cls = isBlocked ? 'blocked' : (qty > 0 ? 'occupied' : '');
                html += `<button type="button" class="wims2d-pos-cell ${cls}" onclick='showPosDetail(${JSON.stringify(p).replace(/'/g, "&#39;")})'>
                    <div class="fw-bold text-dark">B${p.bay_no}-P${p.position_no}</div>
                    <div class="text-muted" style="font-size:10px;">${isBlocked ? 'Blocked' : (qty > 0 ? qty + ' qty' : 'Empty')} &middot; ${p.occupancy_pct || 0}%</div>
                </button>`;
            });
            html += `</div></div>`;
        });

        html += `<div id="pos2dDetailCard" class="p-2 rounded border bg-light fs-8 text-muted">Click any position cell above to inspect SKU, batch, weight &amp; capacity.</div>
            <a href="${baseUrl}/wims/locations?search=${encodeURIComponent(r.rack_code || '')}" class="btn btn-primary w-100 fw-semibold mt-auto">
                <i class="bi bi-qr-code-scan me-1"></i> Scan QR / Positions
            </a>`;

        body.innerHTML = html;
    }

    window.showPosDetail = function(p) {
        const card = document.getElementById('pos2dDetailCard');
        if (!card) return;
        const item = (p.items && p.items.length > 0) ? p.items[0] : null;
        card.innerHTML = `
            <div class="fw-bold text-dark mb-1"><i class="bi bi-geo-alt text-primary me-1"></i>${escapeHtml(p.location_code || '')}</div>
            ${item ? `
                <div class="wims2d-kv"><span class="k">SKU</span><span class="v">${escapeHtml(item.sku || '-')}</span></div>
                <div class="wims2d-kv"><span class="k">Product</span><span class="v">${escapeHtml(item.product_name || '-')}</span></div>
                <div class="wims2d-kv"><span class="k">Qty</span><span class="v">${parseFloat(item.qty_on_hand || 0)}</span></div>
                <div class="wims2d-kv"><span class="k">Weight</span><span class="v">${parseFloat(p.used_weight_kg || 0).toFixed(1)} kg</span></div>
            ` : `<div>Empty position &middot; Status: <strong>${escapeHtml(p.occupancy_status || 'available')}</strong></div>`}
        `;
    };

    // Zoom & Pan
    svg.addEventListener('wheel', e => {
        e.preventDefault();
        const factor = e.deltaY > 0 ? 1.12 : 0.88;
        viewBox.w *= factor;
        viewBox.h *= factor;
        applyViewBox();
    }, { passive: false });
    svg.addEventListener('mousedown', e => { isPanning = true; startPt = { x: e.clientX, y: e.clientY }; });
    window.addEventListener('mousemove', e => {
        if (!isPanning) return;
        const rect = svg.getBoundingClientRect();
        viewBox.x -= (e.clientX - startPt.x) * (viewBox.w / rect.width);
        viewBox.y -= (e.clientY - startPt.y) * (viewBox.h / rect.height);
        startPt = { x: e.clientX, y: e.clientY };
        applyViewBox();
    });
    window.addEventListener('mouseup', () => { isPanning = false; });

    document.getElementById('zoomInBtn').addEventListener('click', () => { viewBox.w *= 0.82; viewBox.h *= 0.82; applyViewBox(); });
    document.getElementById('zoomOutBtn').addEventListener('click', () => { viewBox.w *= 1.22; viewBox.h *= 1.22; applyViewBox(); });
    document.getElementById('resetPanBtn').addEventListener('click', () => loadScene(false));
    document.getElementById('refresh2dBtn').addEventListener('click', () => loadScene(true));
    document.getElementById('fullscreen2dBtn').addEventListener('click', () => {
        const el = document.getElementById('wims2dStage');
        if (!document.fullscreenElement) el.requestFullscreen?.();
        else document.exitFullscreen?.();
    });
    document.getElementById('svgLayerSelect').addEventListener('change', () => loadScene(true));

    async function locateCode() {
        const q = document.getElementById('svgSearchInput').value.trim();
        if (!q) return;
        const res = await fetch(searchUrl + '?q=' + encodeURIComponent(q));
        const sData = await res.json();
        const data = sData.data || sData;
        const first = (data.results || [])[0];
        if (first && first.rack_id) {
            selectedRackId = first.rack_id;
            renderMap();
            loadElevation(first.rack_id);
        }
    }
    document.getElementById('svgSearchBtn').addEventListener('click', locateCode);
    document.getElementById('svgSearchInput').addEventListener('keydown', e => {
        if (e.key === 'Enter') locateCode();
    });

    loadScene(false);
})();
</script>
<?= $this->endSection() ?>
