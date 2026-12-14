<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class LayoutVersionModel extends Model
{
    protected $table         = 'wims_layout_versions';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'warehouse_id', 'version_number', 'status', 'author_id', 'reason', 'published_by', 'published_at', 'created_at', 'updated_at'];
}

