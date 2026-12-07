<?php

declare(strict_types=1);

namespace App\Models\Wims;

use CodeIgniter\Model;

class NumberSequenceModel extends Model
{
    protected $table         = 'wims_number_sequences';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['company_id', 'seq_key', 'prefix', 'current_value', 'pad_length', 'updated_at'];
}

