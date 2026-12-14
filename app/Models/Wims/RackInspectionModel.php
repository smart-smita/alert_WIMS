<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class RackInspectionModel extends Model
{
    protected $table         = 'wims_rack_inspections';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'company_id', 'warehouse_id', 'rack_id', 'position_id', 'template_id',
        'inspection_date', 'scheduled_date', 'due_date', 'assigned_to',
        'inspector_id', 'inspector_name', 'severity', 'finding_title',
        'finding_details', 'action_taken', 'photo_path', 'inspection_status',
        'blocks_location', 'client_submission_id', 'sync_status',
        'completed_at', 'cleared_by', 'cleared_at', 'created_at', 'updated_at',
    ];
}
