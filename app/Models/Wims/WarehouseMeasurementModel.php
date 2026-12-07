<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class WarehouseMeasurementModel extends Model
{
    protected $table         = 'wims_warehouse_measurements';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'company_id', 'warehouse_id', 'length_val', 'width_val', 'height_val',
        'length_unit', 'total_floor_area', 'usable_storage_area', 'non_storage_area',
        'area_unit', 'storage_volume', 'volume_unit', 'updated_by', 'updated_at',
    ];
}

