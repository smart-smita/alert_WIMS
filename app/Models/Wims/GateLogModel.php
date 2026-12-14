<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class GateLogModel extends Model
{
    protected $table         = 'wims_gate_logs';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'warehouse_id', 'expected_receipt_id', 'asn_id', 'direction', 'vehicle_no', 'driver_name', 'driver_phone', 'dock_door', 'gate_in_at', 'gate_out_at', 'logged_by', 'created_at'];
}

