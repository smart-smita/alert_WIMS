<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class PaymentModel extends Model
{
    protected $table         = 'wims_payments';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'client_id', 'invoice_id', 'payment_no', 'payment_date', 'amount', 'method', 'reference_no', 'notes', 'recorded_by', 'created_at'];
}
