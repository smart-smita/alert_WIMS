<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class VehicleLoadModel extends Model
{
    protected $table         = 'wims_vehicle_loads';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'warehouse_id', 'dispatch_order_id', 'vehicle_no', 'driver_name', 'dock_door', 'status', 'loaded_by', 'loaded_at', 'created_at'];
}
