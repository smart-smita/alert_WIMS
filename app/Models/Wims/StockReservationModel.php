<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class StockReservationModel extends Model
{
    protected $table         = 'wims_stock_reservations';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'warehouse_id', 'client_id', 'position_id', 'product_id', 'batch_id', 'qty', 'reference_type', 'reference_id', 'status', 'created_by', 'created_at', 'updated_at'];
}

