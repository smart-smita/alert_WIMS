<?php

declare(strict_types=1);

namespace App\Controllers\Wims;

use App\Controllers\BaseController;
use App\Services\Wims\AdjustmentCountService;
use App\Services\Wims\StockService;
use App\Services\Wims\TenantContext;
use App\Services\Wims\WarehouseMasterService;
use Config\Database;
use DomainException;

class InventoryEngine extends BaseController
{
    public function dashboard()
    {
        $_SESSION['active_tag'] = 'WimsInvDashboard';
        $ctx        = TenantContext::current();
        $db         = Database::connect();
        $warehouses = (new WarehouseMasterService($db))->listForCompany($ctx->companyId);
        $whId       = (int) ($this->request->getGet('warehouse_id') ?? ($warehouses[0]['id'] ?? 0));

        $balances = $db->table('wims_inventory_balances b')
            ->select('b.*, (b.qty_on_hand - b.qty_reserved) AS qty_available, p.sku, p.product_name, pos.location_code, r.rack_code')
            ->join('wims_products p', 'p.id = b.product_id', 'left')
            ->join('wims_positions pos', 'pos.id = b.position_id', 'left')
            ->join('wims_racks r', 'r.id = pos.rack_id', 'left')
            ->where('b.company_id', $ctx->companyId)
            ->where('b.qty_on_hand >', 0);
        if ($whId > 0) {
            $balances->where('b.warehouse_id', $whId);
        }

        return view('Wims/inventory_engine/dashboard', [
            'title'        => 'Inventory Dashboard',
            'warehouses'   => $warehouses,
            'selectedWhId' => $whId,
            'balances'     => $balances->orderBy('b.id', 'DESC')->limit(100)->get()->getResultArray(),
        ]);
    }

    public function ledger()
    {
        $_SESSION['active_tag'] = 'WimsLedger';
        $ctx  = TenantContext::current();
        $db   = Database::connect();
        $type = trim((string) ($this->request->getGet('txn_type') ?? ''));

        $builder = $db->table('wims_stock_transactions t')
            ->select('t.*, p.sku, p.product_name, fp.location_code AS from_code, tp.location_code AS to_code')
            ->join('wims_products p', 'p.id = t.product_id', 'left')
            ->join('wims_positions fp', 'fp.id = t.from_position_id', 'left')
            ->join('wims_positions tp', 'tp.id = t.to_position_id', 'left')
            ->where('t.company_id', $ctx->companyId);
        if ($type !== '') {
            $builder->where('t.txn_type', $type);
        }

        return view('Wims/inventory_engine/ledger', [
            'title' => 'Stock Ledger',
            'txns'  => $builder->orderBy('t.id', 'DESC')->limit(100)->get()->getResultArray(),
            'type'  => $type,
        ]);
    }

    public function transferForm()
    {
        $_SESSION['active_tag'] = 'WimsTransfer';
        $ctx = TenantContext::current();
        $db  = Database::connect();

        return view('Wims/inventory_engine/transfer', [
            'title'     => 'Stock Receive & Transfer',
            'positions' => $db->table('wims_positions')->where('company_id', $ctx->companyId)->orderBy('location_code', 'ASC')->get()->getResultArray(),
            'products'  => $db->table('wims_products')->where('company_id', $ctx->companyId)->orderBy('sku', 'ASC')->get()->getResultArray(),
        ]);
    }

    public function executeTransfer()
    {
        $ctx = TenantContext::current();
        $key = (string) ($this->request->getPost('idempotency_key') ?: bin2hex(random_bytes(8)));
        $op  = (string) ($this->request->getPost('op') ?: 'transfer');

        try {
            $svc = new StockService(Database::connect());
            if ($op === 'receive') {
                $svc->receive($ctx->companyId, $ctx->userId, $key, $this->request->getPost(), $ctx);
            } elseif ($op === 'issue') {
                $svc->issue($ctx->companyId, $ctx->userId, $key, $this->request->getPost(), $ctx);
            } else {
                $svc->transfer($ctx->companyId, $ctx->userId, $key, $this->request->getPost(), $ctx);
            }
            return redirect()->to(base_url('wims/inv/ledger'))->with('success', ucfirst($op) . ' recorded in ledger.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function adjustments()
    {
        $_SESSION['active_tag'] = 'WimsAdjustments';
        $ctx = TenantContext::current();
        $db  = Database::connect();

        return view('Wims/inventory_engine/adjustments', [
            'title'      => 'Stock Adjustments',
            'requests'   => $db->table('wims_adjustment_requests')->where('company_id', $ctx->companyId)->orderBy('id', 'DESC')->get()->getResultArray(),
            'warehouses' => (new WarehouseMasterService($db))->listForCompany($ctx->companyId),
            'positions'  => $db->table('wims_positions')->where('company_id', $ctx->companyId)->orderBy('location_code', 'ASC')->get()->getResultArray(),
            'products'   => $db->table('wims_products')->where('company_id', $ctx->companyId)->orderBy('sku', 'ASC')->get()->getResultArray(),
        ]);
    }

    public function requestAdjustment()
    {
        try {
            (new AdjustmentCountService(Database::connect()))->requestAdjustment($this->request->getPost(), TenantContext::current());
            return redirect()->to(base_url('wims/inv/adjustments'))->with('success', 'Adjustment request submitted.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function approveAdjustment(int $id)
    {
        $ctx = TenantContext::current();
        try {
            (new AdjustmentCountService(Database::connect()))->approveAdjustment($id, 'web-adj-' . $id, $ctx);
            return redirect()->to(base_url('wims/inv/adjustments'))->with('success', 'Adjustment approved and posted.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function counts()
    {
        $_SESSION['active_tag'] = 'WimsCounts';
        $ctx = TenantContext::current();
        $db  = Database::connect();

        return view('Wims/inventory_engine/counts', [
            'title'      => 'Cycle & Full Counts',
            'counts'     => $db->table('wims_counts')->where('company_id', $ctx->companyId)->orderBy('id', 'DESC')->get()->getResultArray(),
            'warehouses' => (new WarehouseMasterService($db))->listForCompany($ctx->companyId),
        ]);
    }

    public function storeCount()
    {
        try {
            (new AdjustmentCountService(Database::connect()))->createCount($this->request->getPost(), TenantContext::current());
            return redirect()->to(base_url('wims/inv/counts'))->with('success', 'Count sheet created.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}

