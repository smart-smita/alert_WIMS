<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class PickLineModel extends Model
{
    protected $table         = 'wims_pick_lines';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'warehouse_id', 'pick_list_id', 'dispatch_item_id', 'product_id', 'batch_id', 'from_position_id', 'target_qty', 'picked_qty', 'short_qty', 'status', 'txn_id', 'picked_at'];
}
