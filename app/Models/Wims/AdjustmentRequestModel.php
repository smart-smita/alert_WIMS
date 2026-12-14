<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class AdjustmentRequestModel extends Model
{
    protected $table         = 'wims_adjustment_requests';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'warehouse_id', 'client_id', 'position_id', 'product_id', 'batch_id', 'reason_id', 'qty_delta', 'reason_notes', 'requested_by', 'approved_by', 'status', 'txn_id', 'approved_at', 'created_at', 'updated_at'];
}

