<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class RackModel extends Model
{
    protected $table         = 'wims_racks';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'company_id', 'warehouse_id', 'zone_id', 'aisle_id', 'rack_row_id', 'rack_type_id',
        'aisle_code', 'rack_row', 'rack_code', 'qr_token', 'rack_name', 'rack_type',
        'bays_count', 'levels_count', 'positions_per_bay', 'max_load_kg',
        'pos_x', 'pos_y', 'width_px', 'height_px', 'orientation',
        'last_inspection_date', 'next_inspection_date', 'inspection_status',
        'safety_status', 'status', 'created_at', 'updated_at',
    ];
}

