<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class RateCardModel extends Model
{
    protected $table         = 'wims_rate_cards';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'client_id', 'code', 'name', 'currency', 'valid_from', 'valid_to', 'is_active', 'created_at', 'updated_at'];
}
