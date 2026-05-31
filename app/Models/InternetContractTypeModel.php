<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class InternetContractTypeModel extends Model
{
    protected $table            = 'internet_contract_types';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['name', 'active'];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;
    protected $useTimestamps      = true;
}
