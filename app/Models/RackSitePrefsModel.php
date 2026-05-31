<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class RackSitePrefsModel extends Model
{
    protected $table            = 'rack_site_prefs';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = false;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'id',
        'electric_phases',
        'selected_rack_type_id',
    ];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;
    protected $useTimestamps      = true;

    protected array $casts = [
        'id'                    => 'integer',
        'electric_phases'       => 'integer',
        'selected_rack_type_id' => '?integer',
    ];

    private const ROW_ID = 1;

    /**
     * @return array<string, mixed>|null
     */
    public function getSingleton(): ?array
    {
        $row = $this->find(self::ROW_ID);

        return $row !== null ? $row : null;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function updateSingleton(array $data): bool
    {
        return $this->update(self::ROW_ID, $data);
    }

    public function ensureSingleton(): void
    {
        if ($this->find(self::ROW_ID) !== null) {
            return;
        }

        $this->insert([
            'id'                    => self::ROW_ID,
            'electric_phases'       => 1,
            'selected_rack_type_id' => null,
        ]);
    }
}
