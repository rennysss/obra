<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table            = 'users';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'email',
        'password',
        'name',
        'avatar',
        'role',
        'active',
    ];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;

    protected $useTimestamps = true;

    protected array $casts = [
        'active' => 'integer',
    ];

    public function findActiveByEmail(string $email): ?array
    {
        $row = $this->where('email', $email)->where('active', 1)->first();

        return $row ?: null;
    }
}
