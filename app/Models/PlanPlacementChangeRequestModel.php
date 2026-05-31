<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class PlanPlacementChangeRequestModel extends Model
{
    public const STATUS_PENDING  = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    protected $table            = 'plan_placement_change_requests';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'project_id',
        'placement_id',
        'requester_id',
        'old_pos_x',
        'old_pos_y',
        'new_pos_x',
        'new_pos_y',
        'note',
        'status',
        'reviewer_id',
        'reviewed_at',
    ];

    protected array $casts = [
        'project_id'   => 'integer',
        'placement_id' => 'integer',
        'requester_id' => 'integer',
        'reviewer_id'  => '?integer',
        'old_pos_x'    => 'float',
        'old_pos_y'    => 'float',
        'new_pos_x'    => 'float',
        'new_pos_y'    => 'float',
    ];

    /** Tipos de colocación que el instalador puede solicitar mover en el plano. */
    public static function movableItemTypes(): array
    {
        return ['equipo', 'repetidor', 'equipo_instalacion'];
    }

    public function hasPendingForPlacement(int $placementId): bool
    {
        return $this->where('placement_id', $placementId)
            ->where('status', self::STATUS_PENDING)
            ->countAllResults() > 0;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function pendingWithDetails(int $limit = 50): array
    {
        return $this->select(
            'plan_placement_change_requests.*, projects.name AS project_name, plan_placements.label AS placement_label, users.name AS requester_name',
        )
            ->join('projects', 'projects.id = plan_placement_change_requests.project_id')
            ->join('plan_placements', 'plan_placements.id = plan_placement_change_requests.placement_id')
            ->join('users', 'users.id = plan_placement_change_requests.requester_id')
            ->where('plan_placement_change_requests.status', self::STATUS_PENDING)
            ->orderBy('plan_placement_change_requests.created_at', 'DESC')
            ->findAll($limit);
    }
}
