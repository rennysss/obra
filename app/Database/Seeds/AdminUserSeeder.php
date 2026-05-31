<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Crea el usuario administrador si no existe (idempotente).
 * Ejecutar: php spark db:seed AdminUserSeeder
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $db = $this->db;

        if ($db->table('users')->where('email', 'admin@obra.local')->countAllResults() > 0) {
            return;
        }

        $db->table('users')->insert([
            'username'   => 'admin',
            'email'      => 'admin@obra.local',
            'password'   => password_hash('admin123', PASSWORD_DEFAULT),
            'name'       => 'Administrador',
            'role'       => 'admin',
            'active'     => 1,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }
}
