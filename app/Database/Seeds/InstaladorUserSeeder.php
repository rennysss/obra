<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Usuario de prueba con rol instalador (correo: instalador@obra.local, contraseña: Instalador2026!).
 * Asignar proyectos en projects/{id}/colaboradores.
 */
class InstaladorUserSeeder extends Seeder
{
    public function run(): void
    {
        $db = $this->db;

        if ($db->table('users')->where('email', 'instalador@obra.local')->countAllResults() > 0) {
            return;
        }

        $db->table('users')->insert([
            'username'   => 'instalador',
            'email'      => 'instalador@obra.local',
            'password'   => password_hash('Instalador2026!', PASSWORD_DEFAULT),
            'name'       => 'Instalador',
            'role'       => 'instalador',
            'active'     => 1,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }
}
