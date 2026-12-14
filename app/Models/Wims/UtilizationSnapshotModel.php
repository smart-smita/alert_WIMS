<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class UtilizationSnapshotModel extends Model
{
    protected $table         = 'wims_utilization_snapshots';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'warehouse_id', 'client_id', 'snapshot_date', 'area_sq_ft', 'area_sq_m', 'pallets_used', 'positions_used', 'volume_cbm', 'created_at'];
}
