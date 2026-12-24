<?php

namespace App\Services\Wims;

use CodeIgniter\Database\BaseConnection;

class WimsSchemaService
{
    private BaseConnection $db;

    public function __construct(BaseConnection $db)
    {
        $this->db = $db;
    }

    /**
     * Ensures WIMS tables exist even if CLI migrations were not executed yet.
     */
    public function ensureTablesExist(): void
    {
        if ($this->db->tableExists('wims_warehouses') && $this->db->tableExists('wims_rack_inspections')) {
            return;
        }

        require_once APPPATH . 'Database/Migrations/2026-12-07-000001_CreateWimsTables.php';
        $migration = new \App\Database\Migrations\CreateWimsTables();
        $migration->up();
    }

    /**
     * Seeds a realistic demo warehouse, zones, racks, positions, products, and stock
     * only if no warehouses exist yet.
     */
    public function seedDemoIfEmpty(?int $userId = null, string $userName = 'System'): bool
    {
        $this->ensureTablesExist();

        if ($this->db->table('wims_warehouses')->countAllResults() > 0) {
            return false;
        }

        $now = date('Y-m-d H:i:s');

        $this->db->table('wims_warehouses')->insert([
            'warehouse_code'         => 'WH01',
            'warehouse_name'         => 'Mumbai Central Fulfillment Hub',
            'region'                 => 'West',
            'cluster'                => 'Mumbai Metro',
            'account_name'           => 'ALERT Logistics',
            'address'                => 'Plot 14, MIDC Taloja, Navi Mumbai 410208',
            'length_m'               => 80.00,
            'width_m'                => 50.00,
            'height_m'               => 12.00,
            'total_capacity_pallets' => 480,
            'status'                 => 1,
            'created_by'             => $userId,
            'created_at'             => $now,
            'updated_at'             => $now,
        ]);
        $whId = (int) $this->db->insertID();

        $zones = [
            ['zone_code' => 'Z01', 'zone_name' => 'Ambient High-Bay', 'zone_type' => 'Ambient', 'color_hex' => '#3699FF'],
            ['zone_code' => 'Z02', 'zone_name' => 'Cold Storage', 'zone_type' => 'Cold', 'color_hex' => '#0BB783'],
            ['zone_code' => 'Z03', 'zone_name' => 'Quarantine & Hold', 'zone_type' => 'Quarantine', 'color_hex' => '#F64E60'],
        ];
        $zoneIds = [];
        foreach ($zones as $z) {
            $this->db->table('wims_zones')->insert([
                'warehouse_id' => $whId,
                'zone_code'    => $z['zone_code'],
                'zone_name'    => $z['zone_name'],
                'zone_type'    => $z['zone_type'],
                'color_hex'    => $z['color_hex'],
                'status'       => 1,
                'created_at'   => $now,
            ]);
            $zoneIds[$z['zone_code']] = (int) $this->db->insertID();
        }

        $rackGen = new RackGeneratorService($this->db);
        $r1 = $rackGen->createRackWithPositions([
            'warehouse_id'      => $whId,
            'zone_id'           => $zoneIds['Z01'],
            'aisle_code'        => 'A01',
            'rack_row'          => 'RR01',
            'rack_code'         => 'RK001',
            'rack_name'         => 'Selective Rack 01',
            'rack_type'         => 'Selective',
            'bays_count'        => 4,
            'levels_count'      => 3,
            'positions_per_bay' => 2,
            'max_load_kg'       => 6000,
            'pos_x'             => 40,
            'pos_y'             => 50,
            'width_px'          => 240,
            'height_px'         => 64,
            'orientation'       => 'H',
        ]);
        $r2 = $rackGen->createRackWithPositions([
            'warehouse_id'      => $whId,
            'zone_id'           => $zoneIds['Z01'],
            'aisle_code'        => 'A01',
            'rack_row'          => 'RR02',
            'rack_code'         => 'RK002',
            'rack_name'         => 'Selective Rack 02',
            'rack_type'         => 'Selective',
            'bays_count'        => 4,
            'levels_count'      => 3,
            'positions_per_bay' => 2,
            'max_load_kg'       => 6000,
            'pos_x'             => 40,
            'pos_y'             => 160,
            'width_px'          => 240,
            'height_px'         => 64,
            'orientation'       => 'H',
        ]);
        $r3 = $rackGen->createRackWithPositions([
            'warehouse_id'      => $whId,
            'zone_id'           => $zoneIds['Z02'],
            'aisle_code'        => 'A02',
            'rack_row'          => 'RR01',
            'rack_code'         => 'RK003',
            'rack_name'         => 'Cold Chain Rack 03',
            'rack_type'         => 'Drive-In',
            'bays_count'        => 3,
            'levels_count'      => 3,
            'positions_per_bay' => 2,
            'max_load_kg'       => 4500,
            'pos_x'             => 340,
            'pos_y'             => 50,
            'width_px'          => 200,
            'height_px'         => 64,
            'orientation'       => 'H',
        ]);
        $r4 = $rackGen->createRackWithPositions([
            'warehouse_id'      => $whId,
            'zone_id'           => $zoneIds['Z03'],
            'aisle_code'        => 'A03',
            'rack_row'          => 'RR01',
            'rack_code'         => 'RK004',
            'rack_name'         => 'Quarantine Bay 04',
            'rack_type'         => 'Floor',
            'bays_count'        => 2,
            'levels_count'      => 2,
            'positions_per_bay' => 2,
            'max_load_kg'       => 3000,
            'pos_x'             => 340,
            'pos_y'             => 160,
            'width_px'          => 160,
            'height_px'         => 64,
            'orientation'       => 'H',
        ]);

        // Sample Products
        $products = [
            ['sku' => 'SKU-1001', 'gtin' => '8901001000011', 'product_name' => 'Industrial Safety Helmet (Yellow)', 'category' => 'PPE', 'uom' => 'BOX', 'weight_kg' => 8.5, 'is_fragile' => 0, 'is_hazardous' => 0, 'requires_expiry' => 0, 'min_stock_alert' => 15],
            ['sku' => 'SKU-1002', 'gtin' => '8901001000028', 'product_name' => 'Cold-Chain Vaccine Carrier Pack', 'category' => 'Pharma', 'uom' => 'PALLET', 'weight_kg' => 42.0, 'is_fragile' => 1, 'is_hazardous' => 0, 'requires_expiry' => 1, 'min_stock_alert' => 5],
            ['sku' => 'SKU-1003', 'gtin' => '8901001000035', 'product_name' => 'Lithium Battery Module 48V', 'category' => 'Electronics', 'uom' => 'PCS', 'weight_kg' => 18.0, 'is_fragile' => 1, 'is_hazardous' => 1, 'requires_expiry' => 0, 'min_stock_alert' => 10],
        ];
        $prodIds = [];
        foreach ($products as $p) {
            $this->db->table('wims_products')->insert(array_merge($p, [
                'status'     => 1,
                'created_at' => $now,
            ]));
            $prodIds[] = (int) $this->db->insertID();
        }

        // Put sample stock into a few positions
        $posR1 = $this->db->table('wims_positions')->where('rack_id', $r1)->orderBy('id', 'ASC')->get()->getResultArray();
        $posR3 = $this->db->table('wims_positions')->where('rack_id', $r3)->orderBy('id', 'ASC')->get()->getResultArray();
        $posR4 = $this->db->table('wims_positions')->where('rack_id', $r4)->orderBy('id', 'ASC')->get()->getResultArray();

        $ledger = new StockLedgerService($this->db);
        if (!empty($posR1[0])) {
            $ledger->receive([
                'warehouse_id' => $whId,
                'position_id'  => $posR1[0]['id'],
                'product_id'   => $prodIds[0],
                'batch_no'     => 'BCH-2026-01',
                'qty'          => 40,
                'reference_no' => 'GRN-0001',
                'remarks'      => 'Initial demo inbound',
            ], $userId, $userName);
        }
        if (!empty($posR1[1])) {
            $ledger->receive([
                'warehouse_id' => $whId,
                'position_id'  => $posR1[1]['id'],
                'product_id'   => $prodIds[2],
                'batch_no'     => 'BCH-2026-02',
                'qty'          => 12,
                'reference_no' => 'GRN-0002',
                'remarks'      => 'Initial demo inbound',
            ], $userId, $userName);
        }
        if (!empty($posR3[0])) {
            $ledger->receive([
                'warehouse_id' => $whId,
                'position_id'  => $posR3[0]['id'],
                'product_id'   => $prodIds[1],
                'batch_no'     => 'PHM-2026-09',
                'expiry_date'  => date('Y-m-d', strtotime('+12 days')),
                'qty'          => 20,
                'reference_no' => 'GRN-0003',
                'remarks'      => 'Near-expiry cold chain batch',
            ], $userId, $userName);
        }

        // Reserve one position & block one rack/position for safety demo
        if (!empty($posR1[2])) {
            $this->db->table('wims_positions')->where('id', $posR1[2]['id'])->update(['position_status' => 'Reserved']);
        }
        if (!empty($posR4[0])) {
            $this->db->table('wims_positions')->where('id', $posR4[0]['id'])->update([
                'position_status' => 'Blocked',
                'block_reason'    => 'Beam deflection detected during inspection',
            ]);
            $this->db->table('wims_racks')->where('id', $r4)->update(['safety_status' => 'Blocked']);
            $this->db->table('wims_rack_inspections')->insert([
                'warehouse_id'      => $whId,
                'rack_id'           => $r4,
                'position_id'       => $posR4[0]['id'],
                'inspection_date'   => date('Y-m-d'),
                'inspector_id'      => $userId,
                'inspector_name'    => $userName,
                'severity'          => 'Critical',
                'finding_title'     => 'Upright beam bent at Baseplate',
                'finding_details'   => 'Forklift impact on upright post. Position blocked pending repair & verification.',
                'inspection_status' => 'Open',
                'blocks_location'   => 1,
                'created_at'        => $now,
            ]);
        }

        return true;
    }
}

