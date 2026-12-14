<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class InspectionQuestionModel extends Model
{
    protected $table         = 'wims_inspection_questions';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'company_id', 'template_id', 'question_order', 'question_text',
        'response_type', 'default_severity', 'requires_photo_on_fail', 'is_required', 'created_at',
    ];
}
