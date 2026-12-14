<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class StockTransactionModel extends Model
{
    protected $table         = 'wims_stock_transactions';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'company_id', 'warehouse_id', 'idempotency_key', 'txn_type', 'reverses_txn_id',
        'client_id', 'product_id', 'batch_id', 'hu_id', 'from_position_id',
        'to_position_id', 'qty', 'status_before', 'status_after', 'reference_no',
        'reason', 'user_id', 'created_at',
    ];
}

