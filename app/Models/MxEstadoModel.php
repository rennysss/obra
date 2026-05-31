<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class MxEstadoModel extends Model
{
    protected $table            = 'mx_estados';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'name',
        'sort_order',
    ];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;
    protected $useTimestamps      = false;

    /**
     * @return list<array<string, mixed>>
     */
    public function forSelect(): array
    {
        return $this->orderBy('sort_order', 'ASC')
            ->orderBy('name', 'ASC')
            ->findAll();
    }
}
