<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class ServiceTransactionModel extends Model
{
    protected $table         = 'wims_service_transactions';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'warehouse_id', 'client_id', 'service_date', 'charge_type', 'basis', 'description', 'qty', 'unit_rate', 'amount', 'reference_type', 'reference_id', 'invoice_id', 'status', 'created_at'];
}
