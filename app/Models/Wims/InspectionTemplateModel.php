<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class InspectionTemplateModel extends Model
{
    protected $table         = 'wims_inspection_templates';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'code', 'name', 'frequency_days', 'description', 'is_active', 'created_at', 'updated_at'];
}
