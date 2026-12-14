<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class DispatchItemModel extends Model
{
    protected $table         = 'wims_dispatch_items';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'warehouse_id', 'dispatch_order_id', 'product_id', 'requested_qty', 'allocated_qty', 'picked_qty', 'packed_qty', 'dispatched_qty', 'status', 'created_at'];
}
