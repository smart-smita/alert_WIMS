<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Visual Warehouse</li>
<li class="breadcrumb-item text-dark">3D View</li>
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
.wims3d-shell {
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.wims3d-topbar {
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
.wims3d-toggle-group {
    display: inline-flex;
    background: #f1f5f9;
    padding: 4px;
    border-radius: 10px;
    gap: 4px;
}
.wims3d-toggle-btn {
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
.wims3d-toggle-btn.active {
    background: #1d6feb;
    color: #ffffff;
    box-shadow: 0 2px 6px rgba(29, 111, 235, 0.3);
}
.wims3d-toggle-btn:not(.active):hover {
    color: #0f172a;
    background: #e2e8f0;
}
.wims3d-icon-btn {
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
    transition: all .15s ease;
}
.wims3d-icon-btn:hover {
    background: #f1f5f9;
    border-color: #cbd5e1;
    color: #0f172a;
}
.wims3d-live-pill {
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
.wims3d-live-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #10b981;
    box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.2);
}
.wims3d-workspace {
    display: block;
    width: 100%;
}
.wims3d-stage {
    position: relative;
    width: 100%;
    height: calc(100vh - 250px);
    min-height: 580px;
    border-radius: 16px;
    overflow: hidden;
    background: linear-gradient(180deg, #dbe4ee 0%, #c8d4e3 100%);
    border: 1px solid #cbd5e1;
    box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08);
}
#wims3dContainer {
    width: 100%;
    height: 100%;
    display: block;
    cursor: grab;
}
#wims3dContainer:active {
    cursor: grabbing;
}
.wims3d-legend {
    position: absolute;
    top: 14px;
    left: 14px;
    z-index: 5;
    background: rgba(15, 23, 42, 0.84);
    backdrop-filter: blur(8px);
    border: 1px solid rgba(255, 255, 255, 0.12);
    border-radius: 12px;
    padding: 10px 14px;
    color: #f8fafc;
    font-size: 12px;
    display: flex;
    flex-direction: column;
    gap: 6px;
    min-width: 138px;
}
.wims3d-legend-item {
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 500;
}
.wims3d-dot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    flex-shrink: 0;
}
.wims3d-callout {
    position: absolute;
    z-index: 6;
    pointer-events: none;
    transform: translate(-50%, -115%);
    background: rgba(15, 35, 66, 0.92);
    border: 1px solid #38bdf8;
    border-radius: 10px;
    padding: 7px 12px;
    color: #ffffff;
    font-size: 12px;
    white-space: nowrap;
    box-shadow: 0 8px 20px rgba(2, 132, 199, 0.35);
    display: none;
}
.wims3d-callout-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 18px;
    height: 18px;
    border-radius: 50%;
    background: #10b981;
    color: #fff;
    font-size: 11px;
    margin-right: 6px;
}
.wims3d-gizmo {
    position: absolute;
    left: 14px;
    bottom: 14px;
    z-index: 5;
    width: 78px;
    height: 78px;
    border-radius: 12px;
    background: rgba(15, 23, 42, 0.72);
    backdrop-filter: blur(6px);
    border: 1px solid rgba(255, 255, 255, 0.14);
    display: flex;
    align-items: center;
    justify-content: center;
    pointer-events: none;
}
.wims3d-hint {
    position: absolute;
    right: 14px;
    bottom: 14px;
    z-index: 5;
    background: rgba(15, 23, 42, 0.72);
    color: #e2e8f0;
    font-size: 11px;
    padding: 5px 10px;
    border-radius: 8px;
    pointer-events: none;
}
.wims3d-panel {
    position: absolute;
    top: 14px;
    right: 14px;
    bottom: 48px;
    width: 350px;
    max-width: calc(100% - 28px);
    z-index: 8;
    background: rgba(255, 255, 255, 0.97);
    backdrop-filter: blur(10px);
    border: 1px solid #cbd5e1;
    border-radius: 14px;
    overflow: hidden;
    display: none;
    flex-direction: column;
    box-shadow: 0 18px 42px rgba(15, 23, 42, 0.24);
}
.wims3d-panel.is-open {
    display: flex;
}
.wims3d-panel-header {
    background: linear-gradient(135deg, #0f294a 0%, #163b6b 100%);
    color: #ffffff;
    padding: 14px 16px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.wims3d-panel-body {
    padding: 16px;
    overflow-y: auto;
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.wims3d-occ-card {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 12px;
    display: flex;
    align-items: center;
    gap: 14px;
}
.wims3d-stock-card {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 12px;
}
.wims3d-kv {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 12px;
    font-size: 12.5px;
    padding: 3px 0;
}
.wims3d-kv .k {
    color: #64748b;
    flex-shrink: 0;
}
.wims3d-kv .v {
    color: #0f172a;
    font-weight: 600;
    text-align: right;
    word-break: break-word;
    overflow-wrap: anywhere;
}
.wims3d-pos-btn {
    width: 100%;
    text-align: left;
    border: 1px solid #e2e8f0;
    background: #ffffff;
    border-radius: 8px;
    padding: 7px 10px;
    font-size: 12px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    cursor: pointer;
    transition: all .12s ease;
}
.wims3d-pos-btn:hover, .wims3d-pos-btn.active {
    border-color: #1d6feb;
    background: #eff6ff;
}
.wims3d-kpis {
    display: grid;
    grid-template-columns: repeat(6, minmax(0, 1fr));
    gap: 12px;
}
@media (max-width: 1399px) {
    .wims3d-kpis {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}
@media (max-width: 767px) {
    .wims3d-kpis {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
.wims3d-kpi-card {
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
.wims3d-kpi-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(15, 23, 42, 0.06);
}
.wims3d-kpi-icon {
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

<div class="wims3d-shell">
    <!-- Top Control Bar -->
    <div class="wims3d-topbar">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="wims3d-toggle-group">
                <a href="<?= base_url('wims/visual/3d?warehouse_id=' . (int) $selectedWhId) ?>" class="wims3d-toggle-btn active">
                    <i class="bi bi-box-seam"></i> 3D View
                </a>
                <a href="<?= base_url('wims/visual/2d?warehouse_id=' . (int) $selectedWhId) ?>" class="wims3d-toggle-btn">
                    <i class="bi bi-map"></i> 2D Map
                </a>
            </div>

            <div class="d-flex align-items-center gap-1 ms-1">
                <span class="text-muted fs-8 fw-semibold">View:</span>
                <select id="preset3dSelect" class="form-select form-select-sm w-auto" onchange="setCameraPreset(this.value)">
                    <option value="iso" selected>Isometric</option>
                    <option value="top">Top</option>
                    <option value="front">Front</option>
                    <option value="side">Side</option>
                </select>
            </div>

            <div class="d-flex align-items-center gap-1">
                <button type="button" class="wims3d-icon-btn" title="Reset View" onclick="setCameraPreset('iso')"><i class="bi bi-house"></i></button>
                <button type="button" class="wims3d-icon-btn" title="Zoom In" onclick="zoomCamera(0.82)"><i class="bi bi-plus-lg"></i></button>
                <button type="button" class="wims3d-icon-btn" title="Zoom Out" onclick="zoomCamera(1.22)"><i class="bi bi-dash-lg"></i></button>
                <button type="button" class="wims3d-icon-btn" title="Fullscreen" onclick="toggle3dFullscreen()"><i class="bi bi-arrows-fullscreen"></i></button>
                <button type="button" class="wims3d-icon-btn" title="Refresh Scene" onclick="load3dScene(true)"><i class="bi bi-arrow-clockwise"></i></button>
            </div>

            <select id="layer3dSelect" class="form-select form-select-sm w-auto">
                <option value="occupancy">Layer: Occupancy</option>
                <option value="rack_safety">Layer: Rack Safety</option>
                <option value="expiry">Layer: Expiry</option>
                <option value="damage">Layer: Damage</option>
                <option value="maintenance">Layer: Maintenance</option>
            </select>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="input-group input-group-sm" style="width: 220px;">
                <input type="text" id="search3dInput" class="form-control" placeholder="Search Rack, SKU, or Location...">
                <button type="button" id="search3dBtn" class="btn btn-primary"><i class="bi bi-search"></i></button>
            </div>

            <form method="get" action="<?= base_url('wims/visual/3d') ?>" class="m-0">
                <select name="warehouse_id" class="form-select form-select-sm" style="min-width: 170px;" onchange="this.form.submit()">
                    <?php foreach ($warehouses as $w): ?>
                        <option value="<?= (int) $w['id'] ?>" <?= $selectedWhId == $w['id'] ? 'selected' : '' ?>><?= esc($w['warehouse_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </form>

            <span class="wims3d-live-pill">
                <span class="wims3d-live-dot"></span> Live
            </span>
        </div>
    </div>

    <div id="webglFallbackAlert" class="alert alert-warning d-none mb-0">
        WebGL is unavailable on this device. <a href="<?= base_url('wims/visual/2d?warehouse_id=' . (int) $selectedWhId) ?>" class="fw-bold">Open 2D SVG Map</a>.
    </div>

    <!-- Main Stage + Right Rack Details Panel -->
    <div class="wims3d-workspace" id="wims3dWorkspace">
        <div class="wims3d-stage" id="wims3dStage">
            <div id="wims3dContainer"></div>

            <!-- Floating Legend -->
            <div class="wims3d-legend">
                <div class="wims3d-legend-item"><span class="wims3d-dot" style="background:#22c55e;"></span> Empty</div>
                <div class="wims3d-legend-item"><span class="wims3d-dot" style="background:#3b82f6;"></span> Occupied</div>
                <div class="wims3d-legend-item"><span class="wims3d-dot" style="background:#f59e0b;"></span> Reserved</div>
                <div class="wims3d-legend-item"><span class="wims3d-dot" style="background:#ef4444;"></span> Blocked</div>
                <div class="wims3d-legend-item"><span class="wims3d-dot" style="background:#a855f7;"></span> Maintenance</div>
            </div>

            <!-- Selected Rack Callout -->
            <div id="wims3dCallout" class="wims3d-callout">
                <span class="wims3d-callout-badge"><i class="bi bi-check"></i></span>
                <strong id="calloutTitle">Rack</strong>
                <div id="calloutSub" style="font-size:11px; color:#cbd5e1; margin-top:2px;">Occupancy: 0%</div>
            </div>

            <!-- Bottom-Left Axis Gizmo -->
            <div class="wims3d-gizmo">
                <svg viewBox="0 0 80 80" width="66" height="66" aria-label="3D Axes X Y Z">
                    <line x1="36" y1="44" x2="36" y2="14" stroke="#3b82f6" stroke-width="2.5"/>
                    <polygon points="36,10 32,18 40,18" fill="#3b82f6"/>
                    <text x="36" y="9" text-anchor="middle" fill="#93c5fd" font-size="9" font-weight="700">Y</text>

                    <line x1="36" y1="44" x2="64" y2="56" stroke="#ef4444" stroke-width="2.5"/>
                    <polygon points="68,58 59,58 62,51" fill="#ef4444"/>
                    <text x="72" y="64" text-anchor="middle" fill="#fca5a5" font-size="9" font-weight="700">X</text>

                    <line x1="36" y1="44" x2="12" y2="60" stroke="#22c55e" stroke-width="2.5"/>
                    <polygon points="8,62 17,61 13,54" fill="#22c55e"/>
                    <text x="8" y="72" text-anchor="middle" fill="#86efac" font-size="9" font-weight="700">Z</text>
                </svg>
            </div>

            <div class="wims3d-hint">Drag to Orbit &middot; Right-drag to Pan &middot; Scroll to Zoom &middot; Click Rack to Inspect</div>

            <!-- Floating In-Viewport Rack Details Panel (shown on click) -->
            <div class="wims3d-panel" id="rack3dPanel" role="dialog" aria-label="Rack Details">
                <div class="wims3d-panel-header">
                    <div class="fw-bold fs-5">Rack Details</div>
                    <button type="button" class="btn btn-sm btn-link text-white p-0" title="Close Details" onclick="clearRackSelection()">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>
                <div class="wims3d-panel-body" id="rack3dDetailBody"></div>
            </div>
        </div>
    </div>

    <!-- Bottom Live KPI Strip + Quick Actions -->
    <div class="wims3d-kpis">
        <a href="<?= base_url('wims/warehouses') ?>" class="wims3d-kpi-card">
            <div class="wims3d-kpi-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-building"></i></div>
            <div>
                <div class="text-muted fs-8">Total Warehouses</div>
                <div class="fw-bolder fs-4 text-dark"><?= number_format((int) $kpis['warehouses']) ?></div>
            </div>
        </a>
        <a href="<?= base_url('wims/locations') ?>" class="wims3d-kpi-card">
            <div class="wims3d-kpi-icon bg-success bg-opacity-10 text-success"><i class="bi bi-grid-3x3-gap"></i></div>
            <div>
                <div class="text-muted fs-8">Total Racks</div>
                <div class="fw-bolder fs-4 text-dark"><?= number_format((int) $kpis['racks']) ?></div>
            </div>
        </a>
        <a href="<?= base_url('wims/inventory') ?>" class="wims3d-kpi-card">
            <div class="wims3d-kpi-icon bg-warning bg-opacity-10 text-warning"><i class="bi bi-box2-heart"></i></div>
            <div>
                <div class="text-muted fs-8">Total Stock Items</div>
                <div class="fw-bolder fs-4 text-dark"><?= number_format((float) $kpis['stock_qty'], 0) ?></div>
            </div>
        </a>
        <a href="<?= base_url('wims/safety/inspections') ?>" class="wims3d-kpi-card">
            <div class="wims3d-kpi-icon bg-danger bg-opacity-10 text-danger"><i class="bi bi-shield-exclamation"></i></div>
            <div>
                <div class="text-muted fs-8">Safety Alerts</div>
                <div class="fw-bolder fs-4 text-dark"><?= number_format((int) $kpis['safety']) ?></div>
            </div>
        </a>
        <a href="<?= base_url('wims/reports') ?>" class="wims3d-kpi-card">
            <div class="wims3d-kpi-icon bg-info bg-opacity-10 text-info"><i class="bi bi-pie-chart"></i></div>
            <div>
                <div class="text-muted fs-8">Occupancy</div>
                <div class="fw-bolder fs-4 text-dark"><?= number_format((float) $kpis['occ_pct'], 1) ?>%</div>
            </div>
        </a>
        <div class="wims3d-kpi-card flex-column align-items-start justify-content-center gap-1" style="cursor:default;">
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
<script src="https://cdn.jsdelivr.net/npm/three@0.149.0/build/three.min.js"></script>
<script>
const whId = <?= (int) $selectedWhId ?>;
const baseUrl = '<?= rtrim(base_url(), '/') ?>';
const sceneUrl = baseUrl + '/api/v1/warehouses/' + whId + '/scene';
const overlayBase = baseUrl + '/api/v1/warehouses/' + whId + '/scene/overlay';
const rackElevBase = baseUrl + '/api/v1/racks/';
const searchUrl = baseUrl + '/api/v1/search/locate';

let renderer, scene, camera, raycaster, mouse;
let sceneData = <?= json_encode($initialScene ?? null) ?>;
let overlayData = <?= json_encode(($initialOverlay['items'] ?? null) ?? new stdClass()) ?>;
let rackGroups = {};
let rackMetaMap = {};
let selectedRackId = null;
let selectionOutline = null;
let camTarget = new THREE.Vector3(16, 1.5, 11);
let camSpherical = { radius: 34, theta: 0.72, phi: 1.02 };
let isDragging = false, dragMode = 'orbit', prevMouse = { x: 0, y: 0 };

const STATUS_COLORS = {
    empty: 0x22c55e,
    occupied: 0x3b82f6,
    reserved: 0xf59e0b,
    blocked: 0xef4444,
    maintenance: 0xa855f7,
    normal: 0x22c55e,
    attention: 0xf59e0b,
    repair: 0xa855f7
};

function initThree() {
    const container = document.getElementById('wims3dContainer');
    try {
        renderer = new THREE.WebGLRenderer({ antialias: true, powerPreference: 'high-performance' });
    } catch (e) {
        document.getElementById('webglFallbackAlert').classList.remove('d-none');
        return false;
    }
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    renderer.setSize(container.clientWidth, container.clientHeight);
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;
    container.innerHTML = '';
    container.appendChild(renderer.domElement);

    scene = new THREE.Scene();
    scene.background = new THREE.Color(0xd5dfea);
    scene.fog = new THREE.Fog(0xd5dfea, 48, 125);

    camera = new THREE.PerspectiveCamera(45, container.clientWidth / container.clientHeight, 0.2, 240);
    raycaster = new THREE.Raycaster();
    mouse = new THREE.Vector2();

    // Lighting
    scene.add(new THREE.AmbientLight(0xffffff, 0.65));
    const hemi = new THREE.HemisphereLight(0xf8fafc, 0x94a3b8, 0.45);
    scene.add(hemi);

    const sun = new THREE.DirectionalLight(0xfffbeb, 0.9);
    sun.position.set(28, 38, 26);
    sun.castShadow = true;
    sun.shadow.mapSize.set(1024, 1024);
    sun.shadow.camera.near = 5;
    sun.shadow.camera.far = 110;
    sun.shadow.camera.left = -35;
    sun.shadow.camera.right = 35;
    sun.shadow.camera.top = 35;
    sun.shadow.camera.bottom = -35;
    scene.add(sun);

    const dom = renderer.domElement;
    dom.addEventListener('contextmenu', e => e.preventDefault());
    dom.addEventListener('mousedown', e => {
        isDragging = true;
        dragMode = (e.button === 2 || e.shiftKey) ? 'pan' : 'orbit';
        prevMouse = { x: e.clientX, y: e.clientY };
    });
    window.addEventListener('mouseup', () => { isDragging = false; });
    window.addEventListener('mousemove', e => {
        if (!isDragging) return;
        const dx = e.clientX - prevMouse.x;
        const dy = e.clientY - prevMouse.y;
        prevMouse = { x: e.clientX, y: e.clientY };
        if (dragMode === 'orbit') {
            camSpherical.theta -= dx * 0.0075;
            camSpherical.phi = Math.max(0.18, Math.min(1.48, camSpherical.phi - dy * 0.0075));
        } else {
            const forward = new THREE.Vector3().subVectors(camTarget, camera.position).setY(0).normalize();
            const right = new THREE.Vector3().crossVectors(forward, new THREE.Vector3(0, 1, 0)).normalize();
            camTarget.addScaledVector(right, -dx * 0.045);
            camTarget.addScaledVector(forward, dy * 0.045);
        }
        updateCameraPosition();
    });
    dom.addEventListener('wheel', e => {
        e.preventDefault();
        camSpherical.radius = Math.max(8, Math.min(95, camSpherical.radius + e.deltaY * 0.03));
        updateCameraPosition();
    }, { passive: false });

    let downPos = { x: 0, y: 0 };
    dom.addEventListener('mousedown', e => { downPos = { x: e.clientX, y: e.clientY }; });
    dom.addEventListener('click', e => {
        if (Math.hypot(e.clientX - downPos.x, e.clientY - downPos.y) > 5) return;
        const rect = dom.getBoundingClientRect();
        mouse.x = ((e.clientX - rect.left) / rect.width) * 2 - 1;
        mouse.y = -((e.clientY - rect.top) / rect.height) * 2 + 1;
        raycaster.setFromCamera(mouse, camera);
        const hits = raycaster.intersectObjects(Object.values(rackGroups), true);
        if (hits.length > 0) {
            let obj = hits[0].object;
            while (obj && !obj.userData.rackId) obj = obj.parent;
            if (obj && obj.userData.rackId) {
                selectRack(obj.userData.rackId);
            }
        }
    });

    window.addEventListener('resize', () => {
        if (!renderer || !camera) return;
        camera.aspect = container.clientWidth / container.clientHeight;
        camera.updateProjectionMatrix();
        renderer.setSize(container.clientWidth, container.clientHeight);
    });

    animate();
    return true;
}

function updateCameraPosition() {
    if (!camera) return;
    const { radius, theta, phi } = camSpherical;
    camera.position.set(
        camTarget.x + radius * Math.sin(phi) * Math.sin(theta),
        camTarget.y + radius * Math.cos(phi),
        camTarget.z + radius * Math.sin(phi) * Math.cos(theta)
    );
    camera.lookAt(camTarget);
    updateCalloutPosition();
}

function zoomCamera(factor) {
    camSpherical.radius = Math.max(8, Math.min(95, camSpherical.radius * factor));
    updateCameraPosition();
}

function setCameraPreset(preset) {
    const sel = document.getElementById('preset3dSelect');
    if (sel && sel.value !== preset) sel.value = preset;
    const dims = (sceneData && sceneData.dimensions) ? sceneData.dimensions : { length_m: 40, width_m: 26, height_m: 10 };
    const cx = (parseFloat(dims.length_m) || 40) / 2;
    const cz = (parseFloat(dims.width_m) || 26) / 2;
    camTarget.set(cx, 1.5, cz);
    const maxSpan = Math.max(cx, cz, 14);
    if (preset === 'top') camSpherical = { radius: maxSpan * 2.1, theta: 0.01, phi: 0.14 };
    else if (preset === 'front') camSpherical = { radius: maxSpan * 1.9, theta: 0.0, phi: 1.32 };
    else if (preset === 'side') camSpherical = { radius: maxSpan * 1.9, theta: Math.PI / 2, phi: 1.32 };
    else camSpherical = { radius: maxSpan * 1.85, theta: 0.72, phi: 1.02 };
    updateCameraPosition();
}

function makeRackLabelSprite(text) {
    const canvas = document.createElement('canvas');
    canvas.width = 192;
    canvas.height = 64;
    const ctx = canvas.getContext('2d');
    ctx.fillStyle = '#1d4ed8';
    ctx.beginPath();
    ctx.roundRect(12, 8, 168, 44, 10);
    ctx.fill();
    ctx.strokeStyle = '#93c5fd';
    ctx.lineWidth = 3;
    ctx.stroke();
    ctx.fillStyle = '#ffffff';
    ctx.font = 'bold 26px system-ui, -apple-system, sans-serif';
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillText(text, 96, 31);
    const tex = new THREE.CanvasTexture(canvas);
    const mat = new THREE.SpriteMaterial({ map: tex, transparent: true });
    const sp = new THREE.Sprite(mat);
    sp.scale.set(1.9, 0.64, 1);
    return sp;
}

function buildEnvironment(L, W, H) {
    // Concrete floor
    const floorMat = new THREE.MeshStandardMaterial({ color: 0x9aa5b1, roughness: 0.85, metalness: 0.05 });
    const floor = new THREE.Mesh(new THREE.PlaneGeometry(L + 8, W + 8), floorMat);
    floor.rotation.x = -Math.PI / 2;
    floor.position.set(L / 2, 0, W / 2);
    floor.receiveShadow = true;
    scene.add(floor);

    const grid = new THREE.GridHelper(Math.max(L, W) + 4, Math.round((Math.max(L, W) + 4) / 2), 0x64748b, 0x7c8a9b);
    grid.position.set(L / 2, 0.01, W / 2);
    scene.add(grid);

    // Yellow safety perimeter aisle lines
    const lineMat = new THREE.MeshBasicMaterial({ color: 0xfacc15 });
    const borderH = 0.02;
    const strips = [
        [L - 2, 0.12, L / 2, 1.5],
        [L - 2, 0.12, L / 2, W - 1.5],
        [0.12, W - 3, 1.5, W / 2],
        [0.12, W - 3, L - 1.5, W / 2],
        [L - 4, 0.1, L / 2, W * 0.48]
    ];
    strips.forEach(([sx, sz, px, pz]) => {
        const m = new THREE.Mesh(new THREE.PlaneGeometry(sx, sz), lineMat);
        m.rotation.x = -Math.PI / 2;
        m.position.set(px, borderH, pz);
        scene.add(m);
    });

    // Back & Side Walls + Steel Columns + Roof Trusses
    const wallMat = new THREE.MeshStandardMaterial({ color: 0xcbd5e1, roughness: 0.9, side: THREE.DoubleSide });
    const backWall = new THREE.Mesh(new THREE.PlaneGeometry(L, H), wallMat);
    backWall.position.set(L / 2, H / 2, 0);
    scene.add(backWall);

    const leftWall = new THREE.Mesh(new THREE.PlaneGeometry(W, H), wallMat);
    leftWall.rotation.y = Math.PI / 2;
    leftWall.position.set(0, H / 2, W / 2);
    scene.add(leftWall);

    const steelMat = new THREE.MeshStandardMaterial({ color: 0x64748b, metalness: 0.35, roughness: 0.65 });
    for (let x = 0; x <= L; x += 10) {
        const col = new THREE.Mesh(new THREE.BoxGeometry(0.24, H, 0.24), steelMat);
        col.position.set(x, H / 2, 0.14);
        scene.add(col);
    }

    // Loading Dock Door + Delivery Truck + Bollards on Left Wall
    const dockDoor = new THREE.Mesh(
        new THREE.BoxGeometry(0.18, 4.2, 4.6),
        new THREE.MeshStandardMaterial({ color: 0xf8fafc, roughness: 0.6 })
    );
    dockDoor.position.set(0.1, 2.1, W * 0.65);
    scene.add(dockDoor);

    const truckGrp = new THREE.Group();
    const cab = new THREE.Mesh(new THREE.BoxGeometry(2.2, 2.6, 2.3), new THREE.MeshStandardMaterial({ color: 0xf1f5f9 }));
    cab.position.set(2.3, 1.35, 0);
    cab.castShadow = true;
    truckGrp.add(cab);
    const windshield = new THREE.Mesh(new THREE.BoxGeometry(0.1, 0.9, 1.9), new THREE.MeshStandardMaterial({ color: 0x1e293b }));
    windshield.position.set(3.41, 1.9, 0);
    truckGrp.add(windshield);
    const trailer = new THREE.Mesh(new THREE.BoxGeometry(3.2, 3.1, 2.4), new THREE.MeshStandardMaterial({ color: 0xe2e8f0 }));
    trailer.position.set(-0.5, 1.65, 0);
    trailer.castShadow = true;
    truckGrp.add(trailer);
    truckGrp.position.set(1.8, 0, W * 0.65);
    scene.add(truckGrp);

    const bollardMat = new THREE.MeshStandardMaterial({ color: 0xfacc15 });
    [W * 0.65 - 2.6, W * 0.65 + 2.6].forEach(bz => {
        const bol = new THREE.Mesh(new THREE.CylinderGeometry(0.12, 0.12, 1.1, 12), bollardMat);
        bol.position.set(0.6, 0.55, bz);
        scene.add(bol);
    });

    // Yellow Forklift carrying a pallet in main aisle
    const forkGrp = new THREE.Group();
    const body = new THREE.Mesh(new THREE.BoxGeometry(1.7, 1.0, 1.15), new THREE.MeshStandardMaterial({ color: 0xf59e0b, roughness: 0.4 }));
    body.position.set(0, 0.65, 0);
    body.castShadow = true;
    forkGrp.add(body);
    const mast = new THREE.Mesh(new THREE.BoxGeometry(0.18, 2.5, 0.95), new THREE.MeshStandardMaterial({ color: 0x1e293b }));
    mast.position.set(0.95, 1.25, 0);
    forkGrp.add(mast);
    const cabRoof = new THREE.Mesh(new THREE.BoxGeometry(1.1, 1.1, 0.95), new THREE.MeshStandardMaterial({ color: 0x1e293b, wireframe: true }));
    cabRoof.position.set(-0.1, 1.65, 0);
    forkGrp.add(cabRoof);
    const forkPallet = new THREE.Mesh(new THREE.BoxGeometry(1.0, 0.14, 0.95), new THREE.MeshStandardMaterial({ color: 0xb45309 }));
    forkPallet.position.set(1.55, 0.35, 0);
    forkGrp.add(forkPallet);
    const forkBox = new THREE.Mesh(new THREE.BoxGeometry(0.88, 0.78, 0.85), new THREE.MeshStandardMaterial({ color: 0xd4a373 }));
    forkBox.position.set(1.55, 0.82, 0);
    forkBox.castShadow = true;
    forkGrp.add(forkBox);
    forkGrp.position.set(Math.min(L * 0.35, 12), 0, Math.min(W * 0.56, 14));
    forkGrp.rotation.y = -0.35;
    scene.add(forkGrp);
}

function buildWarehouseScene(data) {
    if (!scene) return;
    while (scene.children.length > 0) scene.remove(scene.children[0]);
    rackGroups = {};
    rackMetaMap = {};
    selectionOutline = null;

    // Re-add lights
    scene.add(new THREE.AmbientLight(0xffffff, 0.65));
    scene.add(new THREE.HemisphereLight(0xf8fafc, 0x94a3b8, 0.45));
    const sun = new THREE.DirectionalLight(0xfffbeb, 0.9);
    sun.position.set(28, 38, 26);
    sun.castShadow = true;
    scene.add(sun);

    const dims = (data && data.dimensions) ? data.dimensions : { length_m: 40, width_m: 26, height_m: 10 };
    const L = parseFloat(dims.length_m) || 40;
    const W = parseFloat(dims.width_m) || 26;
    const H = parseFloat(dims.height_m) || 10;

    buildEnvironment(L, W, H);

    const objectsRaw = (data && data.objects) ? data.objects : [];
    const objects = Array.isArray(objectsRaw) ? objectsRaw : Object.values(objectsRaw);
    const racksRaw = (data && data.racks) ? data.racks : [];
    const racks = Array.isArray(racksRaw) ? racksRaw : Object.values(racksRaw);
    const rackById = {};
    racks.forEach(r => { rackById[r.id] = r; });

    const objByRackId = {};
    objects.forEach(o => {
        if (o.object_type === 'rack' && o.ref_id) objByRackId[o.ref_id] = o;
    });

    const uprightMat = new THREE.MeshStandardMaterial({ color: 0x1d4ed8, roughness: 0.45, metalness: 0.35 });
    const beamMat = new THREE.MeshStandardMaterial({ color: 0xf97316, roughness: 0.5 });
    const palletMat = new THREE.MeshStandardMaterial({ color: 0xb45309, roughness: 0.85 });
    const boxMat = new THREE.MeshStandardMaterial({ color: 0xd4a373, roughness: 0.75 });

    racks.forEach((rack, idx) => {
        const obj = objByRackId[rack.id];
        const w = obj ? (parseFloat(obj.width) || 3.4) : 3.4;
        const h = obj ? (parseFloat(obj.height) || 4.8) : 4.8;
        const d = obj ? (parseFloat(obj.depth) || 1.3) : 1.3;
        const px = obj ? parseFloat(obj.x) : (8 + (idx % 4) * 5.2);
        const pz = obj ? parseFloat(obj.z) : (5 + Math.floor(idx / 4) * 4.2);
        const rotY = obj ? (parseFloat(obj.rotation) || 0) * Math.PI / 180 : 0;

        const grp = new THREE.Group();
        grp.position.set(px + w / 2, 0, pz + d / 2);
        grp.rotation.y = rotY;
        grp.userData.rackId = rack.id;

        const levels = Math.max(2, parseInt(rack.levels_count || 4, 10));
        const bays = Math.max(1, parseInt(rack.bays_count || 2, 10));
        const levelH = h / levels;
        const bayW = w / bays;

        // Uprights (blue steel)
        for (let b = 0; b <= bays; b++) {
            const ux = -w / 2 + b * bayW;
            [-d / 2 + 0.05, d / 2 - 0.05].forEach(uz => {
                const post = new THREE.Mesh(new THREE.BoxGeometry(0.09, h, 0.09), uprightMat);
                post.position.set(ux, h / 2, uz);
                post.castShadow = true;
                grp.add(post);
            });
        }

        // Horizontal beams (orange steel) + pallets & boxes for occupied positions
        const positions = rack.positions || [];
        const ov = overlayData[rack.id] || {};
        const statusColorHex = STATUS_COLORS[ov.status] || (positions.some(p => parseFloat(p.qty_sum || 0) > 0) ? STATUS_COLORS.occupied : STATUS_COLORS.empty);

        for (let lv = 0; lv < levels; lv++) {
            const ly = lv * levelH + 0.18;
            [-d / 2 + 0.05, d / 2 - 0.05].forEach(bz => {
                const beam = new THREE.Mesh(new THREE.BoxGeometry(w, 0.09, 0.07), beamMat);
                beam.position.set(0, ly, bz);
                grp.add(beam);
            });
        }

        // Place pallets/cartons on positions that have stock
        let occupiedCount = 0;
        positions.forEach((pos, pIdx) => {
            const qty = parseFloat(pos.qty_sum || 0);
            if (qty <= 0) return;
            occupiedCount++;
            const bayIdx = pIdx % bays;
            const lvIdx = Math.min(levels - 1, Math.floor(pIdx / bays) % levels);
            const cx = -w / 2 + (bayIdx + 0.5) * bayW;
            const cy = lvIdx * levelH + 0.25;
            const pW = Math.min(bayW * 0.78, 1.15);
            const pD = d * 0.78;

            const pallet = new THREE.Mesh(new THREE.BoxGeometry(pW, 0.12, pD), palletMat);
            pallet.position.set(cx, cy + 0.06, 0);
            grp.add(pallet);

            const boxH = Math.min(levelH * 0.62, 0.72);
            const carton = new THREE.Mesh(new THREE.BoxGeometry(pW * 0.9, boxH, pD * 0.88), boxMat);
            carton.position.set(cx, cy + 0.12 + boxH / 2, 0);
            carton.castShadow = true;
            grp.add(carton);
        });

        // Status indicator bar at top front beam
        const statusBar = new THREE.Mesh(
            new THREE.BoxGeometry(w * 0.92, 0.08, 0.08),
            new THREE.MeshBasicMaterial({ color: statusColorHex })
        );
        statusBar.position.set(0, h + 0.06, d / 2);
        grp.add(statusBar);

        // Floating Rack Label Sprite
        const label = makeRackLabelSprite(rack.rack_code || ('R-' + rack.id));
        label.position.set(0, h + 0.65, 0);
        grp.add(label);

        scene.add(grp);
        rackGroups[rack.id] = grp;
        rackMetaMap[rack.id] = {
            rack,
            width: w,
            height: h,
            depth: d,
            totalPos: positions.length,
            occupiedPos: occupiedCount
        };
    });

    setCameraPreset(document.getElementById('preset3dSelect').value || 'iso');

    // Only open details when a user explicitly clicks or searches a rack
    if (selectedRackId && rackGroups[selectedRackId]) {
        selectRack(selectedRackId);
    } else {
        clearRackSelection();
    }
}

function updateCalloutPosition() {
    const callout = document.getElementById('wims3dCallout');
    if (!selectedRackId || !rackGroups[selectedRackId] || !camera || !renderer) {
        callout.style.display = 'none';
        return;
    }
    const grp = rackGroups[selectedRackId];
    const meta = rackMetaMap[selectedRackId];
    const worldPos = new THREE.Vector3(grp.position.x, (meta ? meta.height : 4.5) + 0.4, grp.position.z);
    worldPos.project(camera);
    if (worldPos.z > 1) {
        callout.style.display = 'none';
        return;
    }
    const container = document.getElementById('wims3dContainer');
    const panelOpen = document.getElementById('rack3dPanel')?.classList.contains('is-open');
    const maxRight = Math.max(120, container.clientWidth - (panelOpen ? 380 : 95));
    const sx = Math.max(95, Math.min(maxRight, (worldPos.x * 0.5 + 0.5) * container.clientWidth));
    const sy = Math.max(65, Math.min(container.clientHeight - 60, (-worldPos.y * 0.5 + 0.5) * container.clientHeight));
    callout.style.left = sx + 'px';
    callout.style.top = sy + 'px';
    callout.style.display = 'block';
}

function clearRackSelection() {
    selectedRackId = null;
    if (selectionOutline && scene) {
        scene.remove(selectionOutline);
        selectionOutline = null;
    }
    document.getElementById('wims3dCallout').style.display = 'none';
    const panelEl = document.getElementById('rack3dPanel');
    if (panelEl) panelEl.classList.remove('is-open');
}

async function selectRack(rackId) {
    selectedRackId = rackId;
    const grp = rackGroups[rackId];
    const meta = rackMetaMap[rackId];

    if (selectionOutline && scene) {
        scene.remove(selectionOutline);
        selectionOutline = null;
    }
    if (grp && meta) {
        const boxGeo = new THREE.BoxGeometry(meta.width + 0.25, meta.height + 0.25, meta.depth + 0.25);
        const edges = new THREE.EdgesGeometry(boxGeo);
        selectionOutline = new THREE.LineSegments(edges, new THREE.LineBasicMaterial({ color: 0x06b6d4, linewidth: 2 }));
        selectionOutline.position.set(grp.position.x, meta.height / 2, grp.position.z);
        selectionOutline.rotation.y = grp.rotation.y;
        scene.add(selectionOutline);
    }

    const panelEl = document.getElementById('rack3dPanel');
    if (panelEl) panelEl.classList.add('is-open');
    const panel = document.getElementById('rack3dDetailBody');
    panel.innerHTML = '<div class="text-muted text-center py-4">Loading rack details...</div>';

    try {
        const res = await fetch(rackElevBase + rackId + '/elevation');
        const rJson = await res.json();
        const json = rJson.data || rJson;
        const r = json.rack || {};
        const positions = json.positions || [];

        const totalPos = positions.length;
        const occPos = positions.filter(p => parseFloat(p.qty_sum || 0) > 0).length;
        const occPct = totalPos > 0 ? Math.round((occPos / totalPos) * 100) : 0;

        document.getElementById('calloutTitle').textContent = 'Rack ' + (r.rack_code || rackId);
        document.getElementById('calloutSub').textContent = 'Occupancy: ' + occPct + '% (' + occPos + '/' + totalPos + ' pos)';
        updateCalloutPosition();

        // Find first occupied item for Current Stock summary
        let firstItem = null;
        let firstPos = null;
        for (const p of positions) {
            if (p.items && p.items.length > 0) {
                firstItem = p.items[0];
                firstPos = p;
                break;
            }
        }

        const rDash = 2 * Math.PI * 26;
        const rOffset = rDash * (1 - occPct / 100);

        let html = `
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-3 bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center" style="width:54px;height:54px;font-size:24px;">
                    <i class="bi bi-grid-3x3-gap-fill"></i>
                </div>
                <div>
                    <div class="fw-bolder fs-5 text-dark">Rack ${escapeHtml(r.rack_code || String(rackId))}</div>
                    <div class="text-muted fs-8">${escapeHtml(r.rack_type_name || 'Selective Rack')} &middot; <span class="badge badge-light-primary">${escapeHtml(r.inspection_status || 'valid')}</span></div>
                </div>
            </div>

            <div class="border-top border-bottom py-2">
                <div class="wims3d-kv"><span class="k">Zone</span><span class="v">${escapeHtml(r.zone_name || 'Main Zone')}</span></div>
                <div class="wims3d-kv"><span class="k">Aisle</span><span class="v">${escapeHtml(r.aisle_name || 'Aisle 1')}</span></div>
                <div class="wims3d-kv"><span class="k">Levels / Bays</span><span class="v">${r.levels_count || 0} Levels &middot; ${r.bays_count || 0} Bays</span></div>
                <div class="wims3d-kv"><span class="k">Max Load</span><span class="v">${r.max_load_kg || 0} kg</span></div>
            </div>

            <div class="wims3d-occ-card">
                <svg width="64" height="64" viewBox="0 0 64 64">
                    <circle cx="32" cy="32" r="26" fill="none" stroke="#e2e8f0" stroke-width="7"/>
                    <circle cx="32" cy="32" r="26" fill="none" stroke="#10b981" stroke-width="7"
                        stroke-dasharray="${rDash.toFixed(1)}" stroke-dashoffset="${rOffset.toFixed(1)}"
                        stroke-linecap="round" transform="rotate(-90 32 32)"/>
                    <text x="32" y="36" text-anchor="middle" font-size="13" font-weight="800" fill="#0f172a">${occPct}%</text>
                </svg>
                <div class="flex-grow-1">
                    <div class="text-muted fs-8">Occupancy</div>
                    <div class="fw-bolder fs-4 text-dark">${occPct}%</div>
                    <div class="progress h-6px mt-1">
                        <div class="progress-bar bg-success" style="width:${occPct}%"></div>
                    </div>
                </div>
            </div>

            <div class="wims3d-stock-card" id="selectedPosStockCard">
                <div class="fw-bold fs-7 text-dark mb-2"><i class="bi bi-box-seam text-warning me-1"></i> Current Stock</div>
                ${firstItem ? `
                    <div class="wims3d-kv"><span class="k">Location</span><span class="v">${escapeHtml(firstPos.location_code || '')}</span></div>
                    <div class="wims3d-kv"><span class="k">SKU</span><span class="v">${escapeHtml(firstItem.sku || '-')}</span></div>
                    <div class="wims3d-kv"><span class="k">Product</span><span class="v">${escapeHtml(firstItem.product_name || '-')}</span></div>
                    <div class="wims3d-kv"><span class="k">Qty</span><span class="v">${parseFloat(firstItem.qty_on_hand || 0)}</span></div>
                    <div class="wims3d-kv"><span class="k">Weight</span><span class="v">${parseFloat(firstPos.used_weight_kg || 0).toFixed(1)} kg</span></div>
                    <div class="wims3d-kv"><span class="k">Expiry</span><span class="v">${escapeHtml(firstItem.expiry_date || 'N/A')} <span class="badge bg-success ms-1">OK</span></span></div>
                ` : '<div class="text-muted fs-8">No active stock stored in this rack.</div>'}
            </div>

            <div>
                <div class="fw-bold fs-8 text-muted mb-2">POSITIONS (${positions.length})</div>
                <div class="d-flex flex-column gap-1" style="max-height:130px;overflow-y:auto;">
                    ${positions.map(p => {
                        const q = parseFloat(p.qty_sum || 0);
                        return `<button type="button" class="wims3d-pos-btn" onclick='showPosInPanel(${JSON.stringify(p).replace(/'/g, "&#39;")})'>
                            <span class="fw-semibold">${escapeHtml(p.location_code || ('P-' + p.id))}</span>
                            <span class="badge ${q > 0 ? 'bg-primary' : 'bg-light text-dark'}">${q > 0 ? q + ' qty' : 'Empty'}</span>
                        </button>`;
                    }).join('')}
                </div>
            </div>

            <div class="mt-auto pt-1 d-flex gap-2">
                <a href="${baseUrl}/wims/locations?search=${encodeURIComponent(r.rack_code || '')}" class="btn btn-primary w-100 fw-semibold">
                    <i class="bi bi-qr-code-scan me-1"></i> Scan QR / Positions
                </a>
            </div>
        `;
        panel.innerHTML = html;
    } catch (err) {
        panel.innerHTML = '<div class="alert alert-danger">Failed to load rack details.</div>';
    }
}

function showPosInPanel(p) {
    const card = document.getElementById('selectedPosStockCard');
    if (!card) return;
    const item = (p.items && p.items.length > 0) ? p.items[0] : null;
    card.innerHTML = `
        <div class="fw-bold fs-7 text-dark mb-2"><i class="bi bi-geo-alt text-primary me-1"></i> Position ${escapeHtml(p.location_code || '')}</div>
        ${item ? `
            <div class="wims3d-kv"><span class="k">SKU</span><span class="v">${escapeHtml(item.sku || '-')}</span></div>
            <div class="wims3d-kv"><span class="k">Product</span><span class="v">${escapeHtml(item.product_name || '-')}</span></div>
            <div class="wims3d-kv"><span class="k">Qty</span><span class="v">${parseFloat(item.qty_on_hand || 0)}</span></div>
            <div class="wims3d-kv"><span class="k">Weight</span><span class="v">${parseFloat(p.used_weight_kg || 0).toFixed(1)} kg</span></div>
            <div class="wims3d-kv"><span class="k">Occupancy</span><span class="v">${p.occupancy_pct || 0}%</span></div>
        ` : `<div class="text-muted fs-8">Empty position &middot; Status: ${escapeHtml(p.occupancy_status || 'available')}</div>`}
    `;
}

function escapeHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
}

function animate() {
    requestAnimationFrame(animate);
    if (renderer && scene && camera) {
        renderer.render(scene, camera);
    }
}

async function load3dScene(forceRefresh = false) {
    const layer = document.getElementById('layer3dSelect').value;
    if (!forceRefresh && sceneData && layer === 'occupancy') {
        buildWarehouseScene(sceneData);
        return;
    }
    const [sRes, oRes] = await Promise.all([
        fetch(sceneUrl),
        fetch(overlayBase + '?layer=' + encodeURIComponent(layer))
    ]);
    const [sJson, oJson] = await Promise.all([
        sRes.json(),
        oRes.json()
    ]);
    sceneData = sJson.data || sJson;
    const oPayload = oJson.data || oJson;
    overlayData = oPayload.items || {};
    buildWarehouseScene(sceneData);
}

function toggle3dFullscreen() {
    const el = document.getElementById('wims3dStage');
    if (!document.fullscreenElement) el.requestFullscreen?.();
    else document.exitFullscreen?.();
}

async function runFlyToSearch() {
    const q = document.getElementById('search3dInput').value.trim();
    if (!q) return;
    const res = await fetch(searchUrl + '?q=' + encodeURIComponent(q));
    const sData = await res.json();
    const data = sData.data || sData;
    const first = (data.results || [])[0];
    if (first && first.rack_id && rackGroups[first.rack_id]) {
        const grp = rackGroups[first.rack_id];
        camTarget.set(grp.position.x, 2, grp.position.z);
        camSpherical.radius = 16;
        updateCameraPosition();
        selectRack(first.rack_id);
    }
}

document.getElementById('layer3dSelect').addEventListener('change', () => load3dScene(true));
document.getElementById('search3dBtn').addEventListener('click', runFlyToSearch);
document.getElementById('search3dInput').addEventListener('keydown', e => {
    if (e.key === 'Enter') runFlyToSearch();
});

document.addEventListener('DOMContentLoaded', () => {
    if (initThree()) load3dScene();
});
</script>
<?= $this->endSection() ?>
