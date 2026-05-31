<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class SiteManagerModel extends Model
{
    protected $table            = 'site_managers';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'name',
        'active',
    ];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;
    protected $useTimestamps      = true;

    /**
     * @return list<array<string, mixed>>
     */
    public function forSelect(): array
    {
        return $this->where('active', 1)
            ->orderBy('name', 'ASC')
            ->findAll();
    }

    public function isInUse(int $id): bool
    {
        return model(ProjectModel::class)->where('site_manager_id', $id)->countAllResults() > 0;
    }
}
