<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class WarehouseDocumentModel extends Model
{
    protected $table         = 'wims_warehouse_documents';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'warehouse_id', 'file_id', 'doc_type', 'title', 'notes', 'uploaded_by', 'created_at'];
}

