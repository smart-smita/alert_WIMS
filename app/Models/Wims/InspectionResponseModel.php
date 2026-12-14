<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class InspectionResponseModel extends Model
{
    protected $table         = 'wims_inspection_responses';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'company_id', 'inspection_id', 'question_id', 'answer_value',
        'is_finding', 'severity', 'notes', 'photo_file_id', 'photo_path', 'created_at',
    ];
}
