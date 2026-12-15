<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use App\Libraries\Wims\WimsStatus;
use App\Services\Wims\AllocationService;
use App\Services\Wims\BillingService;
use App\Services\Wims\ClientService;
use App\Services\Wims\EquipmentService;
use App\Services\Wims\HandlingUnitService;
use App\Services\Wims\PeopleService;
use App\Services\Wims\RackGeneratorService;
use App\Services\Wims\RackSafetyService;
use App\Services\Wims\StockService;
use App\Services\Wims\TaskProductivityService;
use App\Services\Wims\TenantContext;
use App\Services\Wims\WarehouseMasterService;
use CodeIgniter\Database\Seeder;

class WimsDemoSeeder extends Seeder
{
    public function run(): void
    {
        $db  = $this->db;
        $now = gmdate('Y-m-d H:i:s');

        // Ensure Company 1 exists with GS1 prefix
        $comp1 = $db->table('wims_companies')->where('id', 1)->get()->getRowArray();
        if (!$comp1) {
            $db->table('wims_companies')->insert([
                'id'                 => 1,
                'code'               => 'DEMO-LOG',
                'name'               => 'Demo Logistics Corp',
                'gs1_company_prefix' => '8901234',
                'status'             => 'active',
                'created_at'         => $now,
                'updated_at'         => $now,
            ]);
        } else {
            $db->table('wims_companies')->where('id', 1)->update([
                'name'               => 'Demo Logistics Corp',
                'gs1_company_prefix' => '8901234',
                'updated_at'         => $now,
            ]);
        }

        // Skip if demo warehouse WH-MUM-01 already seeded for company 1
        $existingWh = $db->table('wims_warehouses')->where('company_id', 1)->where('warehouse_code', 'WH-MUM-01')->get()->getRowArray();
        if ($existingWh) {
            return;
        }

        $user = $db->table('wims_users')->where('company_id', 1)->orderBy('id', 'ASC')->get()->getRowArray();
        $uid  = $user ? (int) $user['id'] : 1;

        // Ensure a Company Admin / Client Admin user exists for Company 1
        $clientAdmin = $db->table('wims_users')->where('username', 'clientadmin')->get()->getRowArray();
        if (!$clientAdmin) {
            $db->table('wims_users')->insert([
                'company_id'     => 1,
                'username'       => 'clientadmin',
                'email'          => 'clientadmin@wims.local',
                'full_name'      => 'Client Admin',
                'password_hash'  => password_hash('ClientAdmin@2026', PASSWORD_DEFAULT),
                'is_super_admin' => 0,
                'status'         => 'active',
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);
            $caId   = (int) $db->insertID();
            $caRole = $db->table('wims_roles')->where('code', 'company_admin')->get()->getRowArray();
            if ($caRole) {
                $db->table('wims_user_scopes')->insert([
                    'company_id' => 1,
                    'user_id'    => $caId,
                    'role_id'    => (int) $caRole['id'],
                    'status'     => 'active',
                    'created_at' => $now,
                ]);
            }
        }

        $ctx               = new TenantContext();
        $ctx->companyId    = 1;
        $ctx->userId       = $uid;
        $ctx->isSuperAdmin = true;
        $ctx->ipAddress    = '127.0.0.1';
        $ctx->requestId    = 'demo-seed';

        // 1. Warehouses & Measurements
        $catGen  = $db->table('wims_warehouse_categories')->where('code', 'general')->get()->getRowArray();
        $catCold = $db->table('wims_warehouse_categories')->where('code', 'perishable_cold')->get()->getRowArray();

        $whSvc = new WarehouseMasterService($db);
        $wh1   = $whSvc->create([
            'warehouse_code'         => 'WH-MUM-01',
            'warehouse_name'         => 'Mumbai Central Fulfilment Hub',
            'category_id'            => $catGen ? (int) $catGen['id'] : 1,
            'ownership_type'         => 'owned',
            'address'                => 'Plot 42, MIDC Logistics Park, Navi Mumbai',
            'gps_lat'                => 19.0760,
            'gps_lng'                => 72.8777,
            'manager_name'           => 'Rajesh Sharma',
            'contact_phone'          => '+91-22-40001234',
            'contact_email'          => 'mumbai.hub@demologistics.local',
            'operating_hours'        => '24x7',
            'total_capacity_pallets' => 1200,
        ], $ctx);

        $wh2 = $whSvc->create([
            'warehouse_code'         => 'WH-DEL-02',
            'warehouse_name'         => 'Delhi NCR Cold Storage',
            'category_id'            => $catCold ? (int) $catCold['id'] : 2,
            'ownership_type'         => 'leased',
            'address'                => 'Sector 18, Gurugram Logistics Corridor',
            'gps_lat'                => 28.4595,
            'gps_lng'                => 77.0266,
            'manager_name'           => 'Anita Verma',
            'contact_phone'          => '+91-124-40005678',
            'contact_email'          => 'delhi.cold@demologistics.local',
            'operating_hours'        => '06:00-22:00',
            'total_capacity_pallets' => 600,
        ], $ctx);

        $db->table('wims_warehouse_measurements')->insert([
            'company_id'          => 1,
            'warehouse_id'        => $wh1,
            'length_val'          => 60.0,
            'width_val'           => 40.0,
            'height_val'          => 12.0,
            'length_unit'         => 'm',
            'total_floor_area'    => 2400.0,
            'usable_storage_area' => 1920.0,
            'non_storage_area'    => 480.0,
            'area_unit'           => 'sq m',
            'storage_volume'      => 23040.0,
            'volume_unit'         => 'cu m',
            'updated_by'          => $uid,
            'updated_at'          => $now,
        ]);

        // 2. Zones & 6 Racks with generated positions
        $db->table('wims_zones')->insert(['company_id' => 1, 'warehouse_id' => $wh1, 'zone_code' => 'Z01', 'zone_name' => 'Ambient High-Bay Zone', 'zone_type' => 'Ambient', 'color_hex' => '#3b82f6', 'status' => 1, 'created_at' => $now]);
        $z1 = (int) $db->insertID();
        $db->table('wims_zones')->insert(['company_id' => 1, 'warehouse_id' => $wh1, 'zone_code' => 'Z02', 'zone_name' => 'Cold & Fragile Zone', 'zone_type' => 'Cold', 'color_hex' => '#06b6d4', 'status' => 1, 'created_at' => $now]);
        $z2 = (int) $db->insertID();

        $rackGen = new RackGeneratorService($db);
        $rackSpecs = [
            ['RK-A01', $z1, 'A01', 'RR01', 4, 3, 2],
            ['RK-A02', $z1, 'A01', 'RR02', 4, 3, 2],
            ['RK-A03', $z1, 'A02', 'RR01', 4, 3, 2],
            ['RK-A04', $z1, 'A02', 'RR02', 4, 3, 2],
            ['RK-B01', $z2, 'B01', 'RR01', 3, 3, 2],
            ['RK-B02', $z2, 'B01', 'RR02', 3, 3, 2],
        ];
        $rackIds = [];
        foreach ($rackSpecs as [$rCode, $zId, $aCode, $rrCode, $bays, $lvls, $pos]) {
            $gen = $rackGen->generate(1, [
                'warehouse_id'       => $wh1,
                'zone_id'            => $zId,
                'aisle_code'         => $aCode,
                'rack_row'           => $rrCode,
                'rack_code'          => $rCode,
                'rack_name'          => 'Rack ' . $rCode,
                'bays_count'         => $bays,
                'levels_count'       => $lvls,
                'positions_per_bay'  => $pos,
                'max_load_kg'        => 12000,
                'pos_max_volume_cbm' => 2.0,
            ], $ctx);
            $rackIds[$rCode] = (int) $gen['rack_id'];
        }

        // 3. Published 2D/3D Visual Layout (60m x 40m)
        $db->table('wims_layout_versions')->insert([
            'company_id'     => 1,
            'warehouse_id'   => $wh1,
            'version_number' => 1,
            'status'         => 'published',
            'author_id'      => $uid,
            'reason'         => 'Initial production warehouse layout',
            'published_by'   => $uid,
            'published_at'   => $now,
            'created_at'     => $now,
            'updated_at'     => $now,
        ]);
        $layoutVerId = (int) $db->insertID();

        $mapObjects = [
            ['zone', 'wims_zones', $z1, 4, 0, 10, 32, 0.1, 24, 0, 'Z01 Ambient'],
            ['zone', 'wims_zones', $z2, 38, 0, 10, 18, 0.1, 24, 0, 'Z02 Cold & Fragile'],
            ['dock', 'wims_warehouses', $wh1, 6, 0, 1, 14, 0.3, 5, 0, 'Inbound Dock D1'],
            ['staging', 'wims_warehouses', $wh1, 26, 0, 1, 14, 0.3, 5, 0, 'Outbound Staging'],
            ['rack', 'wims_racks', $rackIds['RK-A01'], 6, 0, 12, 12, 6, 2.5, 0, 'RK-A01'],
            ['rack', 'wims_racks', $rackIds['RK-A02'], 6, 0, 18, 12, 6, 2.5, 0, 'RK-A02'],
            ['rack', 'wims_racks', $rackIds['RK-A03'], 22, 0, 12, 12, 6, 2.5, 0, 'RK-A03'],
            ['rack', 'wims_racks', $rackIds['RK-A04'], 22, 0, 18, 12, 6, 2.5, 0, 'RK-A04'],
            ['rack', 'wims_racks', $rackIds['RK-B01'], 40, 0, 12, 10, 5, 2.5, 0, 'RK-B01'],
            ['rack', 'wims_racks', $rackIds['RK-B02'], 40, 0, 18, 10, 5, 2.5, 0, 'RK-B02'],
        ];
        foreach ($mapObjects as [$oType, $refTbl, $refId, $x, $y, $z, $w, $h, $d, $rot, $lbl]) {
            $db->table('wims_map_objects')->insert([
                'company_id'        => 1,
                'warehouse_id'      => $wh1,
                'layout_version_id' => $layoutVerId,
                'object_type'       => $oType,
                'ref_table'         => $refTbl,
                'ref_id'            => $refId,
                'label'             => $lbl,
                'x'                 => $x,
                'y'                 => $y,
                'z'                 => $z,
                'width'             => $w,
                'height'            => $h,
                'depth'             => $d,
                'rotation'          => $rot,
                'visible'           => 1,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);
        }

        // 4. Clients & Space Allocations
        $clientSvc = new ClientService($db);
        $c1        = $clientSvc->create(['code' => 'ACME-RET', 'name' => 'Acme Retail Pvt Ltd'], $ctx);
        $c2        = $clientSvc->create(['code' => 'FRESH-CC', 'name' => 'FreshFoods ColdChain'], $ctx);
        $c3        = $clientSvc->create(['code' => 'MED-PHARM', 'name' => 'MedCare Pharma'], $ctx);

        $allocSvc = new AllocationService($db);
        $allocSvc->createAllocation([
            'client_id'    => $c1, 'warehouse_id' => $wh1, 'scope_level' => 'zone', 'scope_id' => $z1,
            'area_sqm'     => 600, 'pallets_cap' => 400, 'volume_cbm' => 1200, 'weight_kg' => 80000,
            'valid_from'   => gmdate('Y-m-01'), 'valid_to' => gmdate('Y-m-d', strtotime('+180 days')),
        ], $ctx);
        $allocSvc->createAllocation([
            'client_id'    => $c2, 'warehouse_id' => $wh1, 'scope_level' => 'zone', 'scope_id' => $z2,
            'area_sqm'     => 350, 'pallets_cap' => 200, 'volume_cbm' => 700, 'weight_kg' => 40000,
            'valid_from'   => gmdate('Y-m-01'), 'valid_to' => gmdate('Y-m-d', strtotime('+180 days')),
        ], $ctx);

        // 5. Products, Batches (Green/Yellow/Orange/Red/Expired) & Stock Balances
        $products = [
            ['SKU-ELEC-100', 'LED Smart Monitor 27"', 'PCS', 4.5, 0, 0, 0, $c1],
            ['SKU-GLAS-200', 'Borosilicate Lab Flasks (Pack)', 'BOX', 2.2, 1, 0, 0, $c1],
            ['SKU-FOOD-300', 'Organic Almond Milk 1L', 'CTN', 12.0, 0, 0, 1, $c2],
            ['SKU-PHRM-400', 'Insulin Cold-Pack Vials', 'BOX', 1.5, 1, 0, 1, $c3],
            ['SKU-CHEM-500', 'Industrial Solvent Drum', 'DRM', 25.0, 0, 1, 0, $c1],
        ];
        $prodIds = [];
        foreach ($products as [$sku, $pName, $uom, $wt, $frag, $haz, $expReq, $clId]) {
            $db->table('wims_products')->insert([
                'company_id'      => 1, 'client_id' => $clId, 'sku' => $sku, 'product_name' => $pName,
                'uom'             => $uom, 'weight_kg' => $wt, 'is_fragile' => $frag, 'is_hazardous' => $haz,
                'requires_expiry' => $expReq, 'length_cm' => 40, 'width_cm' => 30, 'height_cm' => 30,
                'status'          => 1, 'created_at' => $now,
            ]);
            $prodIds[$sku] = (int) $db->insertID();
        }

        $batches = [
            ['B-GREEN-01', $prodIds['SKU-ELEC-100'], '+120 days', $c1, $rackIds['RK-A01'], 20],
            ['B-YELLOW-02', $prodIds['SKU-GLAS-200'], '+22 days', $c1, $rackIds['RK-A02'], 15],
            ['B-ORANGE-03', $prodIds['SKU-FOOD-300'], '+10 days', $c2, $rackIds['RK-B01'], 12],
            ['B-RED-04', $prodIds['SKU-FOOD-300'], '+4 days', $c2, $rackIds['RK-B01'], 10],
            ['B-EXP-05', $prodIds['SKU-ELEC-100'], '-3 days', $c1, $rackIds['RK-A04'], 8],
        ];
        $stockSvc = new StockService($db);
        foreach ($batches as $idx => [$bNo, $pId, $offset, $clId, $rId, $qty]) {
            $db->table('wims_product_batches')->insert([
                'company_id'  => 1, 'product_id' => $pId, 'batch_no' => $bNo,
                'mfg_date'    => gmdate('Y-m-d', strtotime('-30 days')),
                'expiry_date' => gmdate('Y-m-d', strtotime($offset)),
                'status'      => 'active', 'created_at' => $now,
            ]);
            $bId = (int) $db->insertID();
            $pos = $db->table('wims_positions')->where('rack_id', $rId)->orderBy('id', 'ASC')->get()->getRowArray();
            if ($pos) {
                $stockSvc->receive(1, $uid, 'demo-rec-' . $idx, [
                    'warehouse_id' => $wh1, 'position_id' => (int) $pos['id'],
                    'client_id'    => $clId, 'product_id' => $pId, 'batch_id' => $bId,
                    'qty'          => $qty, 'status' => WimsStatus::INV_AVAILABLE,
                    'reference_no' => 'GRN-DEMO-' . ($idx + 1),
                ], $ctx);
            }
        }

        // 6. Handling Units (GS1 SSCC + Nested Cartons)
        $huSvc   = new HandlingUnitService($db);
        $palletT = $db->table('wims_hu_types')->where('code', 'pallet')->get()->getRowArray();
        $cartonT = $db->table('wims_hu_types')->where('code', 'carton')->get()->getRowArray();
        $pos1    = $db->table('wims_positions')->where('rack_id', $rackIds['RK-A01'])->get()->getRowArray();
        $pallet  = $huSvc->createHandlingUnit(['warehouse_id' => $wh1, 'hu_type_id' => (int) $palletT['id'], 'hu_no' => 'HU-PAL-1001', 'generate_sscc' => true, 'current_position_id' => $pos1 ? (int) $pos1['id'] : null], $ctx);
        $carton1 = $huSvc->createHandlingUnit(['warehouse_id' => $wh1, 'hu_type_id' => (int) $cartonT['id'], 'hu_no' => 'HU-CTN-2001'], $ctx);
        $huSvc->addContentItem((int) $carton1['id'], ['item_ref' => 'ITEM-LED-001', 'product_id' => $prodIds['SKU-ELEC-100'], 'qty' => 10, 'weight' => 45], $ctx);
        $huSvc->packChildIntoParent((int) $carton1['id'], (int) $pallet['id'], $ctx);
        $huSvc->scanByCode($pallet['hu_no'], $pos1 ? (int) $pos1['id'] : null, WimsStatus::HU_STORED, 'Demo putaway scan', $ctx);

        // 7. Rack Safety (Template, Critical Damage blocking RK-B02, Maintenance)
        $safety = new RackSafetyService($db);
        $tplId  = $safety->createTemplate([
            'code'           => 'TPL-MONTHLY',
            'name'           => 'Monthly Rack Structural Inspection',
            'frequency_days' => 30,
            'questions'      => [
                ['question_text' => 'Are uprights plumb with zero impact dents?', 'default_severity' => 'Critical', 'requires_photo_on_fail' => 1, 'is_required' => 1],
                ['question_text' => 'Are beam safety locking pins in place?', 'default_severity' => 'High', 'requires_photo_on_fail' => 1, 'is_required' => 1],
            ],
        ], $ctx);
        $safety->scheduleInspection(['warehouse_id' => $wh1, 'rack_id' => $rackIds['RK-A01'], 'template_id' => $tplId, 'scheduled_date' => gmdate('Y-m-d'), 'due_date' => gmdate('Y-m-d', strtotime('+5 days'))], $ctx);
        $safety->reportDamage(['warehouse_id' => $wh1, 'rack_id' => $rackIds['RK-B02'], 'category' => 'Upright Impact', 'severity' => 'Critical', 'description' => 'Forklift impact on front upright leg; auto-blocked for repair.'], $ctx);
        $safety->assignMaintenance(['warehouse_id' => $wh1, 'rack_id' => $rackIds['RK-B02'], 'description' => 'Replace damaged front upright post', 'repair_cost' => 480.00], $ctx);

        // 8. Operations Support (Equipment, Shifts, Employees, Attendance, Tasks)
        $eqSvc = new EquipmentService($db);
        $fkT   = $db->table('wims_equipment_types')->where('code', 'forklift')->get()->getRowArray();
        $scT   = $db->table('wims_equipment_types')->where('code', 'scanner')->get()->getRowArray();
        $eq1   = $eqSvc->registerEquipment(['warehouse_id' => $wh1, 'equipment_type_id' => (int) $fkT['id'], 'asset_code' => 'FLT-01', 'name' => 'Toyota Counterbalance Forklift'], $ctx);
        $eqSvc->registerEquipment(['warehouse_id' => $wh1, 'equipment_type_id' => (int) $scT['id'], 'asset_code' => 'SCN-01', 'name' => 'Zebra MC9300 Handheld Scanner'], $ctx);
        $eqSvc->createMaintenancePlan(['equipment_id' => $eq1, 'plan_title' => 'Hydraulic & Mast Service', 'interval_days' => 30, 'next_due_date' => gmdate('Y-m-d', strtotime('+3 days'))], $ctx);

        $pplSvc  = new PeopleService($db);
        $shiftId = $pplSvc->createShift(['warehouse_id' => $wh1, 'code' => 'SHIFT-A', 'name' => 'Morning Shift (08:00-16:00)', 'start_time' => '08:00:00', 'end_time' => '16:00:00', 'grace_minutes' => 10, 'standard_hours' => 8], $ctx);
        $emp1    = $pplSvc->createEmployee(['warehouse_id' => $wh1, 'shift_id' => $shiftId, 'employee_code' => 'EMP-101', 'full_name' => 'Amit Patel', 'collar_type' => 'blue_collar', 'designation' => 'Senior Forklift Operator', 'geofence_consent' => 1, 'geofence_consent_text' => 'Consented for warehouse gate check-in'], $ctx);
        $emp2    = $pplSvc->createEmployee(['warehouse_id' => $wh1, 'shift_id' => $shiftId, 'employee_code' => 'EMP-102', 'full_name' => 'Priya Nair', 'collar_type' => 'white_collar', 'designation' => 'Inventory Executive'], $ctx);
        $pplSvc->checkIn($emp1, gmdate('Y-m-d') . ' 08:18:00', 19.0760, 72.8777, $ctx);
        $pplSvc->checkOut($emp1, gmdate('Y-m-d') . ' 17:30:00', 30, $ctx);

        $tskSvc = new TaskProductivityService($db);
        $t1     = $tskSvc->createTask(['warehouse_id' => $wh1, 'task_type' => 'putaway', 'assigned_employee_id' => $emp1, 'title' => 'Putaway GRN-DEMO-1 to RK-A01', 'target_qty' => 20, 'target_rate_per_hr' => 15], $ctx);
        $tskSvc->startTask($t1, $emp1, $ctx);
        $tskSvc->completeTask($t1, $emp1, 20, 3600, $ctx);

        // 9. Billing, Snapshots, Taxes & Invoice
        $billSvc = new BillingService($db);
        $billSvc->createRateCard([
            'client_id' => $c1, 'code' => 'RC-ACME', 'name' => 'Acme Standard Storage & Handling',
            'lines'     => [['charge_type' => 'storage', 'basis' => 'per_pallet', 'rate_amount' => 1.50, 'minimum_charge' => 100.00]],
        ], $ctx);
        $billSvc->createTaxRule(['code' => 'GST-18', 'name' => 'IGST 18%', 'rate_percent' => 18.0], $ctx);
        $billSvc->recordDailyUtilizationSnapshots(gmdate('Y-m-d'));
        $inv = $billSvc->generateDraftInvoice($c1, $wh1, gmdate('Y-m-01'), gmdate('Y-m-d'), $ctx);
        $billSvc->transitionInvoice((int) $inv['id'], 'issue', $ctx);
        $billSvc->allocatePayment((int) $inv['id'], round((float) $inv['grand_total'] * 0.5, 2), 'bank_transfer', 'UTR-DEMO-9988', $ctx);
    }
}
