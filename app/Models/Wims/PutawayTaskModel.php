<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class PutawayTaskModel extends Model
{
    protected $table         = 'wims_putaway_tasks';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'warehouse_id', 'goods_receipt_item_id', 'client_id', 'product_id', 'batch_id', 'qty', 'stock_status', 'recommended_position_id', 'actual_position_id', 'override_reason', 'status', 'confirmed_by', 'confirmed_at', 'txn_id', 'created_at'];
}

