<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class TaxModel extends Model
{
    protected $table         = 'wims_taxes';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'code', 'name', 'rate_percent', 'is_compound', 'is_active', 'created_at'];
}
