<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class RateCardLineModel extends Model
{
    protected $table         = 'wims_rate_card_lines';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'rate_card_id', 'charge_type', 'basis', 'rate_amount', 'minimum_charge', 'description', 'created_at'];
}
