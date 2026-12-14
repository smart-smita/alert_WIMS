<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class LabelTemplateModel extends Model
{
    protected $table         = 'wims_label_templates';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'company_id', 'code', 'name', 'target_type', 'barcode_format',
        'width_mm', 'height_mm', 'template_body', 'is_default',
        'status', 'created_at', 'updated_at',
    ];
}
