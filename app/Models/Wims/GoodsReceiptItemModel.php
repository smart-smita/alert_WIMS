<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class GoodsReceiptItemModel extends Model
{
    protected $table         = 'wims_goods_receipt_items';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'warehouse_id', 'goods_receipt_id', 'product_id', 'expected_qty', 'received_qty', 'accepted_qty', 'rejected_qty', 'batch_no', 'mfg_date', 'expiry_date', 'batch_id', 'inspection_status', 'inspection_notes', 'created_at', 'updated_at'];
}

