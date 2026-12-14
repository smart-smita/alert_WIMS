<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class ExpectedReceiptModel extends Model
{
    protected $table         = 'wims_expected_receipts';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'warehouse_id', 'client_id', 'receipt_no', 'supplier_name', 'expected_date', 'status', 'created_by', 'created_at', 'updated_at'];
}

