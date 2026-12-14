<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class WimsClientModel extends Model
{
    protected $table         = 'wims_clients';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'code', 'name', 'contact_name', 'contact_email', 'contact_phone', 'billing_address', 'status', 'created_at', 'updated_at'];
}

