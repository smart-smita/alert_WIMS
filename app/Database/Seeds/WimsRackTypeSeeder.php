<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use App\Libraries\Wims\WimsStatus;
use CodeIgniter\Database\Seeder;

class WimsRackTypeSeeder extends Seeder
{
    public function run(): void
    {
        $now = gmdate('Y-m-d H:i:s');

        $types = [
            ['selective', 'Selective', 'Standard selective pallet racking'],
            ['drive_in', 'Drive-In', 'High-density drive-in/drive-through racking'],
            ['push_back', 'Push-Back', 'Gravity push-back pallet lanes'],
            ['cantilever', 'Cantilever', 'Long-span arms for pipes, timber, and sheets'],
            ['shelving', 'Shelving', 'Light-duty bin and carton shelving'],
            ['heavy_duty', 'Heavy-Duty', 'Reinforced structural heavy load racking'],
            ['mezzanine', 'Mezzanine', 'Multi-tier elevated mezzanine racking'],
            ['mobile', 'Mobile', 'Motorized or track-mounted mobile racking'],
            ['cold_storage', 'Cold Storage', 'Galvanized racking rated for sub-zero chambers'],
            ['custom', 'Custom', 'Custom-engineered storage rack'],
        ];

        foreach ($types as [$code, $name, $desc]) {
            $exists = $this->db->table('wims_rack_types')
                ->where('company_id', 0)
                ->where('code', $code)
                ->countAllResults();

            if ($exists === 0) {
                $this->db->table('wims_rack_types')->insert([
                    'company_id'  => 0,
                    'code'        => $code,
                    'name'        => $name,
                    'description' => $desc,
                    'status'      => WimsStatus::ACTIVE,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]);
            }
        }
    }
}

