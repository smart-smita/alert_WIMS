<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class ProductModel extends Model
{
    protected $table         = 'wims_products';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'company_id', 'client_id', 'category_id', 'sku', 'barcode', 'gtin',
        'product_name', 'uom', 'length_cm', 'width_cm', 'height_cm',
        'weight_kg', 'image_file_id', 'status', 'created_at', 'updated_at',
    ];
}

