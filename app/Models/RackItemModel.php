<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class RackItemModel extends Model
{
    protected $table            = 'rack_items';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'project_id',
        'equipo_id',
        'device_type',
        'u_position',
        'u_height',
        'label',
        'notes',
    ];

    protected array $casts = [
        'project_id' => 'integer',
        'equipo_id'    => '?integer',
        'u_position' => '?integer',
        'u_height'   => 'integer',
    ];

    /** @var list<string> */
    public const DEVICE_TYPES = ['router', 'switch', 'nvr', 'ups', 'otro'];
}
