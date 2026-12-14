<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class PickListModel extends Model
{
    protected $table         = 'wims_pick_lists';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'warehouse_id', 'dispatch_order_id', 'pick_list_no', 'staging_position_id', 'status', 'assigned_to', 'created_at', 'updated_at'];
}
