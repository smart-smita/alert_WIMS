<?php

namespace Config;

// Create a new instance of our RouteCollection class.
$routes = Services::routes();

// Load the system's routing file first, so that the app and ENVIRONMENT
// can override as needed.
if (file_exists(SYSTEMPATH . 'Config/Routes.php')) {
    require SYSTEMPATH . 'Config/Routes.php';
}

/*
 * --------------------------------------------------------------------
 * Router Setup
 * --------------------------------------------------------------------
 */
$routes->setDefaultNamespace('App\Controllers');
$routes->setDefaultController('Home');
$routes->setDefaultMethod('index');
$routes->setTranslateURIDashes(false);
$routes->set404Override();
$routes->setAutoRoute(true);

// changes on 1/10/25 by darsh: added filter to the routes
$routes->get('admin/dashboard', 'Admin::dashboard', ['filter' => 'authfilter:super_admin,admin']);
$routes->get('Cluster manager/dashboard', 'Cluster manager::dashboard', ['filter' => 'authfilter:cluster_manager,admin,higher_authority,super_admin']);
$routes->get('wh_manager/reports', 'WHManager::viewReports', ['filter' => 'authfilter:wh_manager,cluster_manager,admin,higher_authority,super_admin']);
$routes->get('Masters/Audit_final_structure/reaudit/(:num)/(:num)', 'Masters\Audit_final_structure::reaudit/$1/$2');

/*
 * --------------------------------------------------------------------
 * Route Definitions
 * --------------------------------------------------------------------
 */

// changes on 1/10/25 by darsh: added filter to the routes
// We get a performance increase by specifying the default
// route since we don't have to scan directories.
$routes->get('/', 'Login');
$routes->get('/ci/', 'Login');

// Profile routes
$routes->get('/profile', 'Profile::index');
$routes->post('/profile/update-password', 'Profile::updatePassword');
$routes->post('/profile/get-auditor-analytics', 'Profile::getAuditorAnalytics');
$routes->get('/profile/get-auditor-analytics', 'Profile::getAuditorAnalytics');

// Navbar Notification Routes
$routes->get('notifications/navbar', 'Notifications::getNavbarNotifications');
$routes->post('notifications/mark_read/(:num)', 'Notifications::markAsRead/$1');
$routes->get('notifications/read_and_go/(:num)', 'Notifications::readAndGo/$1');
$routes->post('notifications/mark_all_read', 'Notifications::markAllAsRead');

// Automated NC Review Reminder Cron Route
$routes->add('Cron/pendingNcReviewReminder', 'Cron::pendingNcReviewReminder');
//$routes->get('/staff_role', 'Masters\Staff_role::index');
$routes->post('Masters/Client_nc_tracker/update_nc_status', 'Masters\Client_nc_tracker::update_nc_status');
// NEW CHANGES: OE tracker status update endpoint
$routes->post('Masters/Oe_nc_tracker/update_status', 'Masters\Oe_nc_tracker::update_status');
// NEW CHANGES: Inplant tracker status update endpoint
$routes->post('Masters/Inplant_nc_tracker/update_nc_status', 'Masters\Inplant_nc_tracker::update_nc_status');
// NEW CHANGES: FM tracker status update endpoint
$routes->post('Masters/Fm_nc_tracker/update_nc_status', 'Masters\Fm_nc_tracker::update_nc_status');

// HSE Audit Question Master export routes
$routes->add('Masters/Audit_question_master/export_csv', 'Masters\Audit_question_master::export_csv');
$routes->add('Masters/Audit_question_master/download_pdf', 'Masters\Audit_question_master::download_pdf');

// Location Hierarchy AJAX endpoints
$routes->post('Masters/LocationHierarchy/getRegionsByCountry', 'Masters\LocationHierarchy::getRegionsByCountry');
$routes->post('Masters/LocationHierarchy/getClustersByRegion', 'Masters\LocationHierarchy::getClustersByRegion');
$routes->post('Masters/LocationHierarchy/getLocationsByCluster', 'Masters\LocationHierarchy::getLocationsByCluster');
$routes->post('Masters/LocationHierarchy/validateHierarchy', 'Masters\LocationHierarchy::validateHierarchy');
$routes->get('Masters/LocationHierarchy/getUserHierarchy/(:num)', 'Masters\LocationHierarchy::getUserHierarchy/$1');

// Admin Migration Routes (admin only)
$routes->get('Admin/DataMigration', 'Admin\DataMigration::index');
$routes->post('Admin/DataMigration/runMigration', 'Admin\DataMigration::runMigration');

// Admin ACL Test Routes (admin only)
$routes->get('Admin/ACLTest', 'Admin\ACLTest::index');
$routes->get('Admin/ACLTest/testUserAccess/(:num)', 'Admin\ACLTest::testUserAccess/$1');

// Structure Audit ACL Test Routes (admin only)
$routes->get('Admin/StructureAuditACLTest', 'Admin\StructureAuditACLTest::index');
$routes->get('Admin/StructureAuditACLTest/testUserStructureAccess/(:num)', 'Admin\StructureAuditACLTest::testUserStructureAccess/$1');
$routes->get('Admin/StructureAuditACLTest/simulateClusterManagerAccess', 'Admin\StructureAuditACLTest::simulateClusterManagerAccess');

// Debug Routes (temporary)
$routes->get('Debug/ACLDebug', 'Debug\ACLDebug::index');
$routes->get('Debug/ACLDebug/testClientNCTracker', 'Debug\ACLDebug::testClientNCTracker');

// Structure Audit Routes with ACL filtering
$routes->group('Masters', ['filter' => 'structure_audit_acl'], function ($routes) {
    $routes->match(['get', 'post'], 'Audit_template/save_details/(:any)', 'Masters\Audit_template::save_details/$1');
    $routes->match(['get', 'post'], 'Audit_template/importExcel', 'Masters\Audit_template::importExcel');
    $routes->match(['get', 'post'], 'Audit_template/importHSE_Excel', 'Masters\Audit_template::importHSE_Excel');
    $routes->match(['get', 'post'], 'Audit_template/importNormal_Excel', 'Masters\Audit_template::importNormal_Excel');
    $routes->match(['get', 'post'], 'Audit_final_structure/save_details/(:any)', 'Masters\Audit_final_structure::save_details/$1');
    $routes->match(['get', 'post'], 'Audit_final_structure/reaudit/(:any)/(:any)', 'Masters\Audit_final_structure::reaudit/$1/$2');
    $routes->post('Hse_audit/get_categories_by_region', 'Masters\Hse_audit::get_categories_by_region');
    $routes->post('Hse_audit/get_subcategories_by_region_and_category', 'Masters\Hse_audit::get_subcategories_by_region_and_category');
    $routes->post('Hse_audit/get_clients_by_region_category_subcategory', 'Masters\Hse_audit::get_clients_by_region_category_subcategory');
    $routes->post('Hse_audit/get_audit_questions_ajax', 'Masters\Hse_audit::get_audit_questions_ajax');
    $routes->match(['get', 'post'], 'Hse_audit/validate_gemba_site', 'Masters\Hse_audit::validate_gemba_site');
});

// Admin only
$routes->group('admin', ['filter' => 'authfilter:super_admin,admin'], function ($routes) {
    $routes->get('dashboard', 'Admin::dashboard');
    $routes->get('users', 'Admin::manageUsers');
    
    // Email Settings
    $routes->get('settings/email-settings', 'Admin\EmailSettings::index');
    $routes->post('settings/email-settings/save', 'Admin\EmailSettings::save');
    $routes->post('settings/email-settings/test', 'Admin\EmailSettings::testEmail');

    // Cron Settings Routes
    $routes->get('settings/cron-settings', 'Admin\CronSettings::index');
    $routes->post('settings/cron-settings/toggle', 'Admin\CronSettings::toggleStatus');
});

// Higher Authority
$routes->group('higher', ['filter' => 'authfilter:super_admin,admin,higher_authority'], function ($routes) {
    $routes->get('dashboard', 'HigherAuthority::dashboard');
});

// NC Tracker (cluster manager only + higher roles)
$routes->group('nc-tracker', ['filter' => 'authfilter:super_admin,admin,higher_authority,cluster_manager'], function ($routes) {
    $routes->get('/', 'NcTracker::index');
    $routes->get('view/(:num)', 'NcTracker::view/$1');
    $routes->post('update/(:num)', 'NcTracker::update/$1');
});


// WH Manager (read-only)
$routes->group('wh_manager', ['filter' => 'authfilter:super_admin,admin,higher_authority,cluster_manager,wh_manager'], function ($routes) {
    $routes->get('dashboard', 'WHManager::dashboard');
    $routes->get('reports', 'WHManager::viewReports');
});

// Gemba Audit routes
$routes->group('gemba-audit', ['namespace' => 'App\Controllers\Masters', 'filter' => 'authfilter:admin,super_admin,auditor,higher_authority,highter_authority,cluster_manager,account_manager'], static function ($routes) {
    $routes->get('/', 'GembaAudit::index');
    $routes->get('table_ajax', 'GembaAudit::table_ajax');
    $routes->match(['get', 'post'], 'create', 'GembaAudit::create');
    $routes->match(['get', 'post'], 'edit/(:num)', 'GembaAudit::edit/$1');
    $routes->get('view/(:num)', 'GembaAudit::view/$1');
    $routes->get('delete/(:num)', 'GembaAudit::delete/$1');
    $routes->get('cascading-dropdown', 'GembaAudit::cascadingDropdown');
    $routes->get('getSiteDetails', 'GembaAudit::getSiteDetails');
    $routes->match(['get', 'post'], 'get_sites_by_region', 'GembaAudit::get_sites_by_region');
    $routes->get('gemba_export', 'GembaAudit::gemba_export');
    $routes->match(['get', 'post'], 'import', 'GembaAudit::import');
    $routes->get('download_error_report', 'GembaAudit::downloadErrorReport');
    $routes->get('download_sample', 'GembaAudit::downloadSample');
});

// Gemba Sites Master routes (Admin and Auditor)
$routes->group('gemba-sites', ['namespace' => 'App\Controllers\Masters', 'filter' => 'authfilter:admin,super_admin,auditor,higher_authority,highter_authority,cluster_manager,account_manager'], static function ($routes) {
    $routes->get('/', 'GembaSites::index');
    $routes->get('table_ajax', 'GembaSites::table_ajax');
    $routes->match(['get', 'post'], 'create', 'GembaSites::create');
    $routes->match(['get', 'post'], 'edit/(:num)', 'GembaSites::edit/$1');
    $routes->get('delete/(:num)', 'GembaSites::delete/$1');
});

// Gemba Dashboard
$routes->group('gemba-dashboard', ['namespace' => 'App\Controllers\Customer', 'filter' => 'authfilter:admin,super_admin,auditor,higher_authority,highter_authority,cluster_manager,account_manager'], static function ($routes) {
    $routes->get('/', 'Gemba_Dashboard::index');
    $routes->match(['get', 'post'], 'get_data', 'Gemba_Dashboard::get_data');
    $routes->match(['get', 'post'], 'get_aging_data', 'Gemba_Dashboard::get_aging_data');
    $routes->get('export_gemba', 'Gemba_Dashboard::export_gemba');
    $routes->get('export_aging', 'Gemba_Dashboard::export_aging');
});

// Software Documentation Routes
$routes->group('software-documentation', ['namespace' => 'App\Controllers\Masters', 'filter' => 'authfilter:admin,super_admin,auditor,higher_authority,cluster_manager,account_manager'], static function ($routes) {
    $routes->get('/', 'SoftwareDocumentation::index');
    $routes->get('create', 'SoftwareDocumentation::create');
    $routes->post('store', 'SoftwareDocumentation::store');
    $routes->get('edit/(:num)', 'SoftwareDocumentation::edit/$1');
    $routes->post('update/(:num)', 'SoftwareDocumentation::update/$1');
    $routes->get('view/(:num)', 'SoftwareDocumentation::view/$1');
    $routes->get('download/(:num)', 'SoftwareDocumentation::download/$1');
    $routes->get('download/(:num)/(:num)', 'SoftwareDocumentation::download/$1/$2');
    $routes->get('delete/(:num)', 'SoftwareDocumentation::delete/$1');
    $routes->get('restore/(:num)', 'SoftwareDocumentation::restore/$1');
});

// Software Definitions Routes (Knowledge Base)
$routes->group('software-definitions', ['namespace' => 'App\Controllers\Masters', 'filter' => 'authfilter:admin,super_admin,auditor,higher_authority,cluster_manager,account_manager'], static function ($routes) {
    $routes->get('/', 'SoftwareDefinitions::index');
    $routes->get('create', 'SoftwareDefinitions::create');
    $routes->post('store', 'SoftwareDefinitions::store');
    $routes->get('edit/(:num)', 'SoftwareDefinitions::edit/$1');
    $routes->post('update/(:num)', 'SoftwareDefinitions::update/$1');
    $routes->get('view/(:num)', 'SoftwareDefinitions::view/$1');
    $routes->get('delete/(:num)', 'SoftwareDefinitions::delete/$1');
    $routes->get('export/csv', 'SoftwareDefinitions::exportCsv');
    $routes->get('print', 'SoftwareDefinitions::printView');
});

// Reports - RT-WeeklyML (Weekly Gemba Update)
$routes->group('Reports', ['namespace' => 'App\Controllers\Reports', 'filter' => 'authfilter:admin,super_admin,auditor,higher_authority,highter_authority'], static function ($routes) {
    $routes->get('RtWeeklyMl', 'RtWeeklyMl::index');
    $routes->match(['get', 'post'], 'RtWeeklyMl/get_report_data', 'RtWeeklyMl::get_report_data');
    $routes->get('RtWeeklyMl/export_excel', 'RtWeeklyMl::export_excel');
    $routes->get('RtWeeklyMl/export_csv', 'RtWeeklyMl::export_csv');
    $routes->post('RtWeeklyMl/send_report_email', 'RtWeeklyMl::send_report_email');
});

// Warehouse Inventory Management System (WIMS)
$routes->group('wims', ['namespace' => 'App\Controllers\Wims', 'filter' => 'authfilter'], static function ($routes) {
    $routes->get('/', 'Dashboard::index');
    $routes->post('seed-demo', 'Dashboard::seedDemo');

    $routes->get('map', 'Map::index');
    $routes->get('map/rack/(:num)', 'Map::rackDetails/$1');
    $routes->post('map/save-layout', 'Map::saveLayout');

    $routes->get('structure', 'Structure::index');
    $routes->post('structure/warehouse', 'Structure::storeWarehouse');
    $routes->post('structure/zone', 'Structure::storeZone');
    $routes->post('structure/rack', 'Structure::storeRack');

    $routes->get('products', 'Products::index');
    $routes->post('products/store', 'Products::store');

    $routes->get('inventory', 'Inventory::index');
    $routes->post('inventory/receive', 'Inventory::receive');
    $routes->post('inventory/transfer', 'Inventory::transfer');
    $routes->post('inventory/dispatch', 'Inventory::dispatch');

    $routes->get('safety', 'Safety::index');
    $routes->post('safety/store', 'Safety::store');
    $routes->post('safety/clear/(:num)', 'Safety::clear/$1');
});

// WIMS Security Web Routes
$routes->get('wims/login', 'Wims\SecurityAuth::loginForm', ['filter' => 'wims_ratelimit:20']);
$routes->post('wims/login', 'Wims\SecurityAuth::attempt', ['filter' => 'wims_ratelimit:10']);
$routes->get('wims/logout', 'Wims\SecurityAuth::logout');

$routes->group('wims', ['namespace' => 'App\Controllers\Wims', 'filter' => ['wims_auth', 'wims_tenant']], static function ($routes) {
    $routes->get('companies', 'Companies::index', ['filter' => 'wims_permit:companies.company.view']);
    $routes->post('companies/store', 'Companies::store', ['filter' => 'wims_permit:companies.company.create']);
    $routes->post('companies/deactivate/(:num)', 'Companies::deactivate/$1', ['filter' => 'wims_permit:companies.company.deactivate']);

    $routes->get('users', 'Users::index', ['filter' => 'wims_permit:users.user.view']);
    $routes->post('users/store', 'Users::store', ['filter' => 'wims_permit:users.user.create']);
    $routes->post('users/deactivate/(:num)', 'Users::deactivate/$1', ['filter' => 'wims_permit:users.user.deactivate']);

    $routes->get('roles', 'Roles::index', ['filter' => 'wims_permit:roles.role.view']);
    $routes->post('roles/permissions/(:num)', 'Roles::updatePermissions/$1', ['filter' => 'wims_permit:roles.role.update']);

    $routes->get('audit-logs', 'AuditLogs::index', ['filter' => 'wims_permit:audit.log.view']);

    $routes->get('warehouse-categories', 'WarehouseCategories::index', ['filter' => 'wims_permit:warehouses.warehouse.view']);
    $routes->post('warehouse-categories/store', 'WarehouseCategories::store', ['filter' => 'wims_permit:warehouses.warehouse.create']);
    $routes->post('warehouse-categories/update/(:num)', 'WarehouseCategories::update/$1', ['filter' => 'wims_permit:warehouses.warehouse.update']);

    $routes->get('warehouses', 'Warehouses::index', ['filter' => 'wims_permit:warehouses.warehouse.view']);
    $routes->get('warehouses/create', 'Warehouses::createForm', ['filter' => 'wims_permit:warehouses.warehouse.create']);
    $routes->post('warehouses/store', 'Warehouses::store', ['filter' => 'wims_permit:warehouses.warehouse.create']);
    $routes->get('warehouses/edit/(:num)', 'Warehouses::editForm/$1', ['filter' => 'wims_permit:warehouses.warehouse.update']);
    $routes->post('warehouses/update/(:num)', 'Warehouses::update/$1', ['filter' => 'wims_permit:warehouses.warehouse.update']);
    $routes->get('warehouses/view/(:num)', 'Warehouses::view/$1', ['filter' => 'wims_permit:warehouses.warehouse.view']);
    $routes->post('warehouses/measurements/(:num)', 'Warehouses::saveMeasurements/$1', ['filter' => 'wims_permit:warehouses.warehouse.update']);
    $routes->post('warehouses/load-limits/(:num)', 'Warehouses::saveLoadLimits/$1', ['filter' => 'wims_permit:warehouses.warehouse.update']);
    $routes->post('warehouses/documents/(:num)', 'Warehouses::uploadDocument/$1', ['filter' => 'wims_permit:warehouses.warehouse.update']);
    $routes->post('warehouses/deactivate/(:num)', 'Warehouses::deactivate/$1', ['filter' => 'wims_permit:warehouses.warehouse.update']);
    $routes->get('warehouses/client-sites', 'Warehouses::clientSites', ['filter' => 'wims_permit:warehouses.warehouse.view']);
    $routes->post('warehouses/assign-client-site/(:num)', 'Warehouses::assignClientSite/$1', ['filter' => 'wims_permit:warehouses.warehouse.update']);
    $routes->post('warehouses/sync-alert-clients', 'Warehouses::syncAlertClients', ['filter' => 'wims_permit:warehouses.warehouse.create']);

    $routes->get('locations', 'Locations::tree', ['filter' => 'wims_permit:racks.rack.view']);
    $routes->post('locations/zone', 'Locations::storeZone', ['filter' => 'wims_permit:racks.rack.create']);
    $routes->post('locations/aisle', 'Locations::storeAisle', ['filter' => 'wims_permit:racks.rack.create']);
    $routes->post('locations/rack-row', 'Locations::storeRackRow', ['filter' => 'wims_permit:racks.rack.create']);
    $routes->post('locations/generate-rack', 'Locations::generateRack', ['filter' => 'wims_permit:racks.rack.create']);
    $routes->get('locations/rack/(:num)', 'Locations::rackDetail/$1', ['filter' => 'wims_permit:racks.rack.view']);
    $routes->get('locations/labels/(:num)', 'Locations::labels/$1', ['filter' => 'wims_permit:racks.rack.view']);
    $routes->get('locations/position', 'Locations::positionDetail', ['filter' => 'wims_permit:racks.rack.view']);
    $routes->get('locations/position/(:segment)', 'Locations::positionDetail/$1', ['filter' => 'wims_permit:racks.rack.view']);

    $routes->get('clients', 'Clients::index', ['filter' => 'wims_permit:clients.client.view']);
    $routes->post('clients/store', 'Clients::store', ['filter' => 'wims_permit:clients.client.create']);
    $routes->get('client-contracts', 'Clients::contracts', ['filter' => 'wims_permit:clients.client.view']);
    $routes->post('client-contracts/store', 'Clients::storeContract', ['filter' => 'wims_permit:clients.client.create']);
    $routes->get('space-allocations', 'Clients::allocations', ['filter' => 'wims_permit:allocations.space.view']);
    $routes->post('space-allocations/store', 'Clients::storeAllocation', ['filter' => 'wims_permit:allocations.space.create']);
    $routes->get('client-utilisation', 'Clients::utilisation', ['filter' => 'wims_permit:allocations.space.view']);

    $routes->get('visual/2d', 'VisualWarehouse::map2d', ['filter' => 'wims_permit:racks.rack.view']);
    $routes->get('visual/3d', 'VisualWarehouse::view3d', ['filter' => 'wims_permit:racks.rack.view']);
    $routes->get('visual/editor', 'VisualWarehouse::editor', ['filter' => 'wims_permit:warehouses.warehouse.update']);

    $routes->get('catalogue', 'ProductCatalogue::index', ['filter' => 'wims_permit:products.product.view']);
    $routes->post('catalogue/store', 'ProductCatalogue::store', ['filter' => 'wims_permit:products.product.create']);
    $routes->post('catalogue/rules/(:num)', 'ProductCatalogue::saveRules/$1', ['filter' => 'wims_permit:products.product.update']);
    $routes->get('expiry', 'ProductCatalogue::expiryDashboard', ['filter' => 'wims_permit:inventory.stock.view']);
    $routes->post('expiry/batch', 'ProductCatalogue::storeBatch', ['filter' => 'wims_permit:products.product.create']);
    $routes->post('expiry/threshold', 'ProductCatalogue::saveThreshold', ['filter' => 'wims_permit:products.product.update']);
    $routes->get('fragile', 'ProductCatalogue::fragile', ['filter' => 'wims_permit:products.product.view']);
    $routes->get('recall-trace', 'ProductCatalogue::recallTrace', ['filter' => 'wims_permit:inventory.stock.view']);
    $routes->get('recall-trace/(:num)', 'ProductCatalogue::recallTrace/$1', ['filter' => 'wims_permit:inventory.stock.view']);

    $routes->get('inv', 'InventoryEngine::dashboard', ['filter' => 'wims_permit:inventory.stock.view']);
    $routes->get('inv/ledger', 'InventoryEngine::ledger', ['filter' => 'wims_permit:inventory.stock.view']);
    $routes->get('inv/transfer', 'InventoryEngine::transferForm', ['filter' => 'wims_permit:inventory.transfer.create']);
    $routes->post('inv/transfer', 'InventoryEngine::executeTransfer', ['filter' => 'wims_permit:inventory.transfer.create']);
    $routes->get('inv/adjustments', 'InventoryEngine::adjustments', ['filter' => 'wims_permit:inventory.stock.view']);
    $routes->post('inv/adjustments/request', 'InventoryEngine::requestAdjustment', ['filter' => 'wims_permit:inventory.adjustment.create']);
    $routes->post('inv/adjustments/approve/(:num)', 'InventoryEngine::approveAdjustment/$1', ['filter' => 'wims_permit:inventory.adjustment.approve']);
    $routes->get('inv/counts', 'InventoryEngine::counts', ['filter' => 'wims_permit:inventory.stock.view']);
    $routes->post('inv/counts/store', 'InventoryEngine::storeCount', ['filter' => 'wims_permit:inventory.adjustment.create']);

    $routes->get('receiving/expected', 'Receiving::expected', ['filter' => 'wims_permit:inventory.receipt.create']);
    $routes->post('receiving/expected/store', 'Receiving::storeExpected', ['filter' => 'wims_permit:inventory.receipt.create']);
    $routes->get('receiving/gate', 'Receiving::gate', ['filter' => 'wims_permit:inventory.receipt.create']);
    $routes->post('receiving/gate/store', 'Receiving::storeGate', ['filter' => 'wims_permit:inventory.receipt.create']);
    $routes->get('receiving/receive', 'Receiving::receive', ['filter' => 'wims_permit:inventory.receipt.create']);
    $routes->post('receiving/grn/start', 'Receiving::startGrn', ['filter' => 'wims_permit:inventory.receipt.create']);
    $routes->post('receiving/grn/inspect', 'Receiving::inspectItem', ['filter' => 'wims_permit:inventory.receipt.create']);
    $routes->get('receiving/putaway', 'Receiving::putaway', ['filter' => 'wims_permit:inventory.receipt.create']);
    $routes->post('receiving/putaway/confirm/(:num)', 'Receiving::confirmPutaway/$1', ['filter' => 'wims_permit:inventory.receipt.create']);

    $routes->get('outbound/orders', 'Outbound::orders', ['filter' => 'wims_permit:inventory.stock.view']);
    $routes->post('outbound/orders/store', 'Outbound::storeOrder', ['filter' => 'wims_permit:inventory.dispatch.create']);
    $routes->post('outbound/allocate/(:num)', 'Outbound::allocate/$1', ['filter' => 'wims_permit:inventory.dispatch.create']);
    $routes->get('outbound/picking', 'Outbound::picking', ['filter' => 'wims_permit:inventory.dispatch.create']);
    $routes->post('outbound/pick/(:num)', 'Outbound::confirmPick/$1', ['filter' => 'wims_permit:inventory.dispatch.create']);
    $routes->get('outbound/packing', 'Outbound::packing', ['filter' => 'wims_permit:inventory.dispatch.create']);
    $routes->post('outbound/pack/(:num)', 'Outbound::packOrder/$1', ['filter' => 'wims_permit:inventory.dispatch.create']);
    $routes->get('outbound/loading', 'Outbound::loading', ['filter' => 'wims_permit:inventory.dispatch.create']);
    $routes->post('outbound/load/(:num)', 'Outbound::loadVehicle/$1', ['filter' => 'wims_permit:inventory.dispatch.create']);
    $routes->post('outbound/gate-out/(:num)', 'Outbound::gateOut/$1', ['filter' => 'wims_permit:inventory.dispatch.create']);
    $routes->get('outbound/document/(:num)', 'Outbound::document/$1', ['filter' => 'wims_permit:inventory.stock.view']);

    $routes->get('handling-units', 'HandlingUnits::index', ['filter' => 'wims_permit:hu.unit.view']);
    $routes->post('handling-units/store', 'HandlingUnits::store', ['filter' => 'wims_permit:hu.unit.create']);
    $routes->post('handling-units/(:num)/content', 'HandlingUnits::addContent/$1', ['filter' => 'wims_permit:hu.unit.create']);
    $routes->get('handling-units/scan', 'HandlingUnits::scan', ['filter' => 'wims_permit:hu.unit.scan']);
    $routes->post('handling-units/scan', 'HandlingUnits::processScan', ['filter' => 'wims_permit:hu.unit.scan']);
    $routes->get('handling-units/(:num)/timeline', 'HandlingUnits::timeline/$1', ['filter' => 'wims_permit:hu.unit.view']);
    $routes->get('handling-units/nesting', 'HandlingUnits::nesting', ['filter' => 'wims_permit:hu.unit.pack']);
    $routes->post('handling-units/pack', 'HandlingUnits::pack', ['filter' => 'wims_permit:hu.unit.pack']);
    $routes->post('handling-units/unpack', 'HandlingUnits::unpack', ['filter' => 'wims_permit:hu.unit.pack']);
    $routes->get('handling-units/labels', 'HandlingUnits::labels', ['filter' => 'wims_permit:hu.label.print']);
    $routes->post('handling-units/labels/print', 'HandlingUnits::printLabel', ['filter' => 'wims_permit:hu.label.print']);

    $routes->get('safety/templates', 'RackSafety::templates', ['filter' => 'wims_permit:racks.safety.view']);
    $routes->post('safety/templates/store', 'RackSafety::storeTemplate', ['filter' => 'wims_permit:racks.safety.inspect']);
    $routes->get('safety/schedule', 'RackSafety::schedule', ['filter' => 'wims_permit:racks.safety.view']);
    $routes->post('safety/schedule/store', 'RackSafety::storeSchedule', ['filter' => 'wims_permit:racks.safety.inspect']);
    $routes->get('safety/execute', 'RackSafety::execute', ['filter' => 'wims_permit:racks.safety.inspect']);
    $routes->get('safety/damage', 'RackSafety::damage', ['filter' => 'wims_permit:racks.safety.view']);
    $routes->post('safety/damage/store', 'RackSafety::storeDamage', ['filter' => 'wims_permit:racks.safety.report_damage']);
    $routes->get('safety/actions', 'RackSafety::actions', ['filter' => 'wims_permit:racks.safety.view']);
    $routes->get('safety/maintenance', 'RackSafety::maintenance', ['filter' => 'wims_permit:racks.safety.view']);
    $routes->post('safety/maintenance/store', 'RackSafety::storeMaintenance', ['filter' => 'wims_permit:racks.safety.maintenance']);
    $routes->post('safety/maintenance/(:num)/complete', 'RackSafety::completeMaintenance/$1', ['filter' => 'wims_permit:racks.safety.maintenance']);
    $routes->post('safety/rack/(:num)/clear', 'RackSafety::clearBlock/$1', ['filter' => 'wims_permit:racks.safety.clear']);
    $routes->get('safety/history', 'RackSafety::history', ['filter' => 'wims_permit:racks.safety.view']);

    $routes->get('ops/equipment', 'OperationsSupport::equipment', ['filter' => 'wims_permit:ops.equipment.view']);
    $routes->post('ops/equipment/store', 'OperationsSupport::storeEquipment', ['filter' => 'wims_permit:ops.equipment.manage']);
    $routes->get('ops/maintenance-calendar', 'OperationsSupport::maintenanceCalendar', ['filter' => 'wims_permit:ops.equipment.view']);
    $routes->post('ops/maintenance-calendar/store', 'OperationsSupport::storeMaintenancePlan', ['filter' => 'wims_permit:ops.equipment.manage']);
    $routes->get('ops/employees', 'OperationsSupport::employees', ['filter' => 'wims_permit:ops.people.view']);
    $routes->post('ops/employees/store', 'OperationsSupport::storeEmployee', ['filter' => 'wims_permit:ops.people.manage']);
    $routes->get('ops/shifts', 'OperationsSupport::shifts', ['filter' => 'wims_permit:ops.people.view']);
    $routes->post('ops/shifts/store', 'OperationsSupport::storeShift', ['filter' => 'wims_permit:ops.people.manage']);
    $routes->get('ops/attendance', 'OperationsSupport::attendance', ['filter' => 'wims_permit:ops.people.view']);
    $routes->post('ops/attendance/checkin', 'OperationsSupport::checkIn', ['filter' => 'wims_permit:ops.attendance.checkin']);
    $routes->post('ops/attendance/checkout', 'OperationsSupport::checkOut', ['filter' => 'wims_permit:ops.attendance.checkin']);
    $routes->get('ops/corrections', 'OperationsSupport::corrections', ['filter' => 'wims_permit:ops.people.view']);
    $routes->post('ops/corrections/store', 'OperationsSupport::storeCorrection', ['filter' => 'wims_permit:ops.attendance.checkin']);
    $routes->post('ops/corrections/(:num)/approve', 'OperationsSupport::approveCorrection/$1', ['filter' => 'wims_permit:ops.attendance.approve']);
    $routes->get('ops/tasks', 'OperationsSupport::tasks', ['filter' => 'wims_permit:ops.task.view']);
    $routes->post('ops/tasks/store', 'OperationsSupport::storeTask', ['filter' => 'wims_permit:ops.task.manage']);
    $routes->get('ops/productivity', 'OperationsSupport::productivity', ['filter' => 'wims_permit:ops.task.view']);

    $routes->get('billing/rate-cards', 'BillingReports::rateCards', ['filter' => 'wims_permit:billing.rate.view']);
    $routes->post('billing/rate-cards/store', 'BillingReports::storeRateCard', ['filter' => 'wims_permit:billing.rate.manage']);
    $routes->post('billing/taxes/store', 'BillingReports::storeTax', ['filter' => 'wims_permit:billing.rate.manage']);
    $routes->get('billing/invoices', 'BillingReports::invoices', ['filter' => 'wims_permit:billing.invoice.view']);
    $routes->post('billing/invoices/generate', 'BillingReports::generateInvoice', ['filter' => 'wims_permit:billing.invoice.create']);
    $routes->post('billing/invoices/(:num)/pay', 'BillingReports::allocatePayment/$1', ['filter' => 'wims_permit:billing.payment.create']);
    $routes->get('billing/kpis', 'BillingReports::kpis', ['filter' => 'wims_permit:reports.report.view']);
    $routes->get('billing/reports', 'BillingReports::reports', ['filter' => 'wims_permit:reports.report.view']);
});

// WIMS REST API v1
$routes->post('api/v1/auth/login', 'Api\V1\AuthController::login', ['filter' => 'wims_ratelimit:10']);
$routes->group('api/v1', ['namespace' => 'App\Controllers\Api\V1', 'filter' => ['wims_auth', 'wims_tenant']], static function ($routes) {
    $routes->post('auth/logout', 'AuthController::logout');
    $routes->get('auth/me', 'AuthController::me');

    $routes->get('companies', 'CompaniesController::index', ['filter' => 'wims_permit:companies.company.view']);
    $routes->post('companies', 'CompaniesController::create', ['filter' => 'wims_permit:companies.company.create']);
    $routes->put('companies/(:num)', 'CompaniesController::update/$1', ['filter' => 'wims_permit:companies.company.update']);
    $routes->post('companies/(:num)/deactivate', 'CompaniesController::deactivate/$1', ['filter' => 'wims_permit:companies.company.deactivate']);

    $routes->get('users', 'UsersController::index', ['filter' => 'wims_permit:users.user.view']);
    $routes->post('users', 'UsersController::create', ['filter' => 'wims_permit:users.user.create']);
    $routes->put('users/(:num)', 'UsersController::update/$1', ['filter' => 'wims_permit:users.user.update']);
    $routes->post('users/(:num)/deactivate', 'UsersController::deactivate/$1', ['filter' => 'wims_permit:users.user.deactivate']);

    $routes->get('roles', 'RolesController::index', ['filter' => 'wims_permit:roles.role.view']);
    $routes->put('roles/(:num)/permissions', 'RolesController::updatePermissions/$1', ['filter' => 'wims_permit:roles.role.update']);
    $routes->get('permissions', 'RolesController::permissions', ['filter' => 'wims_permit:permissions.permission.view']);

    $routes->get('audit-logs', 'AuditLogsController::index', ['filter' => 'wims_permit:audit.log.view']);

    $routes->get('warehouse-categories', 'WarehousesController::categories', ['filter' => 'wims_permit:warehouses.warehouse.view']);
    $routes->post('warehouse-categories', 'WarehousesController::createCategory', ['filter' => 'wims_permit:warehouses.warehouse.create']);
    $routes->get('warehouses', 'WarehousesController::index', ['filter' => 'wims_permit:warehouses.warehouse.view']);
    $routes->post('warehouses', 'WarehousesController::create', ['filter' => 'wims_permit:warehouses.warehouse.create']);
    $routes->get('warehouses/(:num)', 'WarehousesController::show/$1', ['filter' => 'wims_permit:warehouses.warehouse.view']);
    $routes->put('warehouses/(:num)', 'WarehousesController::update/$1', ['filter' => 'wims_permit:warehouses.warehouse.update']);
    $routes->post('warehouses/(:num)/deactivate', 'WarehousesController::deactivate/$1', ['filter' => 'wims_permit:warehouses.warehouse.update']);
    $routes->post('warehouses/(:num)/measurements', 'WarehousesController::saveMeasurements/$1', ['filter' => 'wims_permit:warehouses.warehouse.update']);
    $routes->post('warehouses/(:num)/load-limits', 'WarehousesController::saveLoadLimits/$1', ['filter' => 'wims_permit:warehouses.warehouse.update']);
    $routes->get('warehouses/(:num)/capacity', 'WarehousesController::capacity/$1', ['filter' => 'wims_permit:warehouses.warehouse.view']);

    $routes->get('warehouses/(:num)/tree', 'LocationsController::tree/$1', ['filter' => 'wims_permit:racks.rack.view']);
    $routes->post('zones', 'LocationsController::createZone', ['filter' => 'wims_permit:racks.rack.create']);
    $routes->post('aisles', 'LocationsController::createAisle', ['filter' => 'wims_permit:racks.rack.create']);
    $routes->post('rack-rows', 'LocationsController::createRackRow', ['filter' => 'wims_permit:racks.rack.create']);
    $routes->post('racks/generate', 'LocationsController::generateRack', ['filter' => 'wims_permit:racks.rack.create']);
    $routes->get('search/locate/(:segment)', 'LocationsController::locate/$1', ['filter' => 'wims_permit:racks.rack.view']);

    $routes->get('clients', 'ClientsController::index', ['filter' => 'wims_permit:clients.client.view']);
    $routes->post('clients', 'ClientsController::create', ['filter' => 'wims_permit:clients.client.create']);
    $routes->get('client-contracts', 'ClientsController::contracts', ['filter' => 'wims_permit:clients.client.view']);
    $routes->post('client-contracts', 'ClientsController::createContract', ['filter' => 'wims_permit:clients.client.create']);
    $routes->get('space-allocations', 'ClientsController::allocations', ['filter' => 'wims_permit:allocations.space.view']);
    $routes->post('space-allocations', 'ClientsController::createAllocation', ['filter' => 'wims_permit:allocations.space.create']);
    $routes->post('space-reservations', 'ClientsController::createReservation', ['filter' => 'wims_permit:allocations.space.create']);
    $routes->get('clients/(:num)/utilisation', 'ClientsController::utilisation/$1', ['filter' => 'wims_permit:allocations.space.view']);
    $routes->post('space-overrides', 'ClientsController::requestOverride', ['filter' => 'wims_permit:allocations.space.create']);
    $routes->post('space-overrides/(:num)/approve', 'ClientsController::approveOverride/$1', ['filter' => 'wims_permit:allocations.space.approve']);

    $routes->get('warehouses/(:num)/scene', 'VisualWarehouseController::scene/$1', ['filter' => 'wims_permit:racks.rack.view']);
    $routes->get('warehouses/(:num)/scene/overlay', 'VisualWarehouseController::overlay/$1', ['filter' => 'wims_permit:racks.rack.view']);
    $routes->get('racks/(:num)/elevation', 'VisualWarehouseController::elevation/$1', ['filter' => 'wims_permit:racks.rack.view']);
    $routes->get('search/locate', 'VisualWarehouseController::search', ['filter' => 'wims_permit:racks.rack.view']);
    $routes->post('warehouses/(:num)/layout-drafts', 'VisualWarehouseController::createDraft/$1', ['filter' => 'wims_permit:warehouses.warehouse.update']);
    $routes->put('layout-drafts/(:num)/objects/(:num)', 'VisualWarehouseController::upsertObject/$1/$2', ['filter' => 'wims_permit:warehouses.warehouse.update']);
    $routes->post('layout-drafts/(:num)/validate', 'VisualWarehouseController::validateDraft/$1', ['filter' => 'wims_permit:warehouses.warehouse.update']);
    $routes->post('layout-drafts/(:num)/publish', 'VisualWarehouseController::publishDraft/$1', ['filter' => 'wims_permit:warehouses.warehouse.update']);
    $routes->get('warehouses/(:num)/layout-versions', 'VisualWarehouseController::versions/$1', ['filter' => 'wims_permit:racks.rack.view']);

    $routes->get('products', 'ProductsCatalogueController::index', ['filter' => 'wims_permit:products.product.view']);
    $routes->post('products', 'ProductsCatalogueController::create', ['filter' => 'wims_permit:products.product.create']);
    $routes->put('products/(:num)/handling-rules', 'ProductsCatalogueController::saveHandlingRules/$1', ['filter' => 'wims_permit:products.product.update']);
    $routes->post('batches', 'ProductsCatalogueController::createBatch', ['filter' => 'wims_permit:products.product.create']);
    $routes->get('batches/(:num)/trace', 'ProductsCatalogueController::trace/$1', ['filter' => 'wims_permit:inventory.stock.view']);
    $routes->post('batches/(:num)/exception', 'ProductsCatalogueController::grantException/$1', ['filter' => 'wims_permit:inventory.expired.override']);
    $routes->get('expiry/dashboard', 'ProductsCatalogueController::expiryDashboard', ['filter' => 'wims_permit:inventory.stock.view']);
    $routes->post('expiry/thresholds', 'ProductsCatalogueController::saveThreshold', ['filter' => 'wims_permit:products.product.update']);

    $routes->get('inventory/balances', 'InventoryController::balances', ['filter' => 'wims_permit:inventory.stock.view']);
    $routes->get('inventory/ledger', 'InventoryController::ledger', ['filter' => 'wims_permit:inventory.stock.view']);
    $routes->post('inventory/opening', 'InventoryController::opening', ['filter' => 'wims_permit:inventory.receipt.create']);
    $routes->post('inventory/receipts', 'InventoryController::receive', ['filter' => 'wims_permit:inventory.receipt.create']);
    $routes->post('inventory/issues', 'InventoryController::issue', ['filter' => 'wims_permit:inventory.dispatch.create']);
    $routes->post('inventory/transfers', 'InventoryController::transfer', ['filter' => 'wims_permit:inventory.transfer.create']);
    $routes->post('inventory/reserve', 'InventoryController::reserve', ['filter' => 'wims_permit:inventory.transfer.create']);
    $routes->post('inventory/release', 'InventoryController::release', ['filter' => 'wims_permit:inventory.transfer.create']);
    $routes->post('inventory/reverse', 'InventoryController::reverse', ['filter' => 'wims_permit:inventory.adjustment.approve']);
    $routes->post('inventory/adjustments', 'InventoryController::requestAdjustment', ['filter' => 'wims_permit:inventory.adjustment.create']);
    $routes->post('inventory/adjustments/(:num)/approve', 'InventoryController::approveAdjustment/$1', ['filter' => 'wims_permit:inventory.adjustment.approve']);

    $routes->post('receiving/expected', 'ReceivingController::createExpected', ['filter' => 'wims_permit:inventory.receipt.create']);
    $routes->post('receiving/gate-entry', 'ReceivingController::gateEntry', ['filter' => 'wims_permit:inventory.receipt.create']);
    $routes->post('receiving/grn', 'ReceivingController::startGrn', ['filter' => 'wims_permit:inventory.receipt.create']);
    $routes->post('receiving/grn/(:num)/inspect', 'ReceivingController::inspectItem/$1', ['filter' => 'wims_permit:inventory.receipt.create']);
    $routes->post('receiving/putaway/(:num)/confirm', 'ReceivingController::confirmPutaway/$1', ['filter' => 'wims_permit:inventory.receipt.create']);

    $routes->post('dispatch-orders', 'OutboundController::createOrder', ['filter' => 'wims_permit:inventory.dispatch.create']);
    $routes->post('dispatch-orders/(:num)/allocate', 'OutboundController::allocate/$1', ['filter' => 'wims_permit:inventory.dispatch.create']);
    $routes->post('pick-lists/(:num)/confirm', 'OutboundController::confirmPick/$1', ['filter' => 'wims_permit:inventory.dispatch.create']);
    $routes->post('dispatch-orders/(:num)/pack', 'OutboundController::pack/$1', ['filter' => 'wims_permit:inventory.dispatch.create']);
    $routes->post('dispatch-orders/(:num)/load', 'OutboundController::load/$1', ['filter' => 'wims_permit:inventory.dispatch.create']);
    $routes->post('dispatch-orders/(:num)/gate-out', 'OutboundController::gateOut/$1', ['filter' => 'wims_permit:inventory.dispatch.create']);

    $routes->get('handling-units', 'HandlingUnitsController::index', ['filter' => 'wims_permit:hu.unit.view']);
    $routes->post('handling-units', 'HandlingUnitsController::create', ['filter' => 'wims_permit:hu.unit.create']);
    $routes->post('handling-units/(:num)/contents', 'HandlingUnitsController::addContent/$1', ['filter' => 'wims_permit:hu.unit.create']);
    $routes->post('handling-units/scan', 'HandlingUnitsController::scan', ['filter' => 'wims_permit:hu.unit.scan']);
    $routes->post('handling-units/(:num)/move', 'HandlingUnitsController::move/$1', ['filter' => 'wims_permit:hu.unit.update']);
    $routes->post('handling-units/(:num)/pack', 'HandlingUnitsController::pack/$1', ['filter' => 'wims_permit:hu.unit.pack']);
    $routes->post('handling-units/(:num)/unpack', 'HandlingUnitsController::unpack/$1', ['filter' => 'wims_permit:hu.unit.pack']);
    $routes->get('handling-units/(:num)/timeline', 'HandlingUnitsController::timeline/$1', ['filter' => 'wims_permit:hu.unit.view']);
    $routes->post('handling-units/(:num)/labels/print', 'HandlingUnitsController::printLabel/$1', ['filter' => 'wims_permit:hu.label.print']);

    $routes->post('safety/templates', 'RackSafetyController::createTemplate', ['filter' => 'wims_permit:racks.safety.inspect']);
    $routes->post('safety/schedule', 'RackSafetyController::schedule', ['filter' => 'wims_permit:racks.safety.inspect']);
    $routes->post('safety/inspections/submit', 'RackSafetyController::submitInspection', ['filter' => 'wims_permit:racks.safety.inspect']);
    $routes->get('safety/qr/(:segment)', 'RackSafetyController::scanQr/$1', ['filter' => 'wims_permit:racks.safety.view']);
    $routes->post('safety/damage-reports', 'RackSafetyController::reportDamage', ['filter' => 'wims_permit:racks.safety.report_damage']);
    $routes->post('safety/maintenance', 'RackSafetyController::assignMaintenance', ['filter' => 'wims_permit:racks.safety.maintenance']);
    $routes->post('safety/maintenance/(:num)/complete', 'RackSafetyController::completeMaintenance/$1', ['filter' => 'wims_permit:racks.safety.maintenance']);
    $routes->post('safety/racks/(:num)/clear', 'RackSafetyController::clearBlock/$1', ['filter' => 'wims_permit:racks.safety.clear']);

    $routes->post('ops/equipment', 'OperationsSupportController::registerEquipment', ['filter' => 'wims_permit:ops.equipment.manage']);
    $routes->get('ops/equipment/alerts', 'OperationsSupportController::maintenanceAlerts', ['filter' => 'wims_permit:ops.equipment.view']);
    $routes->get('ops/employees', 'OperationsSupportController::employees', ['filter' => 'wims_permit:ops.people.view']);
    $routes->post('ops/employees', 'OperationsSupportController::createEmployee', ['filter' => 'wims_permit:ops.people.manage']);
    $routes->post('ops/attendance/check-in', 'OperationsSupportController::checkIn', ['filter' => 'wims_permit:ops.attendance.checkin']);
    $routes->post('ops/attendance/check-out', 'OperationsSupportController::checkOut', ['filter' => 'wims_permit:ops.attendance.checkin']);
    $routes->post('ops/attendance/corrections', 'OperationsSupportController::requestCorrection', ['filter' => 'wims_permit:ops.attendance.checkin']);
    $routes->post('ops/attendance/corrections/(:num)/approve', 'OperationsSupportController::approveCorrection/$1', ['filter' => 'wims_permit:ops.attendance.approve']);
    $routes->post('ops/tasks', 'OperationsSupportController::createTask', ['filter' => 'wims_permit:ops.task.manage']);
    $routes->post('ops/tasks/(:num)/start', 'OperationsSupportController::startTask/$1', ['filter' => 'wims_permit:ops.task.execute']);
    $routes->post('ops/tasks/(:num)/complete', 'OperationsSupportController::completeTask/$1', ['filter' => 'wims_permit:ops.task.execute']);
    $routes->post('ops/tasks/(:num)/verify', 'OperationsSupportController::verifyTask/$1', ['filter' => 'wims_permit:ops.task.verify']);

    $routes->post('billing/rate-cards', 'BillingReportsController::createRateCard', ['filter' => 'wims_permit:billing.rate.manage']);
    $routes->post('billing/taxes', 'BillingReportsController::createTax', ['filter' => 'wims_permit:billing.rate.manage']);
    $routes->post('billing/invoices/generate', 'BillingReportsController::generateInvoice', ['filter' => 'wims_permit:billing.invoice.create']);
    $routes->post('billing/invoices/(:num)/(:segment)', 'BillingReportsController::transitionInvoice/$1/$2', ['filter' => 'wims_permit:billing.invoice.approve']);
    $routes->post('billing/invoices/(:num)/payments', 'BillingReportsController::allocatePayment/$1', ['filter' => 'wims_permit:billing.payment.create']);
    $routes->get('dashboard/kpis', 'BillingReportsController::kpis', ['filter' => 'wims_permit:reports.report.view']);
    $routes->get('reports/(:segment)', 'BillingReportsController::report/$1', ['filter' => 'wims_permit:reports.report.view']);
});

if (file_exists(APPPATH . 'Config/' . ENVIRONMENT . '/Routes.php')) {
    require APPPATH . 'Config/' . ENVIRONMENT . '/Routes.php';
}
