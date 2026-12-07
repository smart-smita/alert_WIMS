<?php

namespace App\Controllers\Wims;

class Safety extends WimsBaseController
{
    public function index()
    {
        $_SESSION['active_btn'] = 'WIMS';
        $_SESSION['active_tag'] = 'WimsSafety';

        $warehouses = $this->db->table('wims_warehouses')->where('status', 1)->orderBy('warehouse_name', 'ASC')->get()->getResultArray();
        $selectedWhId = (int) ($this->request->getGet('warehouse_id') ?? ($warehouses[0]['id'] ?? 0));

        $racks = $selectedWhId > 0
            ? $this->db->table('wims_racks')->where('warehouse_id', $selectedWhId)->where('status', 1)->orderBy('rack_code', 'ASC')->get()->getResultArray()
            : [];

        $positions = $selectedWhId > 0
            ? $this->db->table('wims_positions')->where('warehouse_id', $selectedWhId)->orderBy('location_code', 'ASC')->get()->getResultArray()
            : [];

        $inspectionsBuilder = $this->db->table('wims_rack_inspections i')
            ->select('i.*, w.warehouse_name, r.rack_code, p.location_code')
            ->join('wims_warehouses w', 'w.id = i.warehouse_id', 'left')
            ->join('wims_racks r', 'r.id = i.rack_id', 'left')
            ->join('wims_positions p', 'p.id = i.position_id', 'left');
        if ($selectedWhId > 0) {
            $inspectionsBuilder->where('i.warehouse_id', $selectedWhId);
        }
        $inspections = $inspectionsBuilder->orderBy('i.id', 'DESC')->get()->getResultArray();

        return view('Wims/safety', [
            'title'        => 'Rack Safety Inspections & Blocking',
            'warehouses'   => $warehouses,
            'selectedWhId' => $selectedWhId,
            'racks'        => $racks,
            'positions'    => $positions,
            'inspections'  => $inspections,
        ]);
    }

    public function store()
    {
        if ($resp = $this->denyUnless(\App\Services\Wims\WimsRoleService::canReportSafety())) {
            return $resp;
        }
        $whId     = (int) $this->request->getPost('warehouse_id');
        $rackId   = (int) $this->request->getPost('rack_id');
        $posId    = (int) ($this->request->getPost('position_id') ?: 0);
        $severity = trim((string) ($this->request->getPost('severity') ?: 'Medium'));
        $title    = trim((string) $this->request->getPost('finding_title'));
        $blockLoc = $this->request->getPost('blocks_location') || $severity === 'Critical' ? 1 : 0;

        if ($whId <= 0 || $rackId <= 0 || $title === '') {
            return redirect()->back()->with('error', 'Warehouse, Rack, and Finding Title are required.');
        }

        $this->db->transStart();
        $this->db->table('wims_rack_inspections')->insert([
            'warehouse_id'      => $whId,
            'rack_id'           => $rackId,
            'position_id'       => $posId > 0 ? $posId : null,
            'inspection_date'   => $this->request->getPost('inspection_date') ?: date('Y-m-d'),
            'inspector_id'      => $this->wimsUserId(),
            'inspector_name'    => $this->wimsUserName(),
            'severity'          => $severity,
            'finding_title'     => $title,
            'finding_details'   => trim((string) $this->request->getPost('finding_details')),
            'action_taken'      => trim((string) $this->request->getPost('action_taken')),
            'inspection_status' => 'Open',
            'blocks_location'   => $blockLoc,
            'created_at'        => date('Y-m-d H:i:s'),
        ]);

        if ($blockLoc === 1) {
            $this->db->table('wims_racks')->where('id', $rackId)->update(['safety_status' => 'Blocked']);
            if ($posId > 0) {
                $this->db->table('wims_positions')->where('id', $posId)->update([
                    'position_status' => 'Blocked',
                    'block_reason'    => $title,
                ]);
            }
        } elseif ($severity === 'High') {
            $this->db->table('wims_racks')->where('id', $rackId)->where('safety_status', 'Safe')->update(['safety_status' => 'Caution']);
        }
        $this->db->transComplete();

        return redirect()->to(base_url('wims/safety?warehouse_id=' . $whId))->with('success', 'Rack inspection recorded.');
    }

    public function clear(int $inspectionId)
    {
        if ($resp = $this->denyUnless(\App\Services\Wims\WimsRoleService::canClearSafety(), 'Only Warehouse Managers or Admins can clear safety blocks.')) {
            return $resp;
        }
        $row = $this->db->table('wims_rack_inspections')->where('id', $inspectionId)->get()->getRowArray();
        if (!$row) {
            return redirect()->back()->with('error', 'Inspection record not found.');
        }

        $this->db->transStart();
        $this->db->table('wims_rack_inspections')->where('id', $inspectionId)->update([
            'inspection_status' => 'Cleared',
            'cleared_by'        => $this->wimsUserName(),
            'cleared_at'        => date('Y-m-d H:i:s'),
        ]);

        // Unblock position if no other open blocking findings exist
        if (!empty($row['position_id'])) {
            $otherPosBlocks = $this->db->table('wims_rack_inspections')
                ->where('position_id', $row['position_id'])
                ->where('inspection_status !=', 'Cleared')
                ->where('blocks_location', 1)
                ->countAllResults();
            if ($otherPosBlocks === 0) {
                $hasStock = (float) ($this->db->table('wims_inventory_balances')->selectSum('qty_on_hand')->where('position_id', $row['position_id'])->get()->getRowArray()['qty_on_hand'] ?? 0) > 0;
                $this->db->table('wims_positions')->where('id', $row['position_id'])->update([
                    'position_status' => $hasStock ? 'Occupied' : 'Empty',
                    'block_reason'    => null,
                ]);
            }
        }

        // Reset rack safety status if no open findings remain
        $openRack = $this->db->table('wims_rack_inspections')
            ->where('rack_id', $row['rack_id'])
            ->where('inspection_status !=', 'Cleared')
            ->countAllResults();
        if ($openRack === 0) {
            $this->db->table('wims_racks')->where('id', $row['rack_id'])->update(['safety_status' => 'Safe']);
        }
        $this->db->transComplete();

        return redirect()->to(base_url('wims/safety?warehouse_id=' . $row['warehouse_id']))->with('success', 'Safety finding verified and cleared.');
    }
}

