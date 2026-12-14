<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class HandlingUnitModel extends Model
{
    protected $table         = 'wims_handling_units';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'company_id', 'warehouse_id', 'hu_type_id', 'hu_no', 'sscc',
        'parent_hu_id', 'current_position_id', 'client_id', 'status',
        'gross_weight', 'tare_weight', 'net_weight', 'volume_cbm',
        'barcode_value', 'qr_value', 'notes', 'created_by',
        'created_at', 'updated_at',
    ];
}
