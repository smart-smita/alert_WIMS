<?php
use App\Services\Wims\WimsRoleService;

$activeTag  = $_SESSION['active_tag'] ?? 'WimsDashboard';
$userName   = $_SESSION['name'] ?? $_SESSION['username'] ?? $_SESSION['user_name'] ?? 'User';
$roleLabel  = WimsRoleService::roleLabel();
$standalone = WimsRoleService::isStandaloneWimsUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title><?= esc($title ?? 'WIMS - Warehouse Inventory Management System') ?></title>
    <link href="<?= base_url('assets/plugins/global/plugins.bundle.css') ?>" rel="stylesheet" type="text/css" />
    <link href="<?= base_url('assets/css/style.bundle.css') ?>" rel="stylesheet" type="text/css" />
    <style>
        :root {
            --wims-sidebar-bg: linear-gradient(180deg, #090d1e 0%, #0f172a 55%, #111b36 100%);
            --wims-sidebar-hover: rgba(99, 102, 241, 0.14);
            --wims-accent: linear-gradient(135deg, #3b82f6 0%, #6366f1 55%, #8b5cf6 100%);
            --wims-bg: #eef2f7;
            --wims-sidebar-w: 268px;
        }
        body {
            background-color: var(--wims-bg);
            background-image:
                radial-gradient(at 12% 10%, rgba(59, 130, 246, 0.08) 0px, transparent 42%),
                radial-gradient(at 88% 15%, rgba(16, 185, 129, 0.07) 0px, transparent 40%),
                radial-gradient(at 80% 90%, rgba(139, 92, 246, 0.07) 0px, transparent 45%);
            background-attachment: fixed;
            font-family: Inter, system-ui, -apple-system, sans-serif;
            color: #0f172a;
            margin: 0;
        }
        .wims-shell {
            display: flex;
            min-height: 100vh;
        }
        .wims-sidebar {
            width: var(--wims-sidebar-w);
            background: var(--wims-sidebar-bg);
            color: #cbd5e1;
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0;
            bottom: 0;
            left: 0;
            z-index: 1040;
            box-shadow: 6px 0 32px rgba(9, 13, 30, 0.28);
            border-right: 1px solid rgba(255, 255, 255, 0.06);
            transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .wims-brand {
            padding: 1.25rem 1.25rem 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            display: flex;
            align-items: center;
            gap: 0.85rem;
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.14), rgba(139, 92, 246, 0.08));
        }
        .wims-brand-icon {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: linear-gradient(135deg, #38bdf8 0%, #6366f1 55%, #a855f7 100%);
            color: #fff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            flex-shrink: 0;
            box-shadow: 0 8px 18px rgba(99, 102, 241, 0.45), inset 0 1px 1px rgba(255, 255, 255, 0.35);
            transform: perspective(200px) rotateY(-6deg);
        }
        .wims-sidebar-search {
            padding: 0.75rem 0.9rem 0.35rem;
        }
        .wims-sidebar-search input {
            background: rgba(255, 255, 255, 0.07);
            border: 1px solid rgba(255, 255, 255, 0.12);
            color: #f8fafc;
            border-radius: 10px;
            font-size: 0.82rem;
            padding: 0.45rem 0.75rem;
        }
        .wims-sidebar-search input::placeholder {
            color: #94a3b8;
        }
        .wims-sidebar-search input:focus {
            background: rgba(255, 255, 255, 0.11);
            border-color: #60a5fa;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.25);
            color: #ffffff;
        }
        .wims-nav {
            flex: 1;
            overflow-y: auto;
            padding: 0.5rem 0.75rem 1rem;
        }
        .wims-nav::-webkit-scrollbar { width: 5px; }
        .wims-nav::-webkit-scrollbar-thumb { background: rgba(148, 163, 184, 0.28); border-radius: 99px; }
        .wims-nav-label {
            font-size: 0.68rem;
            text-transform: uppercase;
            letter-spacing: 0.09em;
            color: #7dd3fc;
            padding: 0.6rem 0.75rem 0.35rem;
            font-weight: 800;
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }
        .wims-nav-link {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.6rem 0.85rem;
            border-radius: 10px;
            color: #cbd5e1;
            text-decoration: none;
            font-weight: 500;
            font-size: 0.89rem;
            margin-bottom: 0.22rem;
            transition: transform 0.15s ease, background 0.15s ease, color 0.15s ease, box-shadow 0.15s ease;
        }
        .wims-nav-link i {
            width: 20px;
            text-align: center;
            font-size: 0.95rem;
            color: #94a3b8;
            transition: color 0.15s ease, transform 0.15s ease;
        }
        .wims-nav-link:hover {
            background: var(--wims-sidebar-hover);
            color: #ffffff;
            transform: translateX(3px);
        }
        .wims-nav-link:hover i {
            color: #38bdf8;
        }
        .wims-nav-link.active {
            background: var(--wims-accent);
            color: #ffffff;
            font-weight: 600;
            box-shadow: 0 8px 18px rgba(99, 102, 241, 0.4), inset 0 1px 1px rgba(255, 255, 255, 0.28);
        }
        .wims-nav-link.active i {
            color: #ffffff;
            transform: scale(1.08);
        }
        .wims-sidebar-footer {
            padding: 0.95rem 1rem;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            background: rgba(15, 23, 42, 0.75);
            font-size: 0.8rem;
            color: #94a3b8;
        }
        .wims-main {
            flex: 1;
            margin-left: var(--wims-sidebar-w);
            display: flex;
            flex-direction: column;
            min-width: 0;
        }
        .wims-topbar {
            background: rgba(255, 255, 255, 0.86);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-bottom: 1px solid rgba(203, 213, 225, 0.75);
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);
            padding: 0.75rem 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            position: sticky;
            top: 0;
            z-index: 1020;
        }
        .wims-quick-pill {
            border-radius: 999px;
            padding: 0.35rem 0.8rem;
            font-size: 0.78rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .wims-quick-pill:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 14px rgba(15, 23, 42, 0.12);
        }
        .wims-content {
            flex: 1;
            padding: 1.5rem;
        }
        .wims-footer {
            background: rgba(255, 255, 255, 0.82);
            backdrop-filter: blur(8px);
            border-top: 1px solid #e2e8f0;
            padding: 0.85rem 1.5rem;
            font-size: 0.8rem;
            color: #64748b;
        }
        .wims-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(9, 13, 30, 0.6);
            backdrop-filter: blur(3px);
            z-index: 1035;
        }
        .wims-backdrop.show {
            display: block;
        }
        .card {
            background: rgba(255, 255, 255, 0.96);
            border: 1px solid rgba(226, 232, 240, 0.95);
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.05), 0 1px 2px rgba(15, 23, 42, 0.03);
            border-radius: 14px;
            transition: transform 0.18s ease, box-shadow 0.18s ease;
        }
        .card:hover {
            box-shadow: 0 12px 28px rgba(15, 23, 42, 0.08), 0 2px 4px rgba(15, 23, 42, 0.04);
        }
        .card-header {
            border-bottom: 1px solid #f1f5f9;
            background: transparent;
        }
        .btn-primary {
            background: linear-gradient(135deg, #3b82f6 0%, #6366f1 100%);
            border: none;
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%);
            box-shadow: 0 6px 16px rgba(79, 70, 229, 0.38);
        }
        .table thead th {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            font-weight: 700;
        }
        @media (max-width: 991.98px) {
            .wims-sidebar {
                transform: translateX(-100%);
            }
            .wims-sidebar.open {
                transform: translateX(0);
            }
            .wims-main {
                margin-left: 0;
            }
            .wims-content {
                padding: 1rem;
            }
        }
    </style>
</head>
<body>
<div class="wims-shell">
    <div id="wimsBackdrop" class="wims-backdrop"></div>

    <!-- Dedicated WIMS Sidebar -->
    <aside id="wimsSidebar" class="wims-sidebar">
        <div class="wims-brand">
            <span class="wims-brand-icon"><i class="fas fa-cubes"></i></span>
            <div>
                <div class="fw-bolder text-white fs-4 lh-1 tracking-tight">WIMS</div>
                <div class="text-info fw-semibold" style="font-size: 11px;">3D Warehouse &amp; Rack Suite</div>
            </div>
        </div>

        <div class="wims-sidebar-search">
            <input type="search" id="wimsNavFilter" class="form-control form-control-sm" placeholder="Filter menu (e.g. 3D, Safety, Billing)..." />
        </div>

        <nav class="wims-nav" id="wimsSidebarNav">
            <div class="wims-nav-label">Operations</div>
            <a class="wims-nav-link <?= $activeTag === 'WimsDashboard' ? 'active' : '' ?>" href="<?= base_url('wims') ?>">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsMap' ? 'active' : '' ?>" href="<?= base_url('wims/map') ?>">
                <i class="fas fa-map-marked-alt"></i>
                <span>Visual Map &amp; Elevation</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsVisual2D' ? 'active' : '' ?>" href="<?= base_url('wims/visual/2d') ?>">
                <i class="fas fa-vector-square"></i>
                <span>2D SVG Map</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsVisual3D' ? 'active' : '' ?>" href="<?= base_url('wims/visual/3d') ?>">
                <i class="fas fa-cube"></i>
                <span>3D Warehouse</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsLayoutEditor' ? 'active' : '' ?>" href="<?= base_url('wims/visual/editor') ?>">
                <i class="fas fa-drafting-compass"></i>
                <span>Layout Editor</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsInventory' ? 'active' : '' ?>" href="<?= base_url('wims/inventory') ?>">
                <i class="fas fa-boxes"></i>
                <span>Inventory &amp; Ledger</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsInvDashboard' ? 'active' : '' ?>" href="<?= base_url('wims/inv') ?>">
                <i class="fas fa-layer-group"></i>
                <span>Balances Engine</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsLedger' ? 'active' : '' ?>" href="<?= base_url('wims/inv/ledger') ?>">
                <i class="fas fa-book"></i>
                <span>Ledger History</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsAdjustments' ? 'active' : '' ?>" href="<?= base_url('wims/inv/adjustments') ?>">
                <i class="fas fa-sliders-h"></i>
                <span>Adjustments</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsCounts' ? 'active' : '' ?>" href="<?= base_url('wims/inv/counts') ?>">
                <i class="fas fa-clipboard-check"></i>
                <span>Cycle Counts</span>
            </a>

            <div class="wims-nav-label mt-3">Inbound Receiving</div>
            <a class="wims-nav-link <?= $activeTag === 'WimsReceivingExpected' ? 'active' : '' ?>" href="<?= base_url('wims/receiving/expected') ?>">
                <i class="fas fa-file-invoice"></i>
                <span>Expected Receipts</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsReceivingGate' ? 'active' : '' ?>" href="<?= base_url('wims/receiving/gate') ?>">
                <i class="fas fa-truck-loading"></i>
                <span>Gate Entry</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsReceivingGrn' ? 'active' : '' ?>" href="<?= base_url('wims/receiving/receive') ?>">
                <i class="fas fa-clipboard-list"></i>
                <span>Receive &amp; Inspect</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsPutaway' ? 'active' : '' ?>" href="<?= base_url('wims/receiving/putaway') ?>">
                <i class="fas fa-dolly"></i>
                <span>Putaway Scan</span>
            </a>

            <div class="wims-nav-label mt-3">Outbound Dispatch</div>
            <a class="wims-nav-link <?= $activeTag === 'WimsOutboundOrders' ? 'active' : '' ?>" href="<?= base_url('wims/outbound/orders') ?>">
                <i class="fas fa-shipping-fast"></i>
                <span>Dispatch Orders</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsOutboundPicking' ? 'active' : '' ?>" href="<?= base_url('wims/outbound/picking') ?>">
                <i class="fas fa-tasks"></i>
                <span>Pick Lists</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsOutboundPacking' ? 'active' : '' ?>" href="<?= base_url('wims/outbound/packing') ?>">
                <i class="fas fa-box-open"></i>
                <span>Packing &amp; Labels</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsOutboundLoading' ? 'active' : '' ?>" href="<?= base_url('wims/outbound/loading') ?>">
                <i class="fas fa-truck"></i>
                <span>Loading &amp; Gate-Out</span>
            </a>

            <div class="wims-nav-label mt-3">Handling Units</div>
            <a class="wims-nav-link <?= $activeTag === 'WimsHuList' ? 'active' : '' ?>" href="<?= base_url('wims/handling-units') ?>">
                <i class="fas fa-boxes"></i>
                <span>Handling Units</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsHuScan' ? 'active' : '' ?>" href="<?= base_url('wims/handling-units/scan') ?>">
                <i class="fas fa-qrcode"></i>
                <span>HU Scan &amp; Status</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsHuNesting' ? 'active' : '' ?>" href="<?= base_url('wims/handling-units/nesting') ?>">
                <i class="fas fa-layer-group"></i>
                <span>HU Nesting</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsHuLabels' ? 'active' : '' ?>" href="<?= base_url('wims/handling-units/labels') ?>">
                <i class="fas fa-print"></i>
                <span>HU Label Print</span>
            </a>

            <div class="wims-nav-label mt-3">Configuration</div>
            <a class="wims-nav-link <?= $activeTag === 'WimsWarehouses' ? 'active' : '' ?>" href="<?= base_url('wims/warehouses') ?>">
                <i class="fas fa-industry"></i>
                <span>Warehouse Master</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsClientSites' ? 'active' : '' ?>" href="<?= base_url('wims/warehouses/client-sites') ?>">
                <i class="fas fa-user-tie"></i>
                <span>Client &amp; Site Warehouses</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsWarehouseCategories' ? 'active' : '' ?>" href="<?= base_url('wims/warehouse-categories') ?>">
                <i class="fas fa-tags"></i>
                <span>Categories</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsHierarchy' ? 'active' : '' ?>" href="<?= base_url('wims/locations') ?>">
                <i class="fas fa-sitemap"></i>
                <span>Location Hierarchy</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsStructure' ? 'active' : '' ?>" href="<?= base_url('wims/structure') ?>">
                <i class="fas fa-cubes"></i>
                <span>Warehouses &amp; Racks</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsProducts' ? 'active' : '' ?>" href="<?= base_url('wims/catalogue') ?>">
                <i class="fas fa-barcode"></i>
                <span>Products &amp; Rules</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsExpiry' ? 'active' : '' ?>" href="<?= base_url('wims/expiry') ?>">
                <i class="fas fa-hourglass-half"></i>
                <span>Expiry Dashboard</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsFragile' ? 'active' : '' ?>" href="<?= base_url('wims/fragile') ?>">
                <i class="fas fa-wine-glass-alt"></i>
                <span>Fragile &amp; Hazardous</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsRecall' ? 'active' : '' ?>" href="<?= base_url('wims/recall-trace') ?>">
                <i class="fas fa-search-location"></i>
                <span>Recall Trace</span>
            </a>

            <div class="wims-nav-label mt-3">Clients &amp; Space</div>
            <a class="wims-nav-link <?= $activeTag === 'WimsClients' ? 'active' : '' ?>" href="<?= base_url('wims/clients') ?>">
                <i class="fas fa-handshake"></i>
                <span>Clients</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsContracts' ? 'active' : '' ?>" href="<?= base_url('wims/client-contracts') ?>">
                <i class="fas fa-file-contract"></i>
                <span>Contracts</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsAllocations' ? 'active' : '' ?>" href="<?= base_url('wims/space-allocations') ?>">
                <i class="fas fa-vector-square"></i>
                <span>Space Allocations</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsUtilisation' ? 'active' : '' ?>" href="<?= base_url('wims/client-utilisation') ?>">
                <i class="fas fa-chart-pie"></i>
                <span>Client Utilisation</span>
            </a>

            <div class="wims-nav-label mt-3">Compliance</div>
            <a class="wims-nav-link <?= $activeTag === 'WimsSafety' ? 'active' : '' ?>" href="<?= base_url('wims/safety') ?>">
                <i class="fas fa-shield-alt"></i>
                <span>Rack Safety</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsSafetyTemplates' ? 'active' : '' ?>" href="<?= base_url('wims/safety/templates') ?>">
                <i class="fas fa-tasks"></i>
                <span>Inspection Templates</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsSafetySchedule' ? 'active' : '' ?>" href="<?= base_url('wims/safety/schedule') ?>">
                <i class="fas fa-calendar-check"></i>
                <span>Inspection Schedule</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsSafetyExecute' ? 'active' : '' ?>" href="<?= base_url('wims/safety/execute') ?>">
                <i class="fas fa-mobile-alt"></i>
                <span>Execute Inspection</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsSafetyDamage' ? 'active' : '' ?>" href="<?= base_url('wims/safety/damage') ?>">
                <i class="fas fa-exclamation-triangle"></i>
                <span>Damage Reports</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsSafetyActions' ? 'active' : '' ?>" href="<?= base_url('wims/safety/actions') ?>">
                <i class="fas fa-wrench"></i>
                <span>Corrective Actions</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsSafetyMaintenance' ? 'active' : '' ?>" href="<?= base_url('wims/safety/maintenance') ?>">
                <i class="fas fa-tools"></i>
                <span>Maintenance &amp; Clear</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsSafetyHistory' ? 'active' : '' ?>" href="<?= base_url('wims/safety/history') ?>">
                <i class="fas fa-history"></i>
                <span>Rack Status History</span>
            </a>

            <div class="wims-nav-label mt-3">Operations Support</div>
            <a class="wims-nav-link <?= $activeTag === 'WimsOpsEquipment' ? 'active' : '' ?>" href="<?= base_url('wims/ops/equipment') ?>">
                <i class="fas fa-forklift"></i>
                <span>Equipment</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsOpsMaintCal' ? 'active' : '' ?>" href="<?= base_url('wims/ops/maintenance-calendar') ?>">
                <i class="fas fa-calendar-alt"></i>
                <span>Maintenance Calendar</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsOpsEmployees' ? 'active' : '' ?>" href="<?= base_url('wims/ops/employees') ?>">
                <i class="fas fa-id-badge"></i>
                <span>Employees</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsOpsShifts' ? 'active' : '' ?>" href="<?= base_url('wims/ops/shifts') ?>">
                <i class="fas fa-clock"></i>
                <span>Shifts</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsOpsAttendance' ? 'active' : '' ?>" href="<?= base_url('wims/ops/attendance') ?>">
                <i class="fas fa-user-check"></i>
                <span>Attendance</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsOpsCorrections' ? 'active' : '' ?>" href="<?= base_url('wims/ops/corrections') ?>">
                <i class="fas fa-user-edit"></i>
                <span>Corrections</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsOpsTasks' ? 'active' : '' ?>" href="<?= base_url('wims/ops/tasks') ?>">
                <i class="fas fa-clipboard-check"></i>
                <span>Task Board</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsOpsProductivity' ? 'active' : '' ?>" href="<?= base_url('wims/ops/productivity') ?>">
                <i class="fas fa-tachometer-alt"></i>
                <span>Productivity</span>
            </a>

            <div class="wims-nav-label mt-3">Billing &amp; Reports</div>
            <a class="wims-nav-link <?= $activeTag === 'WimsBillingRates' ? 'active' : '' ?>" href="<?= base_url('wims/billing/rate-cards') ?>">
                <i class="fas fa-file-invoice-dollar"></i>
                <span>Rate Cards &amp; Taxes</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsBillingInvoices' ? 'active' : '' ?>" href="<?= base_url('wims/billing/invoices') ?>">
                <i class="fas fa-receipt"></i>
                <span>Invoices &amp; Payments</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsBillingKpis' ? 'active' : '' ?>" href="<?= base_url('wims/billing/kpis') ?>">
                <i class="fas fa-chart-line"></i>
                <span>KPI Dashboard</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsBillingReports' ? 'active' : '' ?>" href="<?= base_url('wims/billing/reports') ?>">
                <i class="fas fa-file-export"></i>
                <span>Reports &amp; Export</span>
            </a>

            <div class="wims-nav-label mt-3">Security &amp; Tenancy</div>
            <a class="wims-nav-link <?= $activeTag === 'WimsCompanies' ? 'active' : '' ?>" href="<?= base_url('wims/companies') ?>">
                <i class="fas fa-building"></i>
                <span>Companies</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsUsers' ? 'active' : '' ?>" href="<?= base_url('wims/users') ?>">
                <i class="fas fa-users"></i>
                <span>Users &amp; Scopes</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsRoles' ? 'active' : '' ?>" href="<?= base_url('wims/roles') ?>">
                <i class="fas fa-user-lock"></i>
                <span>Roles &amp; Permissions</span>
            </a>
            <a class="wims-nav-link <?= $activeTag === 'WimsAuditLogs' ? 'active' : '' ?>" href="<?= base_url('wims/audit-logs') ?>">
                <i class="fas fa-clipboard-list"></i>
                <span>Audit Logs</span>
            </a>
        </nav>

        <div class="wims-sidebar-footer">
            <div class="fw-semibold text-white text-truncate"><?= esc($userName) ?></div>
            <div class="d-flex justify-content-between align-items-center mt-1">
                <span class="badge bg-primary bg-opacity-25 text-info"><?= esc($roleLabel) ?></span>
                <a href="<?= $standalone ? base_url('wims/logout') : base_url('Login/logout') ?>" class="text-danger text-decoration-none fw-semibold">Sign out</a>
            </div>
        </div>
    </aside>

    <!-- Main Workspace -->
    <div class="wims-main">
        <header class="wims-topbar">
            <div class="d-flex align-items-center gap-3 min-w-0">
                <button type="button" id="wimsMobileToggle" class="btn btn-sm btn-light d-lg-none">
                    <i class="fas fa-bars"></i>
                </button>
                <nav aria-label="breadcrumb" class="d-none d-sm-block">
                    <ol class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 mb-0">
                        <?= $this->renderSection('breadcrumb_title_li') ?>
                    </ol>
                </nav>
            </div>

            <div class="d-flex align-items-center gap-2 flex-wrap">
                <a href="<?= base_url('wims/visual/2d') ?>" class="wims-quick-pill d-none d-xl-inline-flex text-white" style="background:linear-gradient(135deg,#0ea5e9,#2563eb);">
                    <i class="fas fa-vector-square"></i> 2D Map
                </a>
                <a href="<?= base_url('wims/visual/3d') ?>" class="wims-quick-pill d-none d-md-inline-flex text-white" style="background:linear-gradient(135deg,#8b5cf6,#6366f1);">
                    <i class="fas fa-cube"></i> 3D View
                </a>
                <a href="<?= base_url('wims/billing/kpis') ?>" class="wims-quick-pill d-none d-xl-inline-flex text-white" style="background:linear-gradient(135deg,#10b981,#059669);">
                    <i class="fas fa-chart-line"></i> KPIs
                </a>
                <span class="badge badge-light-primary d-none d-md-inline-flex align-items-center gap-1 py-2 px-3 rounded-pill">
                    <i class="fas fa-user-shield fs-8"></i> <?= esc($roleLabel) ?>
                </span>
                <?php if (!$standalone): ?>
                    <a href="<?= base_url('Dashboard') ?>" class="btn btn-sm btn-light-dark">
                        <i class="fas fa-arrow-left me-1"></i> Back to ALERT
                    </a>
                <?php endif; ?>
            </div>
        </header>

        <main class="wims-content">
            <div class="container-fluid px-0">
                <?= $this->renderSection('main_body') ?>
            </div>
        </main>

        <footer class="wims-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>WIMS &mdash; Warehouse &amp; Rack Management System</span>
            <span>Unitglo Solutions</span>
        </footer>
    </div>
</div>

<?= $this->renderSection('modals_section') ?>

<script src="<?= base_url('assets/plugins/global/plugins.bundle.js') ?>"></script>
<script>
(function() {
    const sidebar = document.getElementById('wimsSidebar');
    const backdrop = document.getElementById('wimsBackdrop');
    const toggle = document.getElementById('wimsMobileToggle');
    function closeDrawer() {
        sidebar.classList.remove('open');
        backdrop.classList.remove('show');
    }
    if (toggle) {
        toggle.addEventListener('click', function() {
            sidebar.classList.toggle('open');
            backdrop.classList.toggle('show');
        });
    }
    if (backdrop) {
        backdrop.addEventListener('click', closeDrawer);
    }
    const navFilter = document.getElementById('wimsNavFilter');
    const navBox = document.getElementById('wimsSidebarNav');
    if (navFilter && navBox) {
        navFilter.addEventListener('input', function() {
            const q = this.value.trim().toLowerCase();
            navBox.querySelectorAll('.wims-nav-link').forEach(link => {
                const txt = link.textContent.toLowerCase();
                link.style.display = (!q || txt.includes(q)) ? 'flex' : 'none';
            });
        });
    }
})();
</script>
<?= $this->renderSection('javascript_section') ?>
</body>
</html>

