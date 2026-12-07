<?php

namespace App\Controllers\Wims;

use App\Services\Wims\RackGeneratorService;
use DomainException;

class Structure extends WimsBaseController
{
    public function index()
    {
        $_SESSION['active_btn'] = 'WIMS';
        $_SESSION['active_tag'] = 'WimsStructure';

        $warehouses = $this->db->table('wims_warehouses')->orderBy('id', 'DESC')->get()->getResultArray();
        $selectedWhId = (int) ($this->request->getGet('warehouse_id') ?? ($warehouses[0]['id'] ?? 0));

        $zones = $selectedWhId > 0
            ? $this->db->table('wims_zones')->where('warehouse_id', $selectedWhId)->orderBy('zone_code', 'ASC')->get()->getResultArray()
            : [];

        $racks = $selectedWhId > 0
            ? $this->db->table('wims_racks r')
                ->select('r.*, z.zone_code, z.zone_name')
                ->join('wims_zones z', 'z.id = r.zone_id', 'left')
                ->where('r.warehouse_id', $selectedWhId)
                ->orderBy('r.id', 'DESC')
                ->get()
                ->getResultArray()
            : [];

        return view('Wims/structure', [
            'title'        => 'Warehouses, Zones & Bulk Rack Generator',
            'warehouses'   => $warehouses,
            'selectedWhId' => $selectedWhId,
            'zones'        => $zones,
            'racks'        => $racks,
        ]);
    }

    public function storeWarehouse()
    {
        if ($resp = $this->denyUnless(\App\Services\Wims\WimsRoleService::canManageStructure())) {
            return $resp;
        }
        $code = strtoupper(trim((string) $this->request->getPost('warehouse_code')));
        $name = trim((string) $this->request->getPost('warehouse_name'));
        if ($code === '' || $name === '') {
            return redirect()->back()->with('error', 'Warehouse code and name are required.');
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('wims_warehouses')->insert([
            'warehouse_code'         => $code,
            'warehouse_name'         => $name,
            'region'                 => trim((string) $this->request->getPost('region')),
            'cluster'                => trim((string) $this->request->getPost('cluster')),
            'account_name'           => trim((string) $this->request->getPost('account_name')),
            'address'                => trim((string) $this->request->getPost('address')),
            'length_m'               => (float) ($this->request->getPost('length_m') ?: 60),
            'width_m'                => (float) ($this->request->getPost('width_m') ?: 40),
            'height_m'               => (float) ($this->request->getPost('height_m') ?: 12),
            'total_capacity_pallets' => (int) ($this->request->getPost('total_capacity_pallets') ?: 0),
            'status'                 => 1,
            'created_by'             => $this->wimsUserId(),
            'created_at'             => $now,
            'updated_at'             => $now,
        ]);
        $whId = (int) $this->db->insertID();

        return redirect()->to(base_url('wims/structure?warehouse_id=' . $whId))->with('success', "Warehouse {$code} created.");
    }

    public function storeZone()
    {
        if ($resp = $this->denyUnless(\App\Services\Wims\WimsRoleService::canManageStructure())) {
            return $resp;
        }
        $whId = (int) $this->request->getPost('warehouse_id');
        $code = strtoupper(trim((string) $this->request->getPost('zone_code')));
        $name = trim((string) $this->request->getPost('zone_name'));
        if ($whId <= 0 || $code === '' || $name === '') {
            return redirect()->back()->with('error', 'Warehouse, Zone Code, and Zone Name are required.');
        }

        $this->db->table('wims_zones')->insert([
            'warehouse_id' => $whId,
            'zone_code'    => $code,
            'zone_name'    => $name,
            'zone_type'    => trim((string) $this->request->getPost('zone_type')) ?: 'Ambient',
            'color_hex'    => trim((string) $this->request->getPost('color_hex')) ?: '#3699FF',
            'status'       => 1,
            'created_at'   => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(base_url('wims/structure?warehouse_id=' . $whId))->with('success', "Zone {$code} added.");
    }

    public function storeRack()
    {
        if ($resp = $this->denyUnless(\App\Services\Wims\WimsRoleService::canManageStructure())) {
            return $resp;
        }
        $whId = (int) $this->request->getPost('warehouse_id');
        try {
            (new RackGeneratorService($this->db))->createRackWithPositions($this->request->getPost());
            return redirect()->to(base_url('wims/structure?warehouse_id=' . $whId))->with('success', 'Rack and all storage positions generated.');
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}

