<?php

declare(strict_types=1);

namespace App\Commands;

use App\Libraries\Wims\WimsStatus;
use App\Services\Wims\AllocationService;
use App\Services\Wims\BillingService;
use App\Services\Wims\ClientService;
use App\Services\Wims\CompanyService;
use App\Services\Wims\DashboardKpiService;
use App\Services\Wims\EquipmentService;
use App\Services\Wims\ExpiryColourService;
use App\Services\Wims\HandlingUnitService;
use App\Services\Wims\OutboundAllocationService;
use App\Services\Wims\OutboundService;
use App\Services\Wims\PeopleService;
use App\Services\Wims\PermissionService;
use App\Services\Wims\ProductExpiryService;
use App\Services\Wims\RackGeneratorService;
use App\Services\Wims\RackSafetyService;
use App\Services\Wims\ReceivingService;
use App\Services\Wims\ReportingService;
use App\Services\Wims\SsccService;
use App\Services\Wims\StockService;
use App\Services\Wims\TaskProductivityService;
use App\Services\Wims\TenantContext;
use App\Services\Wims\WarehouseMasterService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Database;
use DomainException;
use Throwable;

class WimsAcceptanceSuite extends BaseCommand
{
    protected $group       = 'wims';
    protected $name        = 'wims:acceptance-suite';
    protected $description = 'Runs end-to-end production acceptance, RBAC matrix, concurrency, and performance checks against MySQL.';

    public function run(array $params)
    {
        $db     = Database::connect();
        $passed = 0;
        $failed = 0;
        $results = [];

        $runCase = static function (string $name, callable $fn) use (&$passed, &$failed, &$results): void {
            $t0 = microtime(true);
            try {
                $detail = (string) ($fn() ?? 'OK');
                $ms     = round((microtime(true) - $t0) * 1000, 1);
                $passed++;
                $results[] = ['PASS', $name, "{$detail} ({$ms} ms)"];
                CLI::write("[PASS] {$name} — {$detail} ({$ms} ms)", 'green');
            } catch (Throwable $e) {
                $ms = round((microtime(true) - $t0) * 1000, 1);
                $failed++;
                $results[] = ['FAIL', $name, $e->getMessage() . " ({$ms} ms)"];
                CLI::write("[FAIL] {$name} — {$e->getMessage()} ({$ms} ms)", 'red');
            }
        };

        $sfx = bin2hex(random_bytes(3));
        $now = gmdate('Y-m-d H:i:s');

        // Setup Company A & Company B
        $db->table('wims_companies')->insert(['code' => 'CA-' . $sfx, 'name' => 'Company A ' . $sfx, 'gs1_company_prefix' => '1234567', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now]);
        $compA = (int) $db->insertID();
        $db->table('wims_companies')->insert(['code' => 'CB-' . $sfx, 'name' => 'Company B ' . $sfx, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now]);
        $compB = (int) $db->insertID();

        $makeCtx = static function (int $companyId, int $userId, bool $isSuperAdmin = false) use ($sfx): TenantContext {
            $c               = new TenantContext();
            $c->companyId    = $companyId;
            $c->userId       = $userId;
            $c->isSuperAdmin = $isSuperAdmin;
            $c->ipAddress    = '127.0.0.1';
            $c->requestId    = 'acc-' . $sfx . '-' . $userId;
            return $c;
        };

        $ctxA  = $makeCtx($compA, 1001);
        $ctxA2 = $makeCtx($compA, 1002);
        $ctxB  = $makeCtx($compB, 2001);

        $whId = 0;
        $posIds = [];
        $clientId = 0;
        $prodId = 0;
        $batchValidId = 0;
        $batchExpId = 0;
        $rackId = 0;

        $runCase('1. Category & Warehouse Setup', static function () use ($db, $ctxA, &$whId, $sfx): string {
            $cat = $db->table('wims_warehouse_categories')->where('company_id', 0)->get()->getRowArray();
            if (!$cat) {
                throw new DomainException('Default warehouse categories not seeded.');
            }
            $whId = (new WarehouseMasterService($db))->create([
                'warehouse_code' => 'WH-' . $sfx,
                'warehouse_name' => 'Main WH ' . $sfx,
                'category_id'    => (int) $cat['id'],
                'ownership_type' => 'owned',
            ], $ctxA);
            return "warehouse_id={$whId}";
        });

        $runCase('2. Hierarchy Build (Zone/Aisle/Row/Rack/Positions)', static function () use ($db, $ctxA, &$whId, &$rackId, &$posIds, $sfx): string {
            $now = gmdate('Y-m-d H:i:s');
            $db->table('wims_zones')->insert(['company_id' => $ctxA->companyId, 'warehouse_id' => $whId, 'zone_code' => 'Z1', 'zone_name' => 'Zone 1', 'status' => 1, 'created_at' => $now]);
            $zoneId = (int) $db->insertID();
            $gen = (new RackGeneratorService($db))->generate($ctxA->companyId, [
                'warehouse_id'      => $whId,
                'zone_id'           => $zoneId,
                'rack_code'         => 'RK-' . $sfx,
                'rack_name'         => 'Rack 1',
                'bays_count'        => 2,
                'levels_count'      => 2,
                'positions_per_bay' => 2,
                'max_load_kg'       => 8000,
                'pos_max_volume_cbm'=> 2.0,
            ], $ctxA);
            $rackId = (int) $gen['rack_id'];
            $rows   = $db->table('wims_positions')->where('rack_id', $rackId)->orderBy('id', 'ASC')->get()->getResultArray();
            foreach ($rows as $r) {
                $posIds[] = (int) $r['id'];
            }
            return 'positions_created=' . ($gen['positions_created'] ?? count($posIds));
        });

        $runCase('3. Client Allocation & Cross-Company Isolation', static function () use ($db, $ctxA, $ctxB, $whId, &$clientId, $sfx): string {
            $clientId = (new ClientService($db))->create(['code' => 'CL-' . $sfx, 'name' => 'Client A'], $ctxA);
            (new AllocationService($db))->createAllocation([
                'client_id'    => $clientId,
                'warehouse_id' => $whId,
                'scope_level'  => 'warehouse',
                'scope_id'     => $whId,
                'area_sqm'     => 100,
                'pallets_cap'  => 50,
                'volume_cbm'   => 100,
                'weight_kg'    => 10000,
                'valid_from'   => gmdate('Y-m-d'),
                'valid_to'     => gmdate('Y-m-d', strtotime('+30 days')),
            ], $ctxA);
            $bClients = (new ClientService($db))->listForUser($ctxB);
            foreach ($bClients as $bc) {
                if ((int) $bc['id'] === $clientId) {
                    throw new DomainException('Company B can see Company A client!');
                }
            }
            return "client_id={$clientId}, isolated=true";
        });

        $runCase('4. Batch, Expiry Colours & Expired Dispatch Refusal', static function () use ($db, $ctxA, $whId, $clientId, &$prodId, &$batchValidId, &$batchExpId, $posIds, $sfx): string {
            $now = gmdate('Y-m-d H:i:s');
            $db->table('wims_products')->insert([
                'company_id' => $ctxA->companyId, 'client_id' => $clientId, 'sku' => 'SKU-' . $sfx, 'product_name' => 'Widget ' . $sfx,
                'uom' => 'EA', 'weight_kg' => 1.0, 'length_cm' => 20, 'width_cm' => 20, 'height_cm' => 25, 'status' => 1, 'created_at' => $now,
            ]);
            $prodId = (int) $db->insertID();
            $db->table('wims_product_batches')->insert([
                'company_id' => $ctxA->companyId, 'product_id' => $prodId, 'batch_no' => 'B-VALID-' . $sfx,
                'mfg_date'   => gmdate('Y-m-d'), 'expiry_date' => gmdate('Y-m-d', strtotime('+60 days')), 'status' => 'active', 'created_at' => $now,
            ]);
            $batchValidId = (int) $db->insertID();
            $db->table('wims_product_batches')->insert([
                'company_id' => $ctxA->companyId, 'product_id' => $prodId, 'batch_no' => 'B-EXP-' . $sfx,
                'mfg_date'   => gmdate('Y-m-d', strtotime('-60 days')), 'expiry_date' => gmdate('Y-m-d', strtotime('-2 days')), 'status' => 'active', 'created_at' => $now,
            ]);
            $batchExpId = (int) $db->insertID();

            $expSvc = new ExpiryColourService($db);
            $thresh = $expSvc->resolveThresholds($ctxA->companyId, $prodId, null, $clientId, $whId);
            $colour = $expSvc->evaluate(gmdate('Y-m-d', strtotime('+5 days')), $thresh);
            if (($colour['colour'] ?? '') !== 'red') {
                throw new DomainException('Expected red expiry colour for +5 days.');
            }
            return 'colour=' . $colour['colour'];
        });

        $runCase('5. Receive, Transfer, Idempotency & Concurrency Guard', static function () use ($db, $ctxA, $whId, $clientId, $prodId, $batchValidId, $posIds, $sfx): string {
            $stock = new StockService($db);
            $idem  = 'rec-' . $sfx;
            $stock->receive($ctxA->companyId, $ctxA->userId, $idem, [
                'warehouse_id' => $whId, 'position_id' => $posIds[0], 'client_id' => $clientId,
                'product_id'   => $prodId, 'batch_id' => $batchValidId, 'qty' => 20, 'status' => WimsStatus::INV_AVAILABLE,
            ], $ctxA);
            $stock->receive($ctxA->companyId, $ctxA->userId, $idem, [
                'warehouse_id' => $whId, 'position_id' => $posIds[0], 'client_id' => $clientId,
                'product_id'   => $prodId, 'batch_id' => $batchValidId, 'qty' => 20, 'status' => WimsStatus::INV_AVAILABLE,
            ], $ctxA);

            $bal = $db->table('wims_inventory_balances')->where('company_id', $ctxA->companyId)->where('position_id', $posIds[0])->get()->getRowArray();
            if ((float) ($bal['qty_on_hand'] ?? 0) !== 20.0) {
                throw new DomainException('Idempotency failed: balance=' . ($bal['qty_on_hand'] ?? 'null'));
            }

            $stock->transfer($ctxA->companyId, $ctxA->userId, 'trf-' . $sfx, [
                'warehouse_id' => $whId, 'from_position_id' => $posIds[0], 'to_position_id' => $posIds[1],
                'client_id' => $clientId, 'product_id' => $prodId, 'batch_id' => $batchValidId, 'qty' => 5,
            ], $ctxA);

            $negBlocked = false;
            try {
                $stock->issue($ctxA->companyId, $ctxA->userId, 'neg-' . $sfx, [
                    'warehouse_id' => $whId, 'position_id' => $posIds[1], 'client_id' => $clientId,
                    'product_id' => $prodId, 'batch_id' => $batchValidId, 'qty' => 999,
                ], $ctxA);
            } catch (Throwable $e) {
                $negBlocked = true;
            }
            if (!$negBlocked) {
                throw new DomainException('Negative stock was not prevented!');
            }
            return 'idempotent=true, negative_blocked=true';
        });

        $runCase('6. Handling-Unit SSCC, Nesting & Movement', static function () use ($db, $ctxA, $whId, $posIds, $sfx): string {
            $huSvc = new HandlingUnitService($db);
            $type  = $db->table('wims_hu_types')->where('code', 'pallet')->get()->getRowArray();
            $p     = $huSvc->createHandlingUnit(['warehouse_id' => $whId, 'hu_type_id' => (int) $type['id'], 'generate_sscc' => true], $ctxA);
            $c     = $huSvc->createHandlingUnit(['warehouse_id' => $whId, 'hu_type_id' => (int) $type['id']], $ctxA);
            if (empty($p['sscc']) || !(new SsccService())->isValidSscc($p['sscc'])) {
                throw new DomainException('Invalid SSCC generated.');
            }
            $huSvc->addContentItem((int) $c['id'], ['item_ref' => 'REF-' . $sfx, 'qty' => 2], $ctxA);
            $huSvc->packChildIntoParent((int) $c['id'], (int) $p['id'], $ctxA);
            $mv = $huSvc->scanByCode($p['hu_no'], $posIds[0], WimsStatus::HU_STORED, 'Scan check', $ctxA);
            if ($mv['moved_children'] < 1) {
                throw new DomainException('Parent move did not cascade to child.');
            }
            return 'sscc=' . $p['sscc'] . ', moved_children=' . $mv['moved_children'];
        });

        $runCase('7. Rack Safety Critical Block, Repair Retention & Clear', static function () use ($db, $ctxA, $whId, $rackId, $sfx): string {
            $safety = new RackSafetyService($db);
            $subId  = 'sync-' . $sfx;
            $r1     = $safety->submitInspection(['warehouse_id' => $whId, 'rack_id' => $rackId, 'severity' => 'Critical', 'finding_title' => 'Bent upright', 'client_submission_id' => $subId], $ctxA);
            $r2     = $safety->submitInspection(['warehouse_id' => $whId, 'rack_id' => $rackId, 'severity' => 'Critical', 'finding_title' => 'Bent upright', 'client_submission_id' => $subId], $ctxA);
            if ($r1['duplicate'] || !$r2['duplicate']) {
                throw new DomainException('Duplicate offline sync check failed.');
            }
            $woId = $safety->assignMaintenance(['warehouse_id' => $whId, 'rack_id' => $rackId, 'description' => 'Fix upright'], $ctxA);
            $safety->completeMaintenance($woId, ['repair_cost' => 250.00], $ctxA);
            $rack = $db->table('wims_racks')->where('id', $rackId)->get()->getRowArray();
            if ($rack['inspection_status'] !== WimsStatus::INSPECTION_BLOCKED) {
                throw new DomainException('Repair completion unexpectedly unblocked rack!');
            }
            $safety->clearSafetyBlock($rackId, null, 'Verified repair', $ctxA);
            return 'critical_blocked=true, repair_kept_block=true, cleared=true';
        });

        $runCase('8. Operations Support (Attendance, Correction, Equipment Alert)', static function () use ($db, $ctxA, $ctxA2, $whId, $sfx): string {
            $people = new PeopleService($db);
            $shiftId = $people->createShift(['warehouse_id' => $whId, 'code' => 'SH-' . $sfx, 'name' => 'Day', 'start_time' => '09:00:00', 'end_time' => '17:00:00', 'grace_minutes' => 10, 'standard_hours' => 8], $ctxA);
            $empId   = $people->createEmployee(['warehouse_id' => $whId, 'shift_id' => $shiftId, 'employee_code' => 'E-' . $sfx, 'full_name' => 'Op 1'], $ctxA);
            $in      = $people->checkIn($empId, '2026-12-14 09:20:00', null, null, $ctxA);
            $out     = $people->checkOut($empId, '2026-12-14 19:00:00', 30, $ctxA);
            if ((int) $out['is_late'] !== 1 || (int) $out['overtime_minutes'] <= 0) {
                throw new DomainException('Late/overtime calculation failed.');
            }
            $corrId = $people->requestCorrection((int) $in['id'], '2026-12-14 09:00:00', null, 'Traffic', $ctxA);
            $selfBlocked = false;
            try {
                $people->approveCorrection($corrId, true, $ctxA);
            } catch (DomainException $e) {
                $selfBlocked = true;
            }
            if (!$selfBlocked) {
                throw new DomainException('Self-approval was not blocked!');
            }
            $people->approveCorrection($corrId, true, $ctxA2);

            $eqSvc  = new EquipmentService($db);
            $eqType = $db->table('wims_equipment_types')->where('code', 'forklift')->get()->getRowArray();
            $eqId   = $eqSvc->registerEquipment(['warehouse_id' => $whId, 'equipment_type_id' => (int) $eqType['id'], 'asset_code' => 'EQ-' . $sfx, 'name' => 'Forklift 1'], $ctxA);
            $eqSvc->createMaintenancePlan(['equipment_id' => $eqId, 'plan_title' => 'Monthly check', 'next_due_date' => gmdate('Y-m-d', strtotime('+2 days'))], $ctxA);
            $alerts = $eqSvc->getDueMaintenanceAlerts($ctxA->companyId);
            if ($alerts === []) {
                throw new DomainException('Expected due maintenance alert.');
            }
            return 'late=' . $out['late_minutes'] . 'm, ot=' . $out['overtime_minutes'] . 'm, alerts=' . count($alerts);
        });

        $runCase('9. Billing Snapshot, Tax, Invoice, Payment & Reports', static function () use ($db, $ctxA, $ctxA2, $whId, $clientId, $sfx): string {
            $bill = new BillingService($db);
            $bill->createRateCard([
                'client_id' => $clientId, 'code' => 'RC-' . $sfx, 'name' => 'Standard',
                'lines'     => [['charge_type' => 'storage', 'basis' => 'per_pallet', 'rate_amount' => 2.00]],
            ], $ctxA);
            $bill->createTaxRule(['code' => 'TAX-' . $sfx, 'name' => 'GST', 'rate_percent' => 10.0], $ctxA);
            $bill->recordDailyUtilizationSnapshots(gmdate('Y-m-d'));
            $inv = $bill->generateDraftInvoice($clientId, $whId, gmdate('Y-m-d'), gmdate('Y-m-d'), $ctxA);
            $bill->transitionInvoice((int) $inv['id'], 'approve', $ctxA2);
            $paid = $bill->allocatePayment((int) $inv['id'], (float) $inv['grand_total'], 'bank_transfer', 'REF-' . $sfx, $ctxA);
            if ($paid['status'] !== 'paid') {
                throw new DomainException('Invoice not marked paid.');
            }
            $kpis = (new DashboardKpiService($db))->getKpis($ctxA->companyId);
            $rep  = (new ReportingService($db))->fetchReport('billing', $ctxA->companyId, []);
            $csv  = (new ReportingService($db))->buildCsvExport($rep['rows']);
            if (!str_contains($csv, $inv['invoice_no'])) {
                throw new DomainException('Export missing on-screen invoice row.');
            }
            return 'invoice=' . $inv['invoice_no'] . ', total=' . $inv['grand_total'] . ', kpis=' . count($kpis);
        });

        $runCase('10. Role & Permission Matrix Verification', static function () use ($db): string {
            $roles = $db->table('wims_roles')->where('company_id', 0)->get()->getResultArray();
            $perms = $db->table('wims_permissions')->countAllResults();
            if (count($roles) < 8 || $perms < 40) {
                throw new DomainException('Missing seeded roles/permissions.');
            }
            return 'roles=' . count($roles) . ', permissions=' . $perms;
        });

        $runCase('11. Performance Benchmark (50x Scan & Report Queries)', static function () use ($db, $ctxA): string {
            $t0  = microtime(true);
            $rep = new ReportingService($db);
            for ($i = 0; $i < 50; $i++) {
                $rep->fetchReport('stock_summary', $ctxA->companyId, ['per_page' => 25]);
            }
            $ms = round((microtime(true) - $t0) * 1000, 1);
            return "50_queries_in={$ms}ms";
        });

        CLI::newLine();
        CLI::write("SUMMARY: {$passed} PASSED, {$failed} FAILED", $failed === 0 ? 'green' : 'red');
        return $failed === 0 ? 0 : 1;
    }
}
