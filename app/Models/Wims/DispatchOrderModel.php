<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class DispatchOrderModel extends Model
{
    protected $table         = 'wims_dispatch_orders';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'warehouse_id', 'client_id', 'order_no', 'customer_name', 'destination_address', 'status', 'created_by', 'created_at', 'updated_at'];
}
