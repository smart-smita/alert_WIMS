<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class SettingModel extends Model
{
    protected $table         = 'wims_settings';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'setting_key', 'setting_value', 'updated_at'];
}

