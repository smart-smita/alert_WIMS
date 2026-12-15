<?php

namespace App\Controllers\Wims;

use App\Services\Wims\WimsSchemaService;

class Dashboard extends WimsBaseController
{
    public function index()
    {
        $_SESSION['active_btn'] = 'WIMS';
        $_SESSION['active_tag'] = 'WimsDashboard';

        $companyId  = (int) (\App\Services\Wims\TenantContext::current()->companyId ?: (session()->get('wims_company_id') ?? 1));
        $warehouses = $this->db->table('wims_warehouses')
            ->where('company_id', $companyId)
            ->whereIn('status', ['active', 1, '1'])
            ->orderBy('warehouse_name', 'ASC')
            ->get()->getResultArray();
        $selectedWhId = (int) ($this->request->getGet('warehouse_id') ?? 0);

        $posBuilder = $this->db->table('wims_positions')->where('company_id', $companyId);
        if ($selectedWhId > 0) {
            $posBuilder->where('warehouse_id', $selectedWhId);
        }
        $positions = $posBuilder->get()->getResultArray();

        $counts = ['Empty' => 0, 'Occupied' => 0, 'Reserved' => 0, 'Blocked' => 0, 'Quarantine' => 0];
        foreach ($positions as $p) {
            $st = $p['position_status'] ?? 'Empty';
            $counts[$st] = ($counts[$st] ?? 0) + 1;
        }
        $totalPositions = count($positions);
        $occupancyPct = $totalPositions > 0 ? round(($counts['Occupied'] / $totalPositions) * 100, 1) : 0;

        $racksBuilder = $this->db->table('wims_racks')->where('company_id', $companyId)->whereIn('status', ['active', 1, '1']);
        if ($selectedWhId > 0) {
            $racksBuilder->where('warehouse_id', $selectedWhId);
        }
        $totalRacks = $racksBuilder->countAllResults();

        $balBuilder = $this->db->table('wims_inventory_balances')->selectSum('qty_on_hand')->where('qty_on_hand >', 0);
        if ($selectedWhId > 0) {
            $balBuilder->where('warehouse_id', $selectedWhId);
        }
        $totalUnits = (float) ($balBuilder->get()->getRowArray()['qty_on_hand'] ?? 0);

        $expiringBuilder = $this->db->table('wims_inventory_balances b')
            ->select('b.*, p.sku, p.product_name, pos.location_code, pb.expiry_date, pb.batch_no')
            ->join('wims_products p', 'p.id = b.product_id', 'left')
            ->join('wims_positions pos', 'pos.id = b.position_id', 'left')
            ->join('wims_product_batches pb', 'pb.id = b.batch_id', 'left')
            ->where('b.qty_on_hand >', 0)
            ->where('pb.expiry_date IS NOT NULL', null, false)
            ->where('pb.expiry_date <=', date('Y-m-d', strtotime('+30 days')));
        if ($selectedWhId > 0) {
            $expiringBuilder->where('b.warehouse_id', $selectedWhId);
        }
        $expiringItems = $expiringBuilder->orderBy('pb.expiry_date', 'ASC')->limit(10)->get()->getResultArray();

        $safetyBuilder = $this->db->table('wims_rack_inspections i')
            ->select('i.*, r.rack_code, w.warehouse_name')
            ->join('wims_racks r', 'r.id = i.rack_id', 'left')
            ->join('wims_warehouses w', 'w.id = i.warehouse_id', 'left')
            ->where('i.inspection_status !=', 'Cleared');
        if ($selectedWhId > 0) {
            $safetyBuilder->where('i.warehouse_id', $selectedWhId);
        }
        $openFindings = $safetyBuilder->orderBy('i.id', 'DESC')->limit(10)->get()->getResultArray();

        $txnBuilder = $this->db->table('wims_stock_transactions t')
            ->select('t.*, p.sku, p.product_name, fp.location_code AS from_code, tp.location_code AS to_code')
            ->join('wims_products p', 'p.id = t.product_id', 'left')
            ->join('wims_positions fp', 'fp.id = t.from_position_id', 'left')
            ->join('wims_positions tp', 'tp.id = t.to_position_id', 'left');
        if ($selectedWhId > 0) {
            $txnBuilder->where('t.warehouse_id', $selectedWhId);
        }
        $recentTxns = $txnBuilder->orderBy('t.id', 'DESC')->limit(10)->get()->getResultArray();

        return view('Wims/dashboard', [
            'title'          => 'WIMS Dashboard',
            'warehouses'     => $warehouses,
            'selectedWhId'   => $selectedWhId,
            'totalRacks'     => $totalRacks,
            'totalPositions' => $totalPositions,
            'counts'         => $counts,
            'occupancyPct'   => $occupancyPct,
            'totalUnits'     => $totalUnits,
            'expiringItems'  => $expiringItems,
            'openFindings'   => $openFindings,
            'recentTxns'     => $recentTxns,
        ]);
    }

    public function seedDemo()
    {
        if ($resp = $this->denyUnless(\App\Services\Wims\WimsRoleService::canManageStructure())) {
            return $resp;
        }
        $seeded = (new WimsSchemaService($this->db))->seedDemoIfEmpty($this->wimsUserId(), $this->wimsUserName());
        if ($seeded) {
            return redirect()->to(base_url('wims'))->with('success', 'Demo warehouse, racks, positions, products, and sample stock loaded.');
        }

        return redirect()->to(base_url('wims'))->with('info', 'Warehouses already exist; demo seed skipped.');
    }
}

