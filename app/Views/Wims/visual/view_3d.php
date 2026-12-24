<?= $this->extend('Wims/layout') ?>

<?= $this->section('breadcrumb_title_li') ?>
<li class="breadcrumb-item text-muted">Visual Warehouse</li>
<li class="breadcrumb-item text-dark">3D Digital Twin</li>
<?= $this->endSection() ?>

<?= $this->section('main_body') ?>
<?php
$kpis = $kpis ?? [
    'warehouses'    => count($warehouses ?? []),
    'zones'         => 0,
    'racks'         => 0,
    'bays'          => 0,
    'positions'     => 0,
    'occupied_pos'  => 0,
    'available_pos' => 0,
    'reserved_pos'  => 0,
    'blocked_pos'   => 0,
    'stock_qty'     => 0,
    'safety'        => 0,
    'maint_alerts'  => 0,
    'occ_pct'       => 0,
];
?>
<style>
.wims3d-shell { display: flex; flex-direction: column; gap: 10px; }
.wims3d-topbar {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 8px 12px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
}
.wims3d-toggle-group { display: inline-flex; background: #f1f5f9; padding: 3px; border-radius: 9px; gap: 3px; }
.wims3d-toggle-btn {
    display: inline-flex; align-items: center; gap: 5px; padding: 5px 12px;
    border-radius: 7px; font-size: 12.5px; font-weight: 600; text-decoration: none;
    color: #475569; transition: all .15s ease;
}
.wims3d-toggle-btn.active { background: #1d6feb; color: #ffffff; box-shadow: 0 2px 6px rgba(29,111,235,0.28); }
.wims3d-toggle-btn:not(.active):hover { color: #0f172a; background: #e2e8f0; }
.wims3d-icon-btn {
    width: 32px; height: 32px; border-radius: 8px; border: 1px solid #e2e8f0;
    background: #ffffff; color: #334155; display: inline-flex; align-items: center;
    justify-content: center; cursor: pointer; font-size: 13.5px; transition: all .15s ease;
}
.wims3d-icon-btn:hover { background: #f1f5f9; border-color: #cbd5e1; color: #0f172a; }
.wims3d-live-pill {
    display: inline-flex; align-items: center; gap: 6px; padding: 5px 11px;
    border-radius: 999px; background: #ecfdf5; border: 1px solid #a7f3d0;
    color: #047857; font-size: 12px; font-weight: 700;
}
.wims3d-live-dot { width: 8px; height: 8px; border-radius: 50%; background: #10b981; box-shadow: 0 0 0 3px rgba(16,185,129,0.2); }
.wims3d-search-wrap { position: relative; width: 225px; }
.wims3d-search-results {
    position: absolute; top: 100%; left: 0; right: 0; margin-top: 4px; z-index: 30;
    background: #ffffff; border: 1px solid #cbd5e1; border-radius: 10px;
    box-shadow: 0 12px 28px rgba(15,23,42,0.16); max-height: 260px; overflow-y: auto; display: none;
}
.wims3d-search-item {
    display: block; width: 100%; text-align: left; border: 0; background: transparent;
    padding: 8px 11px; font-size: 12px; border-bottom: 1px solid #f1f5f9; cursor: pointer;
}
.wims3d-search-item:hover { background: #eff6ff; }
.wims3d-search-item:last-child { border-bottom: 0; }

/* Full-width unobstructed 3D viewport */
.wims3d-stage {
    position: relative; width: 100%; height: calc(100vh - 245px); min-height: 580px;
    border-radius: 16px; overflow: hidden;
    background: linear-gradient(180deg, #dbe4ee 0%, #c8d4e3 100%);
    border: 1px solid #cbd5e1; box-shadow: 0 8px 24px rgba(15,23,42,0.08);
}
#wims3dContainer { width: 100%; height: 100%; display: block; cursor: grab; }
#wims3dContainer:active { cursor: grabbing; }

/* Collapsible dark glass legend (top-left) */
.wims3d-legend {
    position: absolute; top: 14px; left: 14px; z-index: 5;
    background: rgba(15, 23, 42, 0.85); backdrop-filter: blur(8px);
    border: 1px solid rgba(255,255,255,0.12); border-radius: 12px;
    padding: 8px 12px; color: #f8fafc; font-size: 11.5px; min-width: 142px;
}
.wims3d-legend-toggle {
    display: flex; align-items: center; justify-content: space-between; width: 100%;
    border: 0; background: transparent; color: #f8fafc; font-weight: 700; font-size: 11.5px;
    padding: 0; cursor: pointer; gap: 10px;
}
.wims3d-legend-list { display: flex; flex-direction: column; gap: 5px; margin-top: 7px; }
.wims3d-legend.collapsed .wims3d-legend-list { display: none; }
.wims3d-legend-item { display: flex; align-items: center; gap: 8px; font-weight: 500; }
.wims3d-dot { width: 10px; height: 10px; border-radius: 50%; flex-shrink: 0; }

.wims3d-callout {
    position: absolute; z-index: 6; pointer-events: none; transform: translate(-50%, -115%);
    background: rgba(15, 35, 66, 0.94); border: 1px solid #38bdf8; border-radius: 10px;
    padding: 6px 11px; color: #ffffff; font-size: 11.5px; white-space: nowrap;
    box-shadow: 0 8px 20px rgba(2,132,199,0.35); display: none;
}
.wims3d-callout-badge {
    display: inline-flex; align-items: center; justify-content: center; width: 16px; height: 16px;
    border-radius: 50%; background: #10b981; color: #fff; font-size: 10px; margin-right: 5px;
}
.wims3d-gizmo {
    position: absolute; left: 14px; bottom: 14px; z-index: 5; width: 74px; height: 74px;
    border-radius: 12px; background: rgba(15,23,42,0.74); backdrop-filter: blur(6px);
    border: 1px solid rgba(255,255,255,0.14); display: flex; align-items: center;
    justify-content: center; pointer-events: none;
}
.wims3d-hint {
    position: absolute; left: 98px; bottom: 14px; z-index: 5;
    background: rgba(15,23,42,0.74); color: #e2e8f0; font-size: 11px;
    padding: 5px 10px; border-radius: 8px; pointer-events: none;
}

/* Floating In-Viewport Rack Details Drawer (shown strictly on click/search) */
.wims3d-panel {
    position: absolute; top: 14px; right: 14px; bottom: 48px; width: 390px;
    max-width: calc(100% - 28px); z-index: 9;
    background: rgba(255, 255, 255, 0.98); backdrop-filter: blur(12px);
    border: 1px solid #cbd5e1; border-radius: 14px; overflow: hidden;
    display: none; flex-direction: column;
    box-shadow: 0 20px 44px rgba(15,23,42,0.26);
}
.wims3d-panel.is-open { display: flex; }
.wims3d-panel-header {
    background: linear-gradient(135deg, #0f294a 0%, #163b6b 100%);
    color: #ffffff; padding: 12px 15px; display: flex; align-items: center; justify-content: space-between;
}
.wims3d-tabs {
    display: flex; gap: 2px; overflow-x: auto; background: #f1f5f9;
    padding: 5px 8px; border-bottom: 1px solid #e2e8f0; flex-shrink: 0;
}
.wims3d-tab-btn {
    border: 0; background: transparent; color: #475569; font-size: 11.5px; font-weight: 600;
    padding: 5px 9px; border-radius: 7px; white-space: nowrap; cursor: pointer;
}
.wims3d-tab-btn.active { background: #1d6feb; color: #ffffff; }
.wims3d-tab-btn:not(.active):hover { background: #e2e8f0; color: #0f172a; }
.wims3d-panel-body {
    padding: 13px 14px; overflow-y: auto; flex: 1; display: flex; flex-direction: column; gap: 11px;
}
.wims3d-panel-footer {
    border-top: 1px solid #e2e8f0; padding: 9px 12px; background: #f8fafc;
    display: flex; flex-wrap: wrap; gap: 6px;
}
.wims3d-occ-card {
    background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 11px;
    padding: 10px 12px; display: flex; align-items: center; gap: 12px;
}
.wims3d-kv { display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; font-size: 12px; padding: 3px 0; }
.wims3d-kv .k { color: #64748b; flex-shrink: 0; }
.wims3d-kv .v { color: #0f172a; font-weight: 600; text-align: right; word-break: break-word; overflow-wrap: anywhere; }
.wims3d-elev-level { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 9px; padding: 7px; margin-bottom: 7px; }
.wims3d-elev-grid { display: grid; gap: 5px; }
.wims3d-pos-cell {
    border: 1px solid #cbd5e1; background: #ffffff; border-radius: 6px;
    padding: 5px 6px; font-size: 10.5px; text-align: left; cursor: pointer;
}
.wims3d-pos-cell:hover, .wims3d-pos-cell.active { border-color: #1d6feb; box-shadow: 0 0 0 2px rgba(29,111,235,0.18); }
.wims3d-pos-cell.occupied { background: #eff6ff; border-color: #60a5fa; }
.wims3d-pos-cell.reserved { background: #fff7ed; border-color: #fb923c; }
.wims3d-pos-cell.blocked { background: #fef2f2; border-color: #f87171; }

/* Compact 12-KPI strip */
.wims3d-kpi-strip {
    display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 8px;
}
@media (max-width: 1299px) { .wims3d-kpi-strip { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
@media (max-width: 767px) { .wims3d-kpi-strip { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
.wims3d-kpi-chip {
    background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px;
    padding: 7px 11px; display: flex; align-items: center; justify-content: space-between;
    text-decoration: none; color: inherit; transition: border-color .12s ease, transform .12s ease;
}
.wims3d-kpi-chip:hover { border-color: #3b82f6; transform: translateY(-1px); }
.wims3d-kpi-chip .lbl { font-size: 11px; color: #64748b; font-weight: 600; }
.wims3d-kpi-chip .val { font-size: 15px; font-weight: 800; color: #0f172a; }
.wims3d-left-drawer {
    position: absolute; top: 14px; left: 14px; bottom: 96px; width: 245px; z-index: 8;
    background: rgba(15, 23, 42, 0.9); backdrop-filter: blur(10px);
    border: 1px solid rgba(255,255,255,0.14); border-radius: 12px; color: #f8fafc;
    display: none; flex-direction: column; overflow: hidden;
    box-shadow: 0 16px 36px rgba(15,23,42,0.32);
}
.wims3d-left-drawer.is-open { display: flex; }
.wims3d-left-drawer-hdr {
    padding: 9px 12px; border-bottom: 1px solid rgba(255,255,255,0.1);
    display: flex; align-items: center; justify-content: space-between; font-size: 12px; font-weight: 700;
}
.wims3d-left-drawer-body { padding: 10px 12px; overflow-y: auto; flex: 1; font-size: 11.5px; }
.wims3d-hier-btn {
    display: flex; justify-content: space-between; align-items: center; width: 100%;
    background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.08);
    color: #f8fafc; border-radius: 7px; padding: 5px 8px; margin-bottom: 5px;
    font-size: 11.5px; cursor: pointer; text-align: left;
}
.wims3d-hier-btn:hover { background: rgba(59,130,246,0.35); border-color: #60a5fa; }
.wims3d-popover {
    position: absolute; z-index: 12; width: 290px; max-width: calc(100% - 24px);
    background: rgba(255, 255, 255, 0.98); backdrop-filter: blur(12px);
    border: 2px solid #f59e0b; border-radius: 12px; overflow: hidden;
    box-shadow: 0 18px 42px rgba(15, 23, 42, 0.3); display: none;
}
.wims3d-popover-hdr {
    background: linear-gradient(135deg, #0f294a 0%, #1d4ed8 100%);
    color: #fff; padding: 8px 11px; font-size: 12px; font-weight: 700;
    display: flex; align-items: center; justify-content: space-between;
}
.wims3d-popover-body { padding: 10px 12px; font-size: 12px; }
.wims3d-shift-bar {
    position: absolute; top: 14px; left: 50%; transform: translateX(-50%); z-index: 14;
    background: rgba(15, 23, 42, 0.94); backdrop-filter: blur(10px);
    border: 1.5px solid #22c55e; border-radius: 12px; color: #f8fafc;
    padding: 9px 14px; display: none; flex-wrap: wrap; align-items: center; gap: 8px;
    box-shadow: 0 14px 32px rgba(15, 23, 42, 0.38); max-width: calc(100% - 28px);
}
.wims3d-shift-bar.is-open { display: flex; }
</style>

<div class="wims3d-shell">
    <!-- Compact Enterprise Top Toolbar -->
    <div class="wims3d-topbar">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="wims3d-toggle-group">
                <a href="<?= base_url('wims/visual/3d?warehouse_id=' . (int) $selectedWhId) ?>" class="wims3d-toggle-btn active" title="3D Warehouse Digital Twin">
                    <i class="bi bi-box-seam"></i> 3D View
                </a>
                <a href="<?= base_url('wims/visual/2d?warehouse_id=' . (int) $selectedWhId) ?>" class="wims3d-toggle-btn" title="2D SVG Floor Plan">
                    <i class="bi bi-map"></i> 2D Map
                </a>
            </div>

            <select id="preset3dSelect" class="form-select form-select-sm w-auto" title="Camera Preset" onchange="setCameraPreset(this.value)">
                <option value="iso" selected>View: Isometric</option>
                <option value="top">View: Top</option>
                <option value="front">View: Front</option>
                <option value="back">View: Back</option>
                <option value="left">View: Left</option>
                <option value="right">View: Right</option>
            </select>

            <div class="d-flex align-items-center gap-1">
                <button type="button" class="wims3d-icon-btn" title="Hierarchy & Visibility Controls" onclick="document.getElementById('wims3dLeftDrawer').classList.toggle('is-open')"><i class="bi bi-list-nested"></i></button>
                <button type="button" class="wims3d-icon-btn" title="Home / Reset View" onclick="setCameraPreset('iso')"><i class="bi bi-house"></i></button>
                <button type="button" class="wims3d-icon-btn" title="Zoom In" onclick="zoomCamera(0.82)"><i class="bi bi-plus-lg"></i></button>
                <button type="button" class="wims3d-icon-btn" title="Zoom Out" onclick="zoomCamera(1.22)"><i class="bi bi-dash-lg"></i></button>
                <button type="button" class="wims3d-icon-btn" title="Fit Warehouse to Screen" onclick="fitWarehouseToScreen()"><i class="bi bi-aspect-ratio"></i></button>
                <button type="button" class="wims3d-icon-btn" title="Fullscreen" onclick="toggle3dFullscreen()"><i class="bi bi-arrows-fullscreen"></i></button>
                <button type="button" class="wims3d-icon-btn" title="Refresh Live Data" onclick="load3dScene(true)"><i class="bi bi-arrow-clockwise"></i></button>
            </div>

            <select id="statusModeSelect" class="form-select form-select-sm w-auto" title="Visualization Mode" onchange="applyLayerColors()">
                <option value="rack">Mode: Rack Status</option>
                <option value="position">Mode: Position Status</option>
            </select>

            <select id="layer3dSelect" class="form-select form-select-sm w-auto" title="Operational Layer">
                <option value="occupancy">Layer: Occupancy</option>
                <option value="capacity">Layer: Capacity</option>
                <option value="client">Layer: Client Allocation</option>
                <option value="expiry">Layer: Expiry</option>
                <option value="rack_safety">Layer: Rack Safety</option>
                <option value="damage">Layer: Damage</option>
                <option value="maintenance">Layer: Maintenance</option>
                <option value="movement">Layer: Stock Movement</option>
            </select>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="wims3d-search-wrap">
                <div class="input-group input-group-sm">
                    <input type="text" id="search3dInput" class="form-control" placeholder="Search Rack, SKU, Location..." autocomplete="off">
                    <button type="button" id="resetSearch3dBtn" class="btn btn-outline-secondary d-none" title="Reset Search" onclick="resetSmartSearch()"><i class="bi bi-x"></i></button>
                    <button type="button" id="search3dBtn" class="btn btn-primary" title="Search"><i class="bi bi-search"></i></button>
                </div>
                <div id="search3dResults" class="wims3d-search-results"></div>
            </div>

            <form method="get" action="<?= base_url('wims/visual/3d') ?>" class="m-0">
                <select name="warehouse_id" class="form-select form-select-sm" style="min-width:170px;" onchange="this.form.submit()" title="Select Warehouse">
                    <?php foreach ($warehouses as $w): ?>
                        <option value="<?= (int) $w['id'] ?>" <?= $selectedWhId == $w['id'] ? 'selected' : '' ?>><?= esc($w['warehouse_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </form>

            <span class="wims3d-live-pill" title="Connected to live WIMS database">
                <span class="wims3d-live-dot"></span> Live
            </span>
        </div>
    </div>

    <div id="webglFallbackAlert" class="alert alert-warning d-none mb-0">
        WebGL is unavailable on this device. <a href="<?= base_url('wims/visual/2d?warehouse_id=' . (int) $selectedWhId) ?>" class="fw-bold">Open 2D SVG Map</a>.
    </div>

    <!-- Full-Width 3D Viewport -->
    <div class="wims3d-stage" id="wims3dStage">
        <div id="wims3dContainer"></div>

        <!-- Collapsible Status Legend (Always Colour + Text) -->
        <div class="wims3d-legend" id="wims3dLegend">
            <button type="button" class="wims3d-legend-toggle" onclick="document.getElementById('wims3dLegend').classList.toggle('collapsed')">
                <span>Status Legend</span>
                <i class="bi bi-chevron-down"></i>
            </button>
            <div class="wims3d-legend-list">
                <div class="wims3d-legend-item"><span class="wims3d-dot" style="background:#22c55e;"></span> Empty / Normal</div>
                <div class="wims3d-legend-item"><span class="wims3d-dot" style="background:#3b82f6;"></span> Occupied</div>
                <div class="wims3d-legend-item"><span class="wims3d-dot" style="background:#f59e0b;"></span> Reserved / Attention</div>
                <div class="wims3d-legend-item"><span class="wims3d-dot" style="background:#ef4444;"></span> Blocked / Critical</div>
                <div class="wims3d-legend-item"><span class="wims3d-dot" style="background:#a855f7;"></span> Maintenance</div>
                <div class="wims3d-legend-item mt-1 pt-1 border-top border-secondary border-opacity-50" style="font-size:10.5px;color:#cbd5e1;" id="activeLayerLabel">Layer: Occupancy</div>
            </div>
        </div>

        <!-- Floating Rack Callout Tooltip -->
        <div id="wims3dCallout" class="wims3d-callout">
            <span class="wims3d-callout-badge"><i class="bi bi-check"></i></span>
            <strong id="calloutTitle">Rack</strong>
            <div id="calloutSub" style="font-size:10.5px;color:#cbd5e1;margin-top:2px;">Occupancy: 0%</div>
        </div>

        <!-- Bottom-Left Axis Gizmo -->
        <div class="wims3d-gizmo">
            <svg viewBox="0 0 80 80" width="64" height="64" aria-label="3D Axes X Y Z">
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

        <div class="wims3d-hint">Click: Select Rack / Position &middot; Double-click: Focus &middot; Drag: Orbit &middot; Right-drag: Pan &middot; Scroll: Zoom &middot; Esc: Close</div>

        <!-- Visual Shift Box Mode Bar (top-center inside viewport) -->
        <div class="wims3d-shift-bar" id="wims3dShiftBar">
            <span class="badge bg-success"><i class="bi bi-arrows-move me-1"></i>SHIFT MODE</span>
            <span class="fs-8" id="shiftFromLabel">From: -</span>
            <select id="shiftToSelect" class="form-select form-select-sm w-auto" style="min-width:190px;max-width:240px;">
                <option value="">Click target in 3D or select...</option>
            </select>
            <input type="number" id="shiftQtyInput" class="form-control form-control-sm" style="width:78px;" min="0.01" step="any" placeholder="Qty">
            <button type="button" class="btn btn-sm btn-success fw-bold" id="confirmShiftBtn" onclick="executeVisualShift()">Confirm Shift</button>
            <button type="button" class="btn btn-sm btn-outline-light" onclick="cancelShiftMode()">Cancel</button>
        </div>

        <!-- Anchored Click Popover (appears right where user clicked inside viewport) -->
        <div class="wims3d-popover" id="wims3dClickPopover">
            <div class="wims3d-popover-hdr">
                <span id="popTitle"><i class="bi bi-box-seam me-1"></i>Position</span>
                <button type="button" class="btn btn-sm btn-link text-white p-0" onclick="closeClickPopover()"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="wims3d-popover-body" id="popBody"></div>
        </div>

        <!-- Collapsible Left Hierarchy & Visibility Drawer -->
        <div class="wims3d-left-drawer" id="wims3dLeftDrawer">
            <div class="wims3d-left-drawer-hdr">
                <span><i class="bi bi-diagram-3 me-1"></i>Hierarchy &amp; Visibility</span>
                <button type="button" class="btn btn-sm btn-link text-white p-0" onclick="document.getElementById('wims3dLeftDrawer').classList.remove('is-open')"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="wims3d-left-drawer-body">
                <div class="text-uppercase text-info fw-bold mb-1" style="font-size:10px;letter-spacing:.5px;">Visibility</div>
                <label class="d-flex align-items-center gap-2 mb-1" style="cursor:pointer;"><input type="checkbox" checked onchange="toggleFlag('isCargo', this.checked)"> Pallets &amp; Cargo</label>
                <label class="d-flex align-items-center gap-2 mb-1" style="cursor:pointer;"><input type="checkbox" checked onchange="toggleFlag('isSafetyGuard', this.checked)"> Safety Guards</label>
                <label class="d-flex align-items-center gap-2 mb-3" style="cursor:pointer;"><input type="checkbox" checked onchange="toggleFlag('isRackLabel', this.checked)"> Rack Labels</label>
                <div class="text-uppercase text-info fw-bold mb-1" style="font-size:10px;letter-spacing:.5px;">Racks</div>
                <div id="wims3dHierarchyList"></div>
            </div>
        </div>

        <!-- Floating In-Viewport 6-Tab Rack Details Drawer -->
        <div class="wims3d-panel" id="rack3dPanel" role="dialog" aria-label="Rack Details">
            <div class="wims3d-panel-header">
                <div>
                    <div class="fw-bold fs-6" id="panelRackTitle">Rack Details</div>
                    <div style="font-size:11px;opacity:.8;" id="panelRackSub">Warehouse &rsaquo; Zone &rsaquo; Rack</div>
                </div>
                <button type="button" class="btn btn-sm btn-link text-white p-0" title="Close (Esc)" onclick="clearRackSelection()">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
            <div class="wims3d-tabs" id="rack3dTabs">
                <button type="button" class="wims3d-tab-btn active" data-tab="overview" onclick="switchRackTab('overview')">Overview</button>
                <button type="button" class="wims3d-tab-btn" data-tab="elevation" onclick="switchRackTab('elevation')">Bays &amp; Levels</button>
                <button type="button" class="wims3d-tab-btn" data-tab="inventory" onclick="switchRackTab('inventory')">Inventory</button>
                <button type="button" class="wims3d-tab-btn" data-tab="capacity" onclick="switchRackTab('capacity')">Capacity</button>
                <button type="button" class="wims3d-tab-btn" data-tab="safety" onclick="switchRackTab('safety')">Safety</button>
                <button type="button" class="wims3d-tab-btn" data-tab="movements" onclick="switchRackTab('movements')">History</button>
            </div>
            <div class="wims3d-panel-body" id="rack3dDetailBody"></div>
            <div class="wims3d-panel-footer" id="rack3dPanelFooter"></div>
        </div>
    </div>

    <!-- Compact 12-KPI Database Summary Strip -->
    <div class="wims3d-kpi-strip">
        <a href="<?= base_url('wims/warehouses') ?>" class="wims3d-kpi-chip"><span class="lbl">Warehouses</span><span class="val"><?= number_format((int) $kpis['warehouses']) ?></span></a>
        <a href="<?= base_url('wims/locations') ?>" class="wims3d-kpi-chip"><span class="lbl">Zones</span><span class="val"><?= number_format((int) $kpis['zones']) ?></span></a>
        <a href="<?= base_url('wims/locations') ?>" class="wims3d-kpi-chip"><span class="lbl">Racks</span><span class="val"><?= number_format((int) $kpis['racks']) ?></span></a>
        <a href="<?= base_url('wims/locations') ?>" class="wims3d-kpi-chip"><span class="lbl">Bays</span><span class="val"><?= number_format((int) $kpis['bays']) ?></span></a>
        <a href="<?= base_url('wims/locations') ?>" class="wims3d-kpi-chip"><span class="lbl">Positions</span><span class="val"><?= number_format((int) $kpis['positions']) ?></span></a>
        <a href="<?= base_url('wims/inventory') ?>" class="wims3d-kpi-chip"><span class="lbl">Occupied Pos</span><span class="val text-primary"><?= number_format((int) $kpis['occupied_pos']) ?></span></a>
        <a href="<?= base_url('wims/locations') ?>" class="wims3d-kpi-chip"><span class="lbl">Available Pos</span><span class="val text-success"><?= number_format((int) $kpis['available_pos']) ?></span></a>
        <a href="<?= base_url('wims/inventory') ?>" class="wims3d-kpi-chip"><span class="lbl">Reserved Pos</span><span class="val text-warning"><?= number_format((int) $kpis['reserved_pos']) ?></span></a>
        <a href="<?= base_url('wims/safety/inspections') ?>" class="wims3d-kpi-chip"><span class="lbl">Blocked Pos</span><span class="val text-danger"><?= number_format((int) $kpis['blocked_pos']) ?></span></a>
        <a href="<?= base_url('wims/reports') ?>" class="wims3d-kpi-chip"><span class="lbl">Occupancy</span><span class="val text-info"><?= number_format((float) $kpis['occ_pct'], 1) ?>%</span></a>
        <a href="<?= base_url('wims/safety/inspections') ?>" class="wims3d-kpi-chip"><span class="lbl">Safety Alerts</span><span class="val text-danger"><?= number_format((int) $kpis['safety']) ?></span></a>
        <a href="<?= base_url('wims/safety/maintenance') ?>" class="wims3d-kpi-chip"><span class="lbl">Maintenance</span><span class="val" style="color:#9333ea;"><?= number_format((int) $kpis['maint_alerts']) ?></span></a>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('javascript_section') ?>
<script src="https://cdn.jsdelivr.net/npm/three@0.149.0/build/three.min.js"></script>
<script src="<?= base_url('public/assets/wims/rack-model-3d.js') ?>"></script>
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
let rackStatusBars = {};
let rackPositionMarkers = {};
let rackMetaMap = {};
let selectedRackId = null;
let selectedRackPayload = null;
let activeTab = 'overview';
let selectionOutline = null;
let positionOutline = null;
let targetOutline = null;
let shiftState = null; // { fromPos, item, toPosId }
let lastClickScreen = null;

// Smooth camera animation state
let camTarget = new THREE.Vector3(20, 1.5, 14);
let camSpherical = { radius: 42, theta: 0.72, phi: 1.02 };
let desiredTarget = null;
let desiredSpherical = null;
let isDragging = false, dragMode = 'orbit', prevMouse = { x: 0, y: 0 };

// Shared reusable materials (GPU efficiency)
const sharedMats = {};
function getSharedMat(key, factory) {
    if (!sharedMats[key]) sharedMats[key] = factory();
    return sharedMats[key];
}

const COLOR_HEX = {
    green:  0x22c55e,
    blue:   0x3b82f6,
    yellow: 0xf59e0b,
    orange: 0xf97316,
    red:    0xef4444,
    purple: 0xa855f7,
    grey:   0x94a3b8
};

function resolveOverlayColor(rackId) {
    const ov = overlayData[rackId];
    if (ov && ov.color && COLOR_HEX[ov.color] !== undefined) {
        if (ov.color === 'green' && String(ov.status_text || '').toLowerCase().includes('occupied')) {
            return { hex: COLOR_HEX.blue, text: ov.status_text };
        }
        return { hex: COLOR_HEX[ov.color], text: ov.status_text || ov.color };
    }
    const meta = rackMetaMap[rackId];
    if (meta && meta.occupiedPos > 0) return { hex: COLOR_HEX.blue, text: 'Occupied' };
    return { hex: COLOR_HEX.green, text: 'Empty' };
}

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
    scene.fog = new THREE.Fog(0xd5dfea, 55, 165);

    camera = new THREE.PerspectiveCamera(44, container.clientWidth / container.clientHeight, 0.2, 260);
    raycaster = new THREE.Raycaster();
    mouse = new THREE.Vector2();

    const dom = renderer.domElement;
    dom.addEventListener('contextmenu', e => e.preventDefault());
    dom.addEventListener('mousedown', e => {
        isDragging = true;
        desiredTarget = null;
        desiredSpherical = null;
        dragMode = (e.button === 2 || e.shiftKey) ? 'pan' : 'orbit';
        prevMouse = { x: e.clientX, y: e.clientY };
    });
    window.addEventListener('mouseup', () => { isDragging = false; });
    window.addEventListener('mousemove', e => {
        if (!isDragging) {
            const hit = raycastTarget(e);
            dom.style.cursor = hit ? 'pointer' : 'grab';
            return;
        }
        const dx = e.clientX - prevMouse.x;
        const dy = e.clientY - prevMouse.y;
        prevMouse = { x: e.clientX, y: e.clientY };
        if (dragMode === 'orbit') {
            camSpherical.theta -= dx * 0.007;
            camSpherical.phi = Math.max(0.16, Math.min(1.48, camSpherical.phi - dy * 0.007));
        } else {
            const forward = new THREE.Vector3().subVectors(camTarget, camera.position).setY(0).normalize();
            const right = new THREE.Vector3().crossVectors(forward, new THREE.Vector3(0, 1, 0)).normalize();
            camTarget.addScaledVector(right, -dx * 0.05);
            camTarget.addScaledVector(forward, dy * 0.05);
        }
        updateCameraPosition();
    });
    dom.addEventListener('wheel', e => {
        e.preventDefault();
        desiredSpherical = null;
        camSpherical.radius = Math.max(4, Math.min(120, camSpherical.radius + e.deltaY * 0.035));
        updateCameraPosition();
    }, { passive: false });

    let downPos = { x: 0, y: 0 };
    dom.addEventListener('mousedown', e => { downPos = { x: e.clientX, y: e.clientY }; });
    dom.addEventListener('click', e => {
        if (Math.hypot(e.clientX - downPos.x, e.clientY - downPos.y) > 5) return;
        const rect = dom.getBoundingClientRect();
        lastClickScreen = { x: e.clientX - rect.left, y: e.clientY - rect.top };
        const hit = raycastTarget(e);
        if (!hit || !hit.rackId) return;

        // If in Visual Shift Mode, clicking a target position/rack picks the destination!
        if (shiftState) {
            pickShiftTargetFrom3D(hit);
            return;
        }

        highlightPositionObject(hit.pickedObj);
        if (hit.pickedObj) {
            activeTab = 'elevation';
            focusCameraOnObject(hit.pickedObj, 5.8);
            selectRack(hit.rackId, false, hit.positionId || null, lastClickScreen);
        } else {
            selectRack(hit.rackId, true, hit.positionId || null, lastClickScreen);
        }
    });
    dom.addEventListener('dblclick', e => {
        const hit = raycastTarget(e);
        if (!hit || !hit.rackId) return;
        if (hit.pickedObj) {
            focusCameraOnObject(hit.pickedObj, 5.2);
            selectRack(hit.rackId, false, hit.positionId || null, lastClickScreen);
        } else {
            selectRack(hit.rackId, true, hit.positionId || null, lastClickScreen);
        }
    });

    window.addEventListener('resize', () => {
        if (!renderer || !camera) return;
        camera.aspect = container.clientWidth / container.clientHeight;
        camera.updateProjectionMatrix();
        renderer.setSize(container.clientWidth, container.clientHeight);
        updateCalloutPosition();
    });

    window.addEventListener('keydown', e => {
        if (e.target && ['INPUT', 'TEXTAREA', 'SELECT'].includes(e.target.tagName)) return;
        if (e.key === 'Escape') {
            clearRackSelection();
            document.getElementById('search3dResults').style.display = 'none';
        } else if (e.key === 'Home') {
            e.preventDefault();
            setCameraPreset('iso');
        }
    });

    animate();
    return true;
}

function raycastTarget(e) {
    const dom = renderer.domElement;
    const rect = dom.getBoundingClientRect();
    mouse.x = ((e.clientX - rect.left) / rect.width) * 2 - 1;
    mouse.y = -((e.clientY - rect.top) / rect.height) * 2 + 1;
    raycaster.setFromCamera(mouse, camera);
    const hits = raycaster.intersectObjects(Object.values(rackGroups), true);
    if (hits.length > 0) {
        let obj = hits[0].object;
        let rackId = null, positionId = null, locationCode = null, pickedObj = null;
        while (obj) {
            if (!positionId && obj.userData && obj.userData.positionId) {
                positionId = obj.userData.positionId;
                locationCode = obj.userData.locationCode || '';
                pickedObj = obj;
            }
            if (!rackId && obj.userData && obj.userData.rackId) rackId = obj.userData.rackId;
            obj = obj.parent;
        }
        return rackId ? { rackId, positionId, locationCode, pickedObj } : null;
    }
    return null;
}

window.toggleFlag = function(flag, isVisible) {
    if (!scene) return;
    scene.traverse(obj => {
        if (obj.userData && obj.userData[flag]) obj.visible = isVisible;
    });
};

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
    desiredSpherical = null;
    camSpherical.radius = Math.max(4, Math.min(120, camSpherical.radius * factor));
    updateCameraPosition();
}

function setCameraPreset(preset, instant = false) {
    const sel = document.getElementById('preset3dSelect');
    if (sel && sel.value !== preset) sel.value = preset;
    const dims = (sceneData && sceneData.dimensions) ? sceneData.dimensions : { length_m: 60, width_m: 40, height_m: 12 };
    const cx = (parseFloat(dims.length_m) || 60) / 2;
    const cz = (parseFloat(dims.width_m) || 40) / 2;
    const maxSpan = Math.max(cx, cz, 16);
    const tTarget = new THREE.Vector3(cx, 1.5, cz);
    let tSph;
    if (preset === 'top') tSph = { radius: maxSpan * 2.1, theta: 0.01, phi: 0.14 };
    else if (preset === 'front') tSph = { radius: maxSpan * 1.9, theta: 0.0, phi: 1.3 };
    else if (preset === 'back') tSph = { radius: maxSpan * 1.9, theta: Math.PI, phi: 1.3 };
    else if (preset === 'left') tSph = { radius: maxSpan * 1.9, theta: -Math.PI / 2, phi: 1.3 };
    else if (preset === 'right') tSph = { radius: maxSpan * 1.9, theta: Math.PI / 2, phi: 1.3 };
    else tSph = { radius: maxSpan * 1.8, theta: 0.72, phi: 1.02 };

    if (instant) {
        camTarget.copy(tTarget);
        camSpherical = tSph;
        desiredTarget = null;
        desiredSpherical = null;
        updateCameraPosition();
    } else {
        desiredTarget = tTarget;
        desiredSpherical = tSph;
    }
}

function fitWarehouseToScreen() {
    setCameraPreset('iso', false);
}

function focusCameraOnRack(rackId) {
    const grp = rackGroups[rackId];
    if (!grp) return;
    desiredTarget = new THREE.Vector3(grp.position.x, 2.2, grp.position.z);
    desiredSpherical = { radius: 13, theta: camSpherical.theta, phi: 1.05 };
}

function focusCameraOnObject(obj, radius = 5.8) {
    if (!obj) return;
    const box = new THREE.Box3().setFromObject(obj);
    if (box.isEmpty()) return;
    const center = new THREE.Vector3();
    box.getCenter(center);
    desiredTarget = center;
    desiredSpherical = { radius: radius, theta: camSpherical.theta, phi: Math.max(0.65, Math.min(1.25, camSpherical.phi)) };
}

function makeRackLabelSprite(text) {
    const canvas = document.createElement('canvas');
    canvas.width = 192; canvas.height = 60;
    const ctx = canvas.getContext('2d');
    ctx.fillStyle = '#1d4ed8';
    ctx.beginPath();
    ctx.roundRect(10, 6, 172, 46, 10);
    ctx.fill();
    ctx.strokeStyle = '#93c5fd';
    ctx.lineWidth = 3;
    ctx.stroke();
    ctx.fillStyle = '#ffffff';
    ctx.font = 'bold 25px system-ui, -apple-system, sans-serif';
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillText(text, 96, 30);
    const tex = new THREE.CanvasTexture(canvas);
    const sp = new THREE.Sprite(new THREE.SpriteMaterial({ map: tex, transparent: true }));
    sp.scale.set(1.9, 0.6, 1);
    return sp;
}

function disposeGroup(root) {
    root.traverse(obj => {
        if (obj.geometry && !(obj.geometry.userData && obj.geometry.userData.sharedGeom)) {
            obj.geometry.dispose();
        }
    });
}

function buildEnvironment(L, W, H, objects) {
    const floor = new THREE.Mesh(
        new THREE.PlaneGeometry(L + 8, W + 8),
        getSharedMat('floor', () => new THREE.MeshStandardMaterial({ color: 0xa0aab5, roughness: 0.88 }))
    );
    floor.rotation.x = -Math.PI / 2;
    floor.position.set(L / 2, 0, W / 2);
    floor.receiveShadow = true;
    scene.add(floor);

    const grid = new THREE.GridHelper(Math.max(L, W) + 4, Math.round((Math.max(L, W) + 4) / 2), 0x64748b, 0x8492a6);
    grid.position.set(L / 2, 0.01, W / 2);
    scene.add(grid);

    // Yellow safety perimeter aisle markings
    const lineMat = getSharedMat('safetyLine', () => new THREE.MeshBasicMaterial({ color: 0xfacc15 }));
    [[L - 2, 0.12, L / 2, 1.5], [L - 2, 0.12, L / 2, W - 1.5], [0.12, W - 3, 1.5, W / 2], [0.12, W - 3, L - 1.5, W / 2]]
        .forEach(([sx, sz, px, pz]) => {
            const m = new THREE.Mesh(new THREE.PlaneGeometry(sx, sz), lineMat);
            m.rotation.x = -Math.PI / 2;
            m.position.set(px, 0.02, pz);
            scene.add(m);
        });

    // Clean perimeter walls & thin columns (no overhead roof beams obstructing racks)
    const wallMat = getSharedMat('wall', () => new THREE.MeshStandardMaterial({ color: 0xdbe3ec, roughness: 0.92, side: THREE.DoubleSide }));
    const backWall = new THREE.Mesh(new THREE.PlaneGeometry(L, H), wallMat);
    backWall.position.set(L / 2, H / 2, 0);
    scene.add(backWall);
    const leftWall = new THREE.Mesh(new THREE.PlaneGeometry(W, H), wallMat);
    leftWall.rotation.y = Math.PI / 2;
    leftWall.position.set(0, H / 2, W / 2);
    scene.add(leftWall);

    const steelMat = getSharedMat('steel', () => new THREE.MeshStandardMaterial({ color: 0x64748b, metalness: 0.35, roughness: 0.65 }));
    for (let x = 0; x <= L; x += 12) {
        const col = new THREE.Mesh(new THREE.BoxGeometry(0.22, H, 0.22), steelMat);
        col.position.set(x, H / 2, 0.14);
        scene.add(col);
    }

    // Render DB zone/dock/staging floor pads from scene objects
    objects.forEach(o => {
        if (o.object_type === 'rack') return;
        const w = parseFloat(o.width) || 4;
        const d = parseFloat(o.depth) || 4;
        const px = parseFloat(o.x) + w / 2;
        const pz = parseFloat(o.z) + d / 2;
        const isZone = o.object_type === 'zone';
        const isDock = o.object_type === 'dock';
        const padMat = new THREE.MeshStandardMaterial({
            color: isZone ? 0xbfdbfe : (isDock ? 0x99f6e4 : 0xfed7aa),
            transparent: true,
            opacity: isZone ? 0.28 : 0.65,
            roughness: 0.85
        });
        const pad = new THREE.Mesh(new THREE.PlaneGeometry(w, d), padMat);
        pad.rotation.x = -Math.PI / 2;
        pad.position.set(px, isZone ? 0.025 : 0.04, pz);
        scene.add(pad);
    });
}

function buildWarehouseScene(data) {
    if (!scene) return;
    disposeGroup(scene);
    while (scene.children.length > 0) scene.remove(scene.children[0]);
    rackGroups = {};
    rackStatusBars = {};
    rackPositionMarkers = {};
    rackMetaMap = {};
    selectionOutline = null;

    scene.add(new THREE.AmbientLight(0xffffff, 0.68));
    scene.add(new THREE.HemisphereLight(0xf8fafc, 0x94a3b8, 0.45));
    const sun = new THREE.DirectionalLight(0xfffbeb, 0.9);
    sun.position.set(30, 42, 28);
    sun.castShadow = true;
    sun.shadow.mapSize.set(1024, 1024);
    scene.add(sun);

    const dims = (data && data.dimensions) ? data.dimensions : { length_m: 60, width_m: 40, height_m: 12 };
    const L = parseFloat(dims.length_m) || 60;
    const W = parseFloat(dims.width_m) || 40;
    const H = parseFloat(dims.height_m) || 12;

    const objectsRaw = (data && data.objects) ? data.objects : [];
    const objects = Array.isArray(objectsRaw) ? objectsRaw : Object.values(objectsRaw);
    const racksRaw = (data && data.racks) ? data.racks : [];
    const racks = Array.isArray(racksRaw) ? racksRaw : Object.values(racksRaw);

    buildEnvironment(L, W, H, objects);

    const objByRackId = {};
    objects.forEach(o => { if (o.object_type === 'rack' && o.ref_id) objByRackId[o.ref_id] = o; });

    const statusMode = document.getElementById('statusModeSelect').value;

    racks.forEach((rack, idx) => {
        const obj = objByRackId[rack.id] || {
            x: 8 + (idx % 4) * 5.2,
            z: 5 + Math.floor(idx / 4) * 4.2,
            width: 3.4,
            height: 4.8,
            depth: 1.3,
            rotation: 0
        };
        const built = WimsRackModel.buildRackGroup(rack, obj, statusMode, COLOR_HEX);
        const { grp, statusBar, markers, width: w, height: h, depth: d, totalPos, occupiedPos } = built;

        const label = makeRackLabelSprite(rack.rack_code || ('R-' + rack.id));
        label.position.set(0, h + 0.65, 0);
        label.userData.isRackLabel = true;
        grp.add(label);

        scene.add(grp);
        rackGroups[rack.id] = grp;
        rackStatusBars[rack.id] = statusBar;
        rackPositionMarkers[rack.id] = markers;
        rackMetaMap[rack.id] = { rack, width: w, height: h, depth: d, totalPos, occupiedPos };
    });

    applyLayerColors();
    const hList = document.getElementById('wims3dHierarchyList');
    if (hList) {
        hList.innerHTML = racks.map(rk => `<button type="button" class="wims3d-hier-btn" onclick="selectRack(${rk.id}, true)"><span>${escapeHtml(rk.rack_code || ('R-' + rk.id))}</span><span class="opacity-75">${rk.bays_count || 0}B×${rk.levels_count || 0}L</span></button>`).join('');
    }
    setCameraPreset(document.getElementById('preset3dSelect').value || 'iso', true);

    if (selectedRackId && rackGroups[selectedRackId]) {
        selectRack(selectedRackId, false);
    } else {
        clearRackSelection();
    }
}

// Non-destructive layer & mode update (NO scene rebuild!)
function applyLayerColors() {
    const mode = document.getElementById('statusModeSelect').value;
    const layerSel = document.getElementById('layer3dSelect');
    document.getElementById('activeLayerLabel').textContent = layerSel.options[layerSel.selectedIndex].text;

    Object.keys(rackStatusBars).forEach(rid => {
        const res = resolveOverlayColor(rid);
        rackStatusBars[rid].material.color.setHex(res.hex);
        rackStatusBars[rid].visible = (mode === 'rack');
        (rackPositionMarkers[rid] || []).forEach(m => { m.visible = (mode === 'position'); });
    });
}

function updateCalloutPosition() {
    const callout = document.getElementById('wims3dCallout');
    if (!selectedRackId || !rackGroups[selectedRackId] || !camera || !renderer) {
        callout.style.display = 'none';
        return;
    }
    const grp = rackGroups[selectedRackId];
    const meta = rackMetaMap[selectedRackId];
    const wp = new THREE.Vector3(grp.position.x, (meta ? meta.height : 4.5) + 0.4, grp.position.z);
    wp.project(camera);
    if (wp.z > 1) { callout.style.display = 'none'; return; }
    const container = document.getElementById('wims3dContainer');
    const panelOpen = document.getElementById('rack3dPanel').classList.contains('is-open');
    const maxRight = Math.max(140, container.clientWidth - (panelOpen ? 420 : 100));
    callout.style.left = Math.max(100, Math.min(maxRight, (wp.x * 0.5 + 0.5) * container.clientWidth)) + 'px';
    callout.style.top = Math.max(70, Math.min(container.clientHeight - 60, (-wp.y * 0.5 + 0.5) * container.clientHeight)) + 'px';
    callout.style.display = 'block';
}

function highlightPositionObject(obj, colorHex = 0xfacc15, isTarget = false) {
    if (isTarget) {
        if (targetOutline && scene) { scene.remove(targetOutline); targetOutline = null; }
    } else {
        if (positionOutline && scene) { scene.remove(positionOutline); positionOutline = null; }
    }
    if (!obj || !scene) return;
    const box = new THREE.Box3().setFromObject(obj);
    if (box.isEmpty()) return;
    const size = new THREE.Vector3();
    const center = new THREE.Vector3();
    box.getSize(size);
    box.getCenter(center);
    const edges = new THREE.EdgesGeometry(new THREE.BoxGeometry(
        Math.max(0.28, size.x + 0.14),
        Math.max(0.24, size.y + 0.14),
        Math.max(0.28, size.z + 0.14)
    ));
    const outline = new THREE.LineSegments(edges, new THREE.LineBasicMaterial({ color: colorHex }));
    outline.position.copy(center);
    scene.add(outline);
    if (isTarget) targetOutline = outline;
    else positionOutline = outline;
}

function closeClickPopover() {
    document.getElementById('wims3dClickPopover').style.display = 'none';
}

function showAnchoredPopover(screenPt, pos, rackCode) {
    const pop = document.getElementById('wims3dClickPopover');
    const stage = document.getElementById('wims3dStage');
    const item = (pos.items && pos.items.length > 0) ? pos.items[0] : null;
    const qty = parseFloat(item ? item.qty_on_hand : (pos.qty_sum || 0));

    document.getElementById('popTitle').innerHTML = `<i class="bi bi-box-seam me-1"></i>${escapeHtml(rackCode)} &middot; B${pos.bay_no}-L${pos.level_no}-P${pos.position_no}`;
    document.getElementById('popBody').innerHTML = `
        <div class="wims3d-kv"><span class="k">Location</span><span class="v">${escapeHtml(pos.location_code || '')}</span></div>
        ${item ? `
            <div class="wims3d-kv"><span class="k">SKU</span><span class="v">${escapeHtml(item.sku || '-')}</span></div>
            <div class="wims3d-kv"><span class="k">Product</span><span class="v">${escapeHtml(item.product_name || '-')}</span></div>
            <div class="wims3d-kv"><span class="k">Qty</span><span class="v">${qty} ${escapeHtml(item.uom || '')}</span></div>
            <div class="wims3d-kv"><span class="k">Weight</span><span class="v">${parseFloat(pos.used_weight_kg || 0).toFixed(1)} kg</span></div>
            <div class="wims3d-kv"><span class="k">Batch / Expiry</span><span class="v">${escapeHtml(item.batch_no || '-')} / ${escapeHtml(item.expiry_date || 'N/A')}</span></div>
            <div class="d-flex gap-2 mt-2">
                <button type="button" class="btn btn-sm btn-warning fw-bold flex-grow-1" onclick='startShiftMode(${JSON.stringify({posId: pos.id, loc: pos.location_code, productId: item.product_id, clientId: item.client_id || 0, batchId: item.batch_id || 0, huId: item.hu_id || 0, sku: item.sku || "", qty}).replace(/'/g, "&#39;")})'>
                    <i class="bi bi-arrows-move me-1"></i>Shift Box
                </button>
                <button type="button" class="btn btn-sm btn-outline-primary" onclick="closeClickPopover();document.getElementById('rack3dPanel').classList.add('is-open');">Details</button>
            </div>
        ` : `<div class="text-muted my-2">Empty position &middot; Status: <strong>${escapeHtml(pos.occupancy_status || 'available')}</strong></div>
            <button type="button" class="btn btn-sm btn-outline-primary w-100" onclick="closeClickPopover();document.getElementById('rack3dPanel').classList.add('is-open');">Open Rack Details</button>`}
    `;

    pop.style.display = 'block';
    const pw = pop.offsetWidth || 290;
    const ph = pop.offsetHeight || 220;
    const sx = screenPt ? screenPt.x + 16 : 24;
    const sy = screenPt ? screenPt.y - 20 : 80;
    pop.style.left = Math.max(12, Math.min(stage.clientWidth - pw - 12, sx)) + 'px';
    pop.style.top = Math.max(12, Math.min(stage.clientHeight - ph - 52, sy)) + 'px';
}

window.startShiftMode = function(info) {
    shiftState = { ...info, toPosId: '' };
    closeClickPopover();
    document.getElementById('rack3dPanel').classList.remove('is-open');
    document.getElementById('shiftFromLabel').innerHTML = `From: <strong>${escapeHtml(info.loc)}</strong> (${escapeHtml(info.sku)} &middot; ${info.qty})`;
    document.getElementById('shiftQtyInput').value = info.qty;
    document.getElementById('shiftQtyInput').max = info.qty;

    // Populate destination dropdown with ALL real positions from current warehouse scene
    const sel = document.getElementById('shiftToSelect');
    const racksRaw = (sceneData && sceneData.racks) ? sceneData.racks : [];
    const racksList = Array.isArray(racksRaw) ? racksRaw : Object.values(racksRaw);
    const opts = ['<option value="">Click target in 3D or select...</option>'];
    racksList.forEach(rk => {
        (rk.positions || []).forEach(p => {
            if (String(p.id) === String(info.posId)) return;
            if (String(p.position_status || '').toLowerCase() === 'blocked') return;
            const q = parseFloat(p.qty_sum || 0);
            opts.push(`<option value="${p.id}">${escapeHtml(rk.rack_code)} · ${escapeHtml(p.location_code)} (${q > 0 ? q + ' qty' : 'Empty'})</option>`);
        });
    });
    sel.innerHTML = opts.join('');
    document.getElementById('wims3dShiftBar').classList.add('is-open');
};

function pickShiftTargetFrom3D(hit) {
    if (!shiftState) return;
    let targetPosId = hit.positionId;
    if (!targetPosId) {
        const meta = rackMetaMap[hit.rackId];
        const emptyPos = (meta && meta.rack.positions || []).find(p =>
            String(p.id) !== String(shiftState.posId) &&
            String(p.position_status || '').toLowerCase() !== 'blocked' &&
            parseFloat(p.qty_sum || 0) === 0
        );
        if (emptyPos) targetPosId = emptyPos.id;
    }
    if (!targetPosId || String(targetPosId) === String(shiftState.posId)) return;
    shiftState.toPosId = String(targetPosId);
    document.getElementById('shiftToSelect').value = String(targetPosId);
    highlightPositionObject(hit.pickedObj || rackGroups[hit.rackId], 0x22c55e, true);
}

window.cancelShiftMode = function() {
    shiftState = null;
    if (targetOutline && scene) { scene.remove(targetOutline); targetOutline = null; }
    document.getElementById('wims3dShiftBar').classList.remove('is-open');
};

window.executeVisualShift = async function() {
    if (!shiftState) return;
    const toPosId = parseInt(document.getElementById('shiftToSelect').value || shiftState.toPosId || '0', 10);
    const qty = parseFloat(document.getElementById('shiftQtyInput').value || '0');
    if (!toPosId || qty <= 0) {
        alert('Please select a target rack/position and enter a valid quantity.');
        return;
    }
    const btn = document.getElementById('confirmShiftBtn');
    btn.disabled = true;
    btn.textContent = 'Shifting...';
    try {
        const idemKey = 'vis-shift-' + Date.now() + '-' + Math.random().toString(36).slice(2, 8);
        const res = await fetch(baseUrl + '/api/v1/inventory/transfers', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Idempotency-Key': idemKey
            },
            body: JSON.stringify({
                from_position_id: parseInt(shiftState.posId, 10),
                to_position_id: toPosId,
                product_id: parseInt(shiftState.productId, 10),
                client_id: parseInt(shiftState.clientId || 0, 10),
                batch_id: parseInt(shiftState.batchId || 0, 10),
                hu_id: parseInt(shiftState.huId || 0, 10),
                qty: qty,
                status: 'available'
            })
        });
        const j = await res.json();
        if (!res.ok || !j.success) {
            alert('Shift failed: ' + (j.error || j.message || res.statusText));
            return;
        }
        cancelShiftMode();
        if (positionOutline && scene) { scene.remove(positionOutline); positionOutline = null; }
        await load3dScene(true);
    } catch (err) {
        alert('Network error while shifting box.');
    } finally {
        btn.disabled = false;
        btn.textContent = 'Confirm Shift';
    }
};

function clearRackSelection() {
    selectedRackId = null;
    selectedRackPayload = null;
    if (selectionOutline && scene) { scene.remove(selectionOutline); selectionOutline = null; }
    if (positionOutline && scene) { scene.remove(positionOutline); positionOutline = null; }
    if (targetOutline && scene) { scene.remove(targetOutline); targetOutline = null; }
    closeClickPopover();
    cancelShiftMode();
    document.getElementById('wims3dCallout').style.display = 'none';
    document.getElementById('rack3dPanel').classList.remove('is-open');
}

async function selectRack(rackId, focusCam = false, focusPositionId = null, clickScreenPt = null) {
    selectedRackId = rackId;
    const grp = rackGroups[rackId];
    const meta = rackMetaMap[rackId];
    if (selectionOutline && scene) { scene.remove(selectionOutline); selectionOutline = null; }
    if (grp && meta) {
        const edges = new THREE.EdgesGeometry(new THREE.BoxGeometry(meta.width + 0.25, meta.height + 0.25, meta.depth + 0.25));
        selectionOutline = new THREE.LineSegments(edges, new THREE.LineBasicMaterial({ color: 0x06b6d4 }));
        selectionOutline.position.set(grp.position.x, meta.height / 2, grp.position.z);
        selectionOutline.rotation.y = grp.rotation.y;
        scene.add(selectionOutline);
    }
    if (focusCam) focusCameraOnRack(rackId);

    document.getElementById('rack3dPanel').classList.add('is-open');
    document.getElementById('rack3dDetailBody').innerHTML = '<div class="text-muted text-center py-5">Loading rack data...</div>';

    try {
        const res = await fetch(rackElevBase + rackId + '/elevation');
        const rJson = await res.json();
        selectedRackPayload = rJson.data || rJson;
        const r = selectedRackPayload.rack || {};
        const sum = selectedRackPayload.summary || {};

        document.getElementById('panelRackTitle').textContent = 'Rack ' + (r.rack_code || rackId);
        document.getElementById('panelRackSub').textContent = `${r.zone_name || 'Zone'} › ${r.aisle_code || 'Aisle'} › ${r.rack_code || rackId}`;
        document.getElementById('calloutTitle').textContent = 'Rack ' + (r.rack_code || rackId);
        document.getElementById('calloutSub').textContent = `Occupancy: ${sum.occupancy_pct ?? 0}% (${sum.occupied_positions ?? 0}/${sum.total_positions ?? 0} pos)`;
        updateCalloutPosition();

        document.getElementById('rack3dPanelFooter').innerHTML = `
            <a href="${baseUrl}/wims/inventory?search=${encodeURIComponent(r.rack_code || '')}" class="btn btn-xs btn-light-primary"><i class="bi bi-box-seam me-1"></i>Inventory</a>
            <a href="${baseUrl}/wims/locations?search=${encodeURIComponent(r.rack_code || '')}" class="btn btn-xs btn-primary"><i class="bi bi-qr-code-scan me-1"></i>Scan QR</a>
            <a href="${baseUrl}/wims/safety/inspections?rack_id=${rackId}" class="btn btn-xs btn-light-warning"><i class="bi bi-shield-check me-1"></i>Inspect</a>
            <a href="${baseUrl}/wims/visual/editor?warehouse_id=${whId}" class="btn btn-xs btn-light-dark ms-auto"><i class="bi bi-sliders me-1"></i>Edit</a>
        `;
        switchRackTab(activeTab);
        if (focusPositionId && selectedRackPayload.positions) {
            const matched = selectedRackPayload.positions.find(p => String(p.id) === String(focusPositionId));
            if (matched) {
                window.showPosInElevatedCard(matched);
                showAnchoredPopover(clickScreenPt, matched, r.rack_code || ('R-' + rackId));
            }
        } else {
            closeClickPopover();
        }
    } catch (err) {
        document.getElementById('rack3dDetailBody').innerHTML = '<div class="alert alert-danger mb-0">Failed to load rack details.</div>';
    }
}

function switchRackTab(tab) {
    activeTab = tab;
    document.querySelectorAll('#rack3dTabs .wims3d-tab-btn').forEach(btn => {
        btn.classList.toggle('active', btn.dataset.tab === tab);
    });
    const body = document.getElementById('rack3dDetailBody');
    if (!selectedRackPayload) return;
    const r = selectedRackPayload.rack || {};
    const positions = selectedRackPayload.positions || [];
    const sum = selectedRackPayload.summary || {};
    const safety = selectedRackPayload.safety || { inspections: [], damages: [] };
    const movements = selectedRackPayload.movements || [];

    if (tab === 'overview') {
        const occPct = Math.round(sum.occupancy_pct || 0);
        const rDash = 2 * Math.PI * 24;
        const rOffset = rDash * (1 - occPct / 100);
        body.innerHTML = `
            <div class="wims3d-occ-card">
                <svg width="58" height="58" viewBox="0 0 58 58">
                    <circle cx="29" cy="29" r="24" fill="none" stroke="#e2e8f0" stroke-width="6"/>
                    <circle cx="29" cy="29" r="24" fill="none" stroke="#10b981" stroke-width="6"
                        stroke-dasharray="${rDash.toFixed(1)}" stroke-dashoffset="${rOffset.toFixed(1)}"
                        stroke-linecap="round" transform="rotate(-90 29 29)"/>
                    <text x="29" y="33" text-anchor="middle" font-size="12" font-weight="800" fill="#0f172a">${occPct}%</text>
                </svg>
                <div class="flex-grow-1">
                    <div class="text-muted fs-8">Occupancy</div>
                    <div class="fw-bolder fs-4 text-dark">${occPct}%</div>
                    <div class="progress h-6px mt-1"><div class="progress-bar bg-success" style="width:${occPct}%"></div></div>
                </div>
            </div>
            <div class="border rounded-3 p-2 bg-light">
                <div class="wims3d-kv"><span class="k">Rack Type</span><span class="v">${escapeHtml(r.rack_type_name || r.rack_type || 'Selective')}</span></div>
                <div class="wims3d-kv"><span class="k">Zone / Aisle</span><span class="v">${escapeHtml(r.zone_name || '-')} / ${escapeHtml(r.aisle_code || '-')}</span></div>
                <div class="wims3d-kv"><span class="k">Bays × Levels</span><span class="v">${r.bays_count || 0} Bays × ${r.levels_count || 0} Levels</span></div>
                <div class="wims3d-kv"><span class="k">Safety Status</span><span class="v"><span class="badge ${r.inspection_status === 'blocked' ? 'bg-danger' : 'bg-success'}">${escapeHtml(r.inspection_status || 'valid')}</span></span></div>
                <div class="wims3d-kv"><span class="k">Load</span><span class="v">${(sum.used_weight_kg || 0).toFixed(1)} / ${(sum.max_load_kg || 0).toFixed(0)} kg</span></div>
            </div>
            <div class="row g-2 text-center">
                <div class="col-3"><div class="border rounded p-2"><div class="fw-bold text-primary">${sum.occupied_positions ?? 0}</div><div class="text-muted" style="font-size:10px;">Occupied</div></div></div>
                <div class="col-3"><div class="border rounded p-2"><div class="fw-bold text-success">${sum.available_positions ?? 0}</div><div class="text-muted" style="font-size:10px;">Empty</div></div></div>
                <div class="col-3"><div class="border rounded p-2"><div class="fw-bold text-warning">${sum.reserved_positions ?? 0}</div><div class="text-muted" style="font-size:10px;">Reserved</div></div></div>
                <div class="col-3"><div class="border rounded p-2"><div class="fw-bold text-danger">${sum.blocked_positions ?? 0}</div><div class="text-muted" style="font-size:10px;">Blocked</div></div></div>
            </div>
        `;
    } else if (tab === 'elevation') {
        const levels = {};
        positions.forEach(p => { levels[p.level_no] = levels[p.level_no] || []; levels[p.level_no].push(p); });
        let html = '';
        Object.keys(levels).sort((a, b) => b - a).forEach(lv => {
            const cols = Math.min(3, levels[lv].length);
            html += `<div class="wims3d-elev-level"><div class="fw-bold fs-8 text-dark mb-1">Level L${String(lv).padStart(2, '0')}</div>
                <div class="wims3d-elev-grid" style="grid-template-columns:repeat(${cols},minmax(0,1fr));">`;
            levels[lv].forEach(p => {
                const q = parseFloat(p.qty_sum || 0);
                const blk = String(p.position_status || '').toLowerCase() === 'blocked';
                const rsv = String(p.occupancy_status || '').toLowerCase() === 'reserved';
                const cls = blk ? 'blocked' : (rsv ? 'reserved' : (q > 0 ? 'occupied' : ''));
                html += `<button type="button" class="wims3d-pos-cell ${cls}" onclick='showPosInElevatedCard(${JSON.stringify(p).replace(/'/g, "&#39;")})'>
                    <div class="fw-bold">B${p.bay_no}-P${p.position_no}</div>
                    <div class="text-muted">${blk ? 'Blocked' : (q > 0 ? q + ' qty' : 'Empty')}</div>
                </button>`;
            });
            html += '</div></div>';
        });
        html += `<div id="elevPosDetail" class="border rounded-3 p-2 bg-light fs-8 text-muted">Click any position cell above to view exact SKU, batch, expiry &amp; weight.</div>`;
        body.innerHTML = html;
    } else if (tab === 'inventory') {
        const rows = [];
        positions.forEach(p => (p.items || []).forEach(it => rows.push({ pos: p.location_code, it })));
        body.innerHTML = rows.length === 0
            ? '<div class="text-muted text-center py-4 fs-8">No active inventory stored in this rack.</div>'
            : rows.map(({ pos, it }) => `
                <div class="border rounded-3 p-2 bg-light">
                    <div class="fw-bold fs-8 text-primary mb-1">${escapeHtml(it.sku || '-')} &middot; ${escapeHtml(it.product_name || '-')}</div>
                    <div class="wims3d-kv"><span class="k">Location</span><span class="v">${escapeHtml(pos)}</span></div>
                    <div class="wims3d-kv"><span class="k">Qty</span><span class="v">${parseFloat(it.qty_on_hand || 0)} ${escapeHtml(it.uom || '')}</span></div>
                    <div class="wims3d-kv"><span class="k">Batch / Expiry</span><span class="v">${escapeHtml(it.batch_no || '-')} / ${escapeHtml(it.expiry_date || 'N/A')}</span></div>
                </div>`).join('');
    } else if (tab === 'capacity') {
        const wtPct = sum.max_load_kg > 0 ? Math.min(100, Math.round((sum.used_weight_kg / sum.max_load_kg) * 100)) : 0;
        body.innerHTML = `
            <div class="border rounded-3 p-3 bg-light">
                <div class="wims3d-kv"><span class="k">Max Load Limit</span><span class="v">${(sum.max_load_kg || 0).toFixed(2)} kg</span></div>
                <div class="wims3d-kv"><span class="k">Current Load</span><span class="v">${(sum.used_weight_kg || 0).toFixed(2)} kg</span></div>
                <div class="progress h-8px my-2"><div class="progress-bar ${wtPct > 90 ? 'bg-danger' : 'bg-primary'}" style="width:${wtPct}%"></div></div>
                <div class="text-end fs-8 fw-bold">${wtPct}% weight utilization</div>
            </div>
            <div class="border rounded-3 p-3">
                <div class="wims3d-kv"><span class="k">Total Positions</span><span class="v">${sum.total_positions ?? 0}</span></div>
                <div class="wims3d-kv"><span class="k">Occupied</span><span class="v">${sum.occupied_positions ?? 0}</span></div>
                <div class="wims3d-kv"><span class="k">Available</span><span class="v">${sum.available_positions ?? 0}</span></div>
                <div class="wims3d-kv"><span class="k">Reserved</span><span class="v">${sum.reserved_positions ?? 0}</span></div>
                <div class="wims3d-kv"><span class="k">Blocked</span><span class="v">${sum.blocked_positions ?? 0}</span></div>
            </div>`;
    } else if (tab === 'safety') {
        const ins = safety.inspections || [];
        const dmg = safety.damages || [];
        body.innerHTML = `
            <div class="border rounded-3 p-2 bg-light">
                <div class="wims3d-kv"><span class="k">Inspection Status</span><span class="v"><span class="badge ${r.inspection_status === 'blocked' ? 'bg-danger' : 'bg-success'}">${escapeHtml(r.inspection_status || 'valid')}</span></span></div>
                <div class="wims3d-kv"><span class="k">Last Inspection</span><span class="v">${escapeHtml(r.last_inspection_date || 'N/A')}</span></div>
                <div class="wims3d-kv"><span class="k">Next Due</span><span class="v">${escapeHtml(r.next_inspection_date || 'N/A')}</span></div>
            </div>
            <div class="fw-bold fs-8 text-dark">Recent Inspections (${ins.length})</div>
            ${ins.length ? ins.map(i => `<div class="border rounded p-2 fs-8">${escapeHtml(i.inspection_date || i.created_at || '')} &middot; <strong>${escapeHtml(i.status || 'completed')}</strong></div>`).join('') : '<div class="text-muted fs-8">No inspections logged.</div>'}
            <div class="fw-bold fs-8 text-dark mt-2">Damage Reports (${dmg.length})</div>
            ${dmg.length ? dmg.map(d => `<div class="border border-danger border-opacity-25 rounded p-2 fs-8"><strong>${escapeHtml(d.severity || 'Medium')}</strong> &middot; ${escapeHtml(d.description || d.category || '')}</div>`).join('') : '<div class="text-muted fs-8">No damage reports.</div>'}
        `;
    } else if (tab === 'movements') {
        body.innerHTML = movements.length === 0
            ? '<div class="text-muted text-center py-4 fs-8">No recent stock movements for this rack.</div>'
            : movements.map(m => `
                <div class="border rounded-3 p-2 bg-light fs-8">
                    <div class="d-flex justify-content-between"><strong>${escapeHtml(m.txn_type || 'TXN')}</strong><span class="text-muted">${escapeHtml((m.created_at || '').slice(0, 16))}</span></div>
                    <div>${escapeHtml(m.sku || '-')} &middot; Qty: <strong>${parseFloat(m.qty || 0)}</strong></div>
                    <div class="text-muted">Ref: ${escapeHtml(m.reference_no || '-')}</div>
                </div>`).join('');
    }
}

window.showPosInElevatedCard = function(p) {
    const el = document.getElementById('elevPosDetail');
    if (!el) return;
    const item = (p.items && p.items.length > 0) ? p.items[0] : null;
    el.innerHTML = `
        <div class="fw-bold text-dark mb-1"><i class="bi bi-geo-alt text-primary me-1"></i>${escapeHtml(p.location_code || '')}</div>
        ${item ? `
            <div class="wims3d-kv"><span class="k">SKU</span><span class="v">${escapeHtml(item.sku || '-')}</span></div>
            <div class="wims3d-kv"><span class="k">Product</span><span class="v">${escapeHtml(item.product_name || '-')}</span></div>
            <div class="wims3d-kv"><span class="k">Qty</span><span class="v">${parseFloat(item.qty_on_hand || 0)}</span></div>
            <div class="wims3d-kv"><span class="k">Weight</span><span class="v">${parseFloat(p.used_weight_kg || 0).toFixed(1)} kg</span></div>
            <div class="wims3d-kv"><span class="k">Batch / Expiry</span><span class="v">${escapeHtml(item.batch_no || '-')} / ${escapeHtml(item.expiry_date || 'N/A')}</span></div>
        ` : `<div>Empty position &middot; Status: <strong>${escapeHtml(p.occupancy_status || 'available')}</strong></div>`}
    `;
};

function escapeHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
}

function animate() {
    requestAnimationFrame(animate);
    if (desiredTarget && desiredSpherical) {
        camTarget.lerp(desiredTarget, 0.14);
        camSpherical.radius += (desiredSpherical.radius - camSpherical.radius) * 0.14;
        camSpherical.theta += (desiredSpherical.theta - camSpherical.theta) * 0.14;
        camSpherical.phi += (desiredSpherical.phi - camSpherical.phi) * 0.14;
        updateCameraPosition();
        if (camTarget.distanceTo(desiredTarget) < 0.05 && Math.abs(camSpherical.radius - desiredSpherical.radius) < 0.08) {
            desiredTarget = null;
            desiredSpherical = null;
        }
    }
    if (renderer && scene && camera) renderer.render(scene, camera);
}

async function load3dScene(forceRefresh = false) {
    const layer = document.getElementById('layer3dSelect').value;
    if (!forceRefresh && sceneData && layer === 'occupancy') {
        buildWarehouseScene(sceneData);
        return;
    }
    if (!forceRefresh && sceneData) {
        // Non-destructive overlay-only fetch when switching layers!
        const oRes = await fetch(overlayBase + '?layer=' + encodeURIComponent(layer));
        const oJson = await oRes.json();
        overlayData = (oJson.data || oJson).items || {};
        applyLayerColors();
        return;
    }
    const [sRes, oRes] = await Promise.all([
        fetch(sceneUrl),
        fetch(overlayBase + '?layer=' + encodeURIComponent(layer))
    ]);
    const [sJson, oJson] = await Promise.all([sRes.json(), oRes.json()]);
    sceneData = sJson.data || sJson;
    overlayData = (oJson.data || oJson).items || {};
    buildWarehouseScene(sceneData);
}

function toggle3dFullscreen() {
    const el = document.getElementById('wims3dStage');
    if (!document.fullscreenElement) el.requestFullscreen?.();
    else document.exitFullscreen?.();
}

async function runSmartSearch() {
    const q = document.getElementById('search3dInput').value.trim();
    const resBox = document.getElementById('search3dResults');
    const rstBtn = document.getElementById('resetSearch3dBtn');
    if (!q) { resBox.style.display = 'none'; rstBtn.classList.add('d-none'); return; }
    rstBtn.classList.remove('d-none');
    const res = await fetch(searchUrl + '?q=' + encodeURIComponent(q));
    const sData = await res.json();
    const rawItems = sData.data || sData;
    const items = Array.isArray(rawItems) ? rawItems : (rawItems.results || []);
    if (items.length === 0) {
        resBox.innerHTML = '<div class="p-3 text-muted fs-8 text-center">No matching racks, locations, or SKUs.</div>';
    } else {
        resBox.innerHTML = items.map(it => `
            <button type="button" class="wims3d-search-item" onclick='pickSearchResult(${JSON.stringify(it).replace(/'/g, "&#39;")})'>
                <div class="fw-bold text-primary">${escapeHtml(it.rack_code || '')} &middot; ${escapeHtml(it.location_code || '')}</div>
                <div class="text-muted">${escapeHtml(it.zone_name || '')}${it.sku ? ' · SKU: ' + escapeHtml(it.sku) : ''}</div>
            </button>`).join('');
    }
    resBox.style.display = 'block';
}

window.pickSearchResult = function(it) {
    document.getElementById('search3dResults').style.display = 'none';
    if (it.rack_id && rackGroups[it.rack_id]) {
        selectRack(it.rack_id, true);
    }
};

function resetSmartSearch() {
    document.getElementById('search3dInput').value = '';
    document.getElementById('search3dResults').style.display = 'none';
    document.getElementById('resetSearch3dBtn').classList.add('d-none');
    clearRackSelection();
    setCameraPreset('iso');
}

document.getElementById('layer3dSelect').addEventListener('change', () => load3dScene(false));
document.getElementById('search3dBtn').addEventListener('click', runSmartSearch);
document.getElementById('search3dInput').addEventListener('keydown', e => { if (e.key === 'Enter') runSmartSearch(); });

document.addEventListener('DOMContentLoaded', () => {
    if (initThree()) load3dScene(false);
});
</script>
<?= $this->endSection() ?>
