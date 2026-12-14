<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class ClientContractModel extends Model
{
    protected $table         = 'wims_client_contracts';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'client_id', 'warehouse_id', 'contract_no', 'start_date', 'end_date', 'billing_currency', 'notes', 'status', 'created_at', 'updated_at'];
}

