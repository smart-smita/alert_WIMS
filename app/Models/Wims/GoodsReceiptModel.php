<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class GoodsReceiptModel extends Model
{
    protected $table         = 'wims_goods_receipts';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'warehouse_id', 'client_id', 'expected_receipt_id', 'gate_log_id', 'grn_no', 'status', 'received_by', 'created_at', 'updated_at'];
}

