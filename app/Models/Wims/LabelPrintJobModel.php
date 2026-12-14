<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class LabelPrintJobModel extends Model
{
    protected $table         = 'wims_label_print_jobs';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'company_id', 'warehouse_id', 'template_id', 'handling_unit_id',
        'barcode_format', 'barcode_value', 'copies', 'rendered_svg',
        'status', 'printed_by', 'printed_at', 'created_at',
    ];
}
