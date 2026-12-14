<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class ProductHandlingRuleModel extends Model
{
    protected $table         = 'wims_product_handling_rules';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'company_id', 'product_id', 'is_perishable', 'is_fragile', 'is_glass',
        'shock_sensitive', 'moisture_sensitive', 'temp_sensitive', 'temp_min_c',
        'temp_max_c', 'keep_upright', 'do_not_stack', 'max_stack_qty',
        'is_hazardous', 'is_high_value', 'is_serialised', 'is_batch_controlled',
        'pick_rule', 'min_shelf_life_days', 'updated_at',
    ];
}

