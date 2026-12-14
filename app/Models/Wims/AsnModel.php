<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class AsnModel extends Model
{
    protected $table         = 'wims_asn';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'warehouse_id', 'expected_receipt_id', 'asn_no', 'carrier_name', 'vehicle_no', 'eta_at', 'status', 'created_at', 'updated_at'];
}

