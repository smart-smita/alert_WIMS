<?php

namespace App\Controllers\Wims;

use App\Services\Wims\StockLedgerService;
use DomainException;

class Inventory extends WimsBaseController
{
    public function index()
    {
        $_SESSION['active_btn'] = 'WIMS';
        $_SESSION['active_tag'] = 'WimsInventory';

        $warehouses = $this->db->table('wims_warehouses')->where('status', 1)->orderBy('warehouse_name', 'ASC')->get()->getResultArray();
        $selectedWhId = (int) ($this->request->getGet('warehouse_id') ?? ($warehouses[0]['id'] ?? 0));

        $balances = $this->db->table('wims_inventory_balances b')
            ->select('b.*, p.sku, p.product_name, p.uom, pos.location_code, r.rack_code, w.warehouse_name')
            ->join('wims_products p', 'p.id = b.product_id', 'left')
            ->join('wims_positions pos', 'pos.id = b.position_id', 'left')
            ->join('wims_racks r', 'r.id = pos.rack_id', 'left')
            ->join('wims_warehouses w', 'w.id = b.warehouse_id', 'left');
        if ($selectedWhId > 0) {
            $balances->where('b.warehouse_id', $selectedWhId);
        }
        $balances = $balances->orderBy('b.id', 'DESC')->get()->getResultArray();

        $ledger = $this->db->table('wims_stock_transactions t')
            ->select('t.*, p.sku, p.product_name, fp.location_code AS from_code, tp.location_code AS to_code')
            ->join('wims_products p', 'p.id = t.product_id', 'left')
            ->join('wims_positions fp', 'fp.id = t.from_position_id', 'left')
            ->join('wims_positions tp', 'tp.id = t.to_position_id', 'left');
        if ($selectedWhId > 0) {
            $ledger->where('t.warehouse_id', $selectedWhId);
        }
        $ledger = $ledger->orderBy('t.id', 'DESC')->limit(50)->get()->getResultArray();

        $positions = $selectedWhId > 0
            ? $this->db->table('wims_positions')->where('warehouse_id', $selectedWhId)->orderBy('location_code', 'ASC')->get()->getResultArray()
            : [];

        $products = $this->db->table('wims_products')->where('status', 1)->orderBy('product_name', 'ASC')->get()->getResultArray();
        $clients  = $this->db->tableExists('alert_client')
            ? $this->db->table('alert_client')->select('client_name')->where('status', 1)->orderBy('client_name', 'ASC')->get()->getResultArray()
            : [];

        return view('Wims/inventory', [
            'title'        => 'Inventory & Stock Ledger',
            'warehouses'   => $warehouses,
            'selectedWhId' => $selectedWhId,
            'balances'     => $balances,
            'ledger'       => $ledger,
            'positions'    => $positions,
            'products'     => $products,
            'clients'      => $clients,
        ]);
    }

    public function receive()
    {
        if ($resp = $this->denyUnless(\App\Services\Wims\WimsRoleService::canTransactInventory())) {
            return $resp;
        }
        try {
            (new StockLedgerService($this->db))->receive($this->request->getPost(), $this->wimsUserId(), $this->wimsUserName());
            return redirect()->back()->with('success', 'Stock received and ledger recorded.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function transfer()
    {
        if ($resp = $this->denyUnless(\App\Services\Wims\WimsRoleService::canTransactInventory())) {
            return $resp;
        }
        try {
            (new StockLedgerService($this->db))->transfer($this->request->getPost(), $this->wimsUserId(), $this->wimsUserName());
            return redirect()->back()->with('success', 'Internal transfer completed and ledger recorded.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function dispatch()
    {
        if ($resp = $this->denyUnless(\App\Services\Wims\WimsRoleService::canTransactInventory())) {
            return $resp;
        }
        try {
            (new StockLedgerService($this->db))->dispatch($this->request->getPost(), $this->wimsUserId(), $this->wimsUserName());
            return redirect()->back()->with('success', 'Outbound dispatch completed and ledger recorded.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
