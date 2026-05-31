<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class TraceRunModel extends Model
{
    protected $table            = 'trace_runs';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'project_id',
        'kind',
        'name',
        'color_hex',
        'progress_percent',
        'points_json',
    ];

    protected array $casts = [
        'project_id'       => 'integer',
        'progress_percent' => 'integer',
        'points_json'      => 'json-array',
    ];
}
