<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use App\Libraries\Wims\WimsStatus;
use CodeIgniter\Database\Seeder;

class WimsWarehouseCategorySeeder extends Seeder
{
    public function run(): void
    {
        $now = gmdate('Y-m-d H:i:s');

        $categories = [
            ['general', 'General', 'Standard ambient warehouse storage'],
            ['perishable_cold', 'Perishable and Cold Storage', 'Temperature-controlled and perishable goods'],
            ['fragile', 'Fragile Goods', 'Breakable and delicate items requiring special handling'],
            ['bonded', 'Bonded', 'Customs-bonded warehouse facility'],
            ['hazardous', 'Hazardous', 'Dangerous goods and chemical storage'],
            ['ecommerce', 'E-Commerce Fulfilment', 'High-velocity piece-picking and parcel dispatch'],
            ['third_party_logistics', 'Third-Party Logistics', 'Multi-client 3PL contract warehousing'],
            ['airport_luggage', 'Airport or Luggage', 'Airside cargo and passenger luggage handling'],
            ['document_storage', 'Document Storage', 'Archival records and box storage'],
            ['high_value', 'High-Value', 'High-security caged and vault storage'],
        ];

        foreach ($categories as [$code, $name, $desc]) {
            $exists = $this->db->table('wims_warehouse_categories')
                ->where('company_id', 0)
                ->where('code', $code)
                ->countAllResults();

            if ($exists === 0) {
                $this->db->table('wims_warehouse_categories')->insert([
                    'company_id'  => 0,
                    'code'        => $code,
                    'name'        => $name,
                    'description' => $desc,
                    'is_default'  => 1,
                    'status'      => WimsStatus::ACTIVE,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]);
            }
        }
    }
}

