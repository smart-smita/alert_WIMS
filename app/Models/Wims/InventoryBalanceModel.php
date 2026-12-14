<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class InventoryBalanceModel extends Model
{
    protected $table         = 'wims_inventory_balances';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'warehouse_id', 'client_id', 'position_id', 'product_id', 'batch_id', 'hu_id', 'status', 'qty_on_hand', 'qty_reserved', 'updated_at'];
}

