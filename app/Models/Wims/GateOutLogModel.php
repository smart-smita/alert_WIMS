<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class GateOutLogModel extends Model
{
    protected $table         = 'wims_gate_out_logs';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'warehouse_id', 'dispatch_order_id', 'vehicle_load_id', 'vehicle_no', 'gate_pass_no', 'dispatched_by', 'gate_out_at', 'created_at'];
}
