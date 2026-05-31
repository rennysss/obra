<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class ProjectUserModel extends Model
{
    protected $table            = 'project_users';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $allowedFields    = [
        'project_id',
        'user_id',
    ];
    protected $returnType = 'array';

    public function assign(int $projectId, int $userId): void
    {
        if ($this->where('project_id', $projectId)->where('user_id', $userId)->first()) {
            return;
        }

        $this->insert([
            'project_id' => $projectId,
            'user_id'    => $userId,
        ]);
    }

    public function remove(int $projectId, int $userId): void
    {
        $this->where('project_id', $projectId)->where('user_id', $userId)->delete();
    }

    /**
     * @return list<int>
     */
    public function userIdsForProject(int $projectId): array
    {
        $rows = $this->select('user_id')->where('project_id', $projectId)->findAll();

        return array_map(static fn (array $r): int => (int) $r['user_id'], $rows);
    }
}
