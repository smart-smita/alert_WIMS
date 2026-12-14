<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class SerialNumberModel extends Model
{
    protected $table         = 'wims_serial_numbers';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'product_id', 'batch_id', 'serial_no', 'position_id', 'status', 'created_at', 'updated_at'];
}

