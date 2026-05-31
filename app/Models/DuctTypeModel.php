<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class DuctTypeModel extends Model
{
    protected $table            = 'duct_types';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['name', 'color', 'active', 'icon_svg'];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;
    protected $useTimestamps      = true;
}
