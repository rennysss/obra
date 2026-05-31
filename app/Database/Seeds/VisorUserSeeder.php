<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Crea usuario visor (solo lectura) si no existe.
 * Ejecutar: php spark db:seed VisorUserSeeder
 */
class VisorUserSeeder extends Seeder
{
    public function run(): void
    {
        $db = $this->db;

        if ($db->table('users')->where('email', 'visor@obra.local')->countAllResults() > 0) {
            return;
        }

        $db->table('users')->insert([
            'username'   => 'visor',
            'email'      => 'visor@obra.local',
            'password'   => password_hash('visor123', PASSWORD_DEFAULT),
            'name'       => 'Usuario visor',
            'role'       => 'visor',
            'active'     => 1,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }
}
