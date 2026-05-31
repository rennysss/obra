<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class PlanPlacementModel extends Model
{
    protected $table            = 'plan_placements';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'project_id',
        'item_type',
        'label',
        'pos_x',
        'pos_y',
        'rotation',
        'meta',
    ];

    protected array $casts = [
        'project_id' => 'integer',
        'pos_x'      => 'float',
        'pos_y'      => 'float',
        'rotation'   => 'float',
        // Nullable: filas antiguas o payload sin meta; si no es nullable, findAll()/insert con null lanzan excepción.
        'meta'       => '?json[array]',
    ];
}
