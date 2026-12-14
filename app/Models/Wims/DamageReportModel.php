<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class DamageReportModel extends Model
{
    protected $table         = 'wims_damage_reports';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'company_id', 'warehouse_id', 'rack_id', 'bay_id', 'level_id',
        'position_id', 'category', 'description', 'severity',
        'photo_paths_json', 'responsible_person_id', 'notified_at',
        'reported_by', 'status', 'created_at', 'updated_at',
    ];
}
