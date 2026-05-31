<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class RackTypeModel extends Model
{
    protected $table            = 'rack_types';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'name',
        'icon_bootstrap',
        'icon_svg',
        'unit_count',
        'active',
    ];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;
    protected $useTimestamps      = true;

    protected array $casts = [
        'unit_count' => 'integer',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function forSelectActive(): array
    {
        return $this->where('active', 1)
            ->orderBy('name', 'ASC')
            ->findAll();
    }
}
