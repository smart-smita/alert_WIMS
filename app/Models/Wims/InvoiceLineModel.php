<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class InvoiceLineModel extends Model
{
    protected $table         = 'wims_invoice_lines';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'invoice_id', 'line_type', 'description', 'basis', 'qty', 'unit_rate', 'amount', 'tax_rate', 'tax_amount', 'line_total', 'created_at'];
}
