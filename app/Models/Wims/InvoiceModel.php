<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class InvoiceModel extends Model
{
    protected $table         = 'wims_invoices';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'company_id', 'warehouse_id', 'client_id', 'invoice_no', 'period_start', 'period_end',
        'subtotal', 'tax_total', 'grand_total', 'paid_amount', 'balance_due', 'status',
        'created_by', 'reviewed_by', 'approved_by', 'issued_at', 'created_at', 'updated_at',
    ];
}
