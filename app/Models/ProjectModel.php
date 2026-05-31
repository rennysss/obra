<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class ProjectModel extends Model
{
    public const STATUS_PLANIFICACION = 'planificacion';
    public const STATUS_EJECUCION     = 'ejecucion';
    public const STATUS_PAUSADO       = 'pausado';
    public const STATUS_TERMINADO   = 'terminado';

    /** @var array<string, string> */
    public const STATUS_LABELS = [
        self::STATUS_PLANIFICACION => 'Planificación',
        self::STATUS_EJECUCION     => 'En ejecución',
        self::STATUS_PAUSADO       => 'Pausado',
        self::STATUS_TERMINADO     => 'Terminado',
    ];

    /** @var array<int, string> */
    public const ENERGIA_REGULADA_LABELS = [
        1 => '1 FASE',
        2 => '2 FASE',
        3 => '3 FASE',
    ];

    protected $table            = 'projects';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'name',
        'marca_id',
        'city',
        'state',
        'architect_id',
        'architect_name',
        'site_manager_id',
        'site_manager_name',
        'start_date',
        'end_date',
        'description',
        'floorplan_file',
        'scale_meters_per_pixel',
        'floorplan_height_m',
        'floorplan_width_m',
        'cableado_done_pos',
        'cableado_done_wifi',
        'cableado_done_cctv',
        'status',
        'progress_percent',
        'rack_type_id',
        'energia_regulada',
        'internet_contrato',
        'internet_contract_type_id',
        'internet_fecha_corte',
        'internet_ssid',
        'internet_clave',
        'internet_ip',
        'internet_submascara',
        'internet_gateway',
    ];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;

    protected $useTimestamps = true;

    protected array $casts = [
        'rack_type_id'               => '?integer',
        'energia_regulada'           => '?integer',
        'internet_contract_type_id' => '?integer',
    ];

    /**
     * Proyectos visibles para el usuario (admin: todos; colaborador: asignados).
     *
     * @return list<array<string, mixed>>
     */
    public function forUser(int $userId, string $role): array
    {
        if ($role === 'admin') {
            return $this->orderBy('name', 'ASC')->findAll();
        }

        if ($role === 'visor') {
            return $this->orderBy('state', 'ASC')->orderBy('city', 'ASC')->orderBy('name', 'ASC')->findAll();
        }

        return $this->select('projects.*')
            ->join('project_users', 'project_users.project_id = projects.id')
            ->where('project_users.user_id', $userId)
            ->orderBy('projects.name', 'ASC')
            ->findAll();
    }

    /**
     * Proyectos en ejecución visibles para el usuario (para dashboard / gráficas).
     *
     * @return list<array<string, mixed>>
     */
    public function inExecutionForUser(int $userId, string $role): array
    {
        if ($role === 'admin' || $role === 'visor') {
            return $this->where('status', self::STATUS_EJECUCION)
                ->orderBy('name', 'ASC')
                ->findAll();
        }

        return $this->select('projects.*')
            ->join('project_users', 'project_users.project_id = projects.id')
            ->where('project_users.user_id', $userId)
            ->where('projects.status', self::STATUS_EJECUCION)
            ->orderBy('projects.name', 'ASC')
            ->findAll();
    }

    /**
     * Conteo por estado para gráficas (todos los proyectos visibles al usuario).
     *
     * @return array<string, int>
     */
    public function statusCountsForUser(int $userId, string $role): array
    {
        $keys = array_keys(self::STATUS_LABELS);
        $out   = array_fill_keys($keys, 0);

        $tb = $this->table;

        if ($role === 'admin' || $role === 'visor') {
            $rows = $this->db->table($tb)
                ->select('status, COUNT(id) AS c', false)
                ->groupBy('status')
                ->get()
                ->getResultArray();
        } else {
            $rows = $this->db->table($tb)
                ->select($tb . '.status, COUNT(' . $tb . '.id) AS c', false)
                ->join('project_users', 'project_users.project_id = ' . $tb . '.id')
                ->where('project_users.user_id', $userId)
                ->groupBy($tb . '.status')
                ->get()
                ->getResultArray();
        }

        foreach ($rows as $r) {
            $s = (string) ($r['status'] ?? '');
            if (array_key_exists($s, $out)) {
                $out[$s] = (int) ($r['c'] ?? 0);
            }
        }

        return $out;
    }

    public function userHasAccess(int $projectId, int $userId, string $role): bool
    {
        if ($role === 'admin' || $role === 'visor') {
            return $this->find($projectId) !== null;
        }

        $db = $this->db;

        return $db->table('project_users')
            ->where('project_id', $projectId)
            ->where('user_id', $userId)
            ->countAllResults() > 0;
    }

    /**
     * Agrupa proyectos por entidad federativa y ciudad (vista visor).
     *
     * @param list<array<string, mixed>> $projects
     *
     * @return list<array{state: string, cities: list<array{city: string, projects: list<array<string, mixed>>}>}>
     */
    public static function groupByStateThenCity(array $projects): array
    {
        $bucket = [];
        foreach ($projects as $p) {
            if (! is_array($p)) {
                continue;
            }
            $state = trim((string) ($p['state'] ?? ''));
            if ($state === '') {
                $state = 'Sin estado';
            }
            $city = trim((string) ($p['city'] ?? ''));
            if ($city === '') {
                $city = 'Sin ciudad';
            }
            if (! isset($bucket[$state])) {
                $bucket[$state] = [];
            }
            if (! isset($bucket[$state][$city])) {
                $bucket[$state][$city] = [];
            }
            $bucket[$state][$city][] = $p;
        }

        uksort($bucket, static fn (string $a, string $b): int => strcasecmp($a, $b));

        $out = [];
        foreach ($bucket as $stateName => $citiesMap) {
            uksort($citiesMap, static fn (string $a, string $b): int => strcasecmp($a, $b));
            $cities = [];
            foreach ($citiesMap as $cityName => $plist) {
                usort(
                    $plist,
                    static fn (array $x, array $y): int => strcasecmp((string) ($x['name'] ?? ''), (string) ($y['name'] ?? ''))
                );
                $cities[] = [
                    'city'     => $cityName,
                    'projects' => $plist,
                ];
            }
            $out[] = [
                'state'  => $stateName,
                'cities' => $cities,
            ];
        }

        return $out;
    }
}
