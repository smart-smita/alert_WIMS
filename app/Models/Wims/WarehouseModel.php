<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class WarehouseModel extends Model
{
    protected $table         = 'wims_warehouses';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'company_id', 'category_id', 'warehouse_code', 'warehouse_name',
        'ownership_type', 'address', 'gps_lat', 'gps_lng', 'manager_name',
        'contact_phone', 'contact_email', 'operating_hours',
        'total_capacity_pallets', 'status', 'created_by', 'created_at', 'updated_at',
    ];
}

