<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class SpaceReservationModel extends Model
{
    protected $table         = 'wims_space_reservations';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'company_id', 'client_id', 'warehouse_id', 'allocation_id',
        'position_id', 'area_sqm', 'pallets_qty', 'volume_cbm',
        'weight_kg', 'reserved_from', 'reserved_to', 'reference_no',
        'status', 'created_by', 'created_at', 'updated_at',
    ];
}

