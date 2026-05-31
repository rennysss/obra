<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class BarraModel extends Model
{
    protected $table            = 'barras';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['name', 'color', 'icon_bootstrap', 'icon_svg', 'active'];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;
    protected $useTimestamps      = true;
}
