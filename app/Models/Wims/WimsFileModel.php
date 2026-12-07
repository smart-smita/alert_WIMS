<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class WimsFileModel extends Model
{
    protected $table         = 'wims_files';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'disk_path', 'original_name', 'mime_type', 'size_bytes', 'uploaded_by', 'created_at'];
}

