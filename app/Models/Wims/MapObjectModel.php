<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class MapObjectModel extends Model
{
    protected $table         = 'wims_map_objects';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'company_id', 'warehouse_id', 'layout_version_id', 'object_type',
        'ref_table', 'ref_id', 'label', 'x', 'y', 'z', 'width', 'height',
        'depth', 'rotation', 'visible', 'created_at', 'updated_at',
    ];
}

