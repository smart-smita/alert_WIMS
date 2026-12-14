<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class ProductBatchModel extends Model
{
    protected $table         = 'wims_product_batches';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'product_id', 'batch_no', 'mfg_date', 'expiry_date', 'status', 'last_notified_colour', 'quarantined_at', 'created_at', 'updated_at'];
}

