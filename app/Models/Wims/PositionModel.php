<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class PositionModel extends Model
{
    protected $table         = 'wims_positions';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'company_id', 'warehouse_id', 'zone_id', 'aisle_id', 'rack_row_id',
        'rack_id', 'bay_id', 'level_id', 'bay_no', 'level_no', 'position_no',
        'location_code', 'length_cm', 'width_cm', 'height_cm', 'max_weight_kg',
        'max_volume_cbm', 'max_qty', 'storage_type', 'temp_min_c', 'temp_max_c',
        'humidity_min_pct', 'humidity_max_pct', 'allowed_categories',
        'client_restriction_id', 'occupancy_status', 'position_status',
        'barcode_value', 'qr_value', 'qr_token', 'block_reason', 'status', 'created_at',
    ];
}

