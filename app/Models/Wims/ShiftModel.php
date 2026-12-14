<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class ShiftModel extends Model
{
    protected $table         = 'wims_shifts';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'company_id', 'warehouse_id', 'code', 'name', 'start_time', 'end_time',
        'grace_minutes', 'standard_hours', 'weekly_off_day', 'status', 'created_at',
    ];
}
