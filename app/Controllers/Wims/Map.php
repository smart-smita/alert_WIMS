<?php

namespace App\Controllers\Wims;

class Map extends WimsBaseController
{
    public function index()
    {
        $_SESSION['active_btn'] = 'WIMS';
        $_SESSION['active_tag'] = 'WimsMap';

        $warehouses = $this->db->table('wims_warehouses')->where('status', 1)->orderBy('warehouse_name', 'ASC')->get()->getResultArray();
        $selectedWhId = (int) ($this->request->getGet('warehouse_id') ?? ($warehouses[0]['id'] ?? 0));

        $zones = [];
        $racks = [];
        if ($selectedWhId > 0) {
            $zones = $this->db->table('wims_zones')->where('warehouse_id', $selectedWhId)->where('status', 1)->get()->getResultArray();
            $racks = $this->db->table('wims_racks r')
                ->select('r.*, z.zone_code, z.zone_name, z.color_hex')
                ->join('wims_zones z', 'z.id = r.zone_id', 'left')
                ->where('r.warehouse_id', $selectedWhId)
                ->where('r.status', 1)
                ->orderBy('r.rack_code', 'ASC')
                ->get()
                ->getResultArray();

            foreach ($racks as &$rack) {
                $posRows = $this->db->table('wims_positions')
                    ->select('position_status')
                    ->where('rack_id', $rack['id'])
                    ->get()
                    ->getResultArray();
                $total = count($posRows);
                $occ = 0;
                $blk = 0;
                foreach ($posRows as $pr) {
                    if ($pr['position_status'] === 'Occupied') $occ++;
                    if ($pr['position_status'] === 'Blocked') $blk++;
                }
                $rack['total_positions'] = $total;
                $rack['occupied_positions'] = $occ;
                $rack['blocked_positions'] = $blk;
                $rack['occupancy_pct'] = $total > 0 ? round(($occ / $total) * 100) : 0;
            }
            unset($rack);
        }

        return view('Wims/map', [
            'title'        => 'Visual Warehouse Map & Rack Elevation',
            'warehouses'   => $warehouses,
            'selectedWhId' => $selectedWhId,
            'zones'        => $zones,
            'racks'        => $racks,
        ]);
    }

    public function rackDetails(int $rackId)
    {
        $rack = $this->db->table('wims_racks r')
            ->select('r.*, z.zone_code, z.zone_name, z.color_hex, w.warehouse_code, w.warehouse_name')
            ->join('wims_zones z', 'z.id = r.zone_id', 'left')
            ->join('wims_warehouses w', 'w.id = r.warehouse_id', 'left')
            ->where('r.id', $rackId)
            ->get()
            ->getRowArray();

        if (!$rack) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Rack not found']);
        }

        $positions = $this->db->table('wims_positions')
            ->where('rack_id', $rackId)
            ->orderBy('level_no', 'DESC')
            ->orderBy('bay_no', 'ASC')
            ->orderBy('position_no', 'ASC')
            ->get()
            ->getResultArray();

        $balances = $this->db->table('wims_inventory_balances b')
            ->select('b.*, p.sku, p.product_name, p.uom, p.is_fragile, p.is_hazardous')
            ->join('wims_products p', 'p.id = b.product_id', 'left')
            ->whereIn('b.position_id', array_column($positions, 'id') ?: [0])
            ->where('b.qty_on_hand >', 0)
            ->get()
            ->getResultArray();

        $byPosition = [];
        foreach ($balances as $b) {
            $byPosition[$b['position_id']][] = $b;
        }
        foreach ($positions as &$pos) {
            $pos['items'] = $byPosition[$pos['id']] ?? [];
        }
        unset($pos);

        return $this->response->setJSON([
            'rack'      => $rack,
            'positions' => $positions,
        ]);
    }

    public function saveLayout()
    {
        if (!\App\Services\Wims\WimsRoleService::canManageStructure()) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Permission denied']);
        }
        $payload = $this->request->getJSON(true);
        $items = $payload['racks'] ?? [];
        if (!is_array($items)) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Invalid payload']);
        }

        foreach ($items as $item) {
            $id = (int) ($item['id'] ?? 0);
            if ($id > 0) {
                $this->db->table('wims_racks')->where('id', $id)->update([
                    'pos_x' => max(0, (int) ($item['pos_x'] ?? 0)),
                    'pos_y' => max(0, (int) ($item['pos_y'] ?? 0)),
                ]);
            }
        }

        return $this->response->setJSON(['status' => 'ok']);
    }
}

