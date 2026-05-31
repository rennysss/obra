<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class ObraSeeder extends Seeder
{
    public function run(): void
    {
        $db = $this->db;

        if ($db->table('users')->where('email', 'admin@obra.local')->countAllResults() === 0) {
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

        if ($db->table('users')->where('email', 'colaborador@obra.local')->countAllResults() === 0) {
            $db->table('users')->insert([
                'username'   => 'colaborador',
                'email'      => 'colaborador@obra.local',
                'password'   => password_hash('colab123', PASSWORD_DEFAULT),
                'name'       => 'Colaborador demo',
                'role'       => 'colaborador',
                'active'     => 1,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }

        if ($db->table('users')->where('email', 'visor@obra.local')->countAllResults() === 0) {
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

        $archId = 0;
        $mgrId  = 0;

        if ($db->tableExists('architects') && $db->tableExists('site_managers')) {
            if ($db->table('architects')->where('name', 'Arq. Demo')->countAllResults() === 0) {
                $db->table('architects')->insert([
                    'name'       => 'Arq. Demo',
                    'active'     => 1,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
            $ar = $db->table('architects')->select('id')->where('name', 'Arq. Demo')->get()->getFirstRow('array');
            $archId = (int) ($ar['id'] ?? 0);

            if ($db->table('site_managers')->where('name', 'Ing. Responsable Demo')->countAllResults() === 0) {
                $db->table('site_managers')->insert([
                    'name'       => 'Ing. Responsable Demo',
                    'active'     => 1,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
            $mr = $db->table('site_managers')->select('id')->where('name', 'Ing. Responsable Demo')->get()->getFirstRow('array');
            $mgrId = (int) ($mr['id'] ?? 0);
        }

        $projectId = 0;
        if ($db->table('projects')->where('name', 'Proyecto demo')->countAllResults() === 0) {
            $row = [
                'name'              => 'Proyecto demo',
                'city'              => 'Guadalajara',
                'state'             => 'Jalisco',
                'architect_name'    => 'Arq. Demo',
                'site_manager_name' => 'Ing. Responsable Demo',
                'start_date'        => date('Y-m-d', strtotime('-30 days')),
                'end_date'          => date('Y-m-d', strtotime('+120 days')),
                'description'       => 'Obra de ejemplo para ductería y cableado.',
                'created_at'        => date('Y-m-d H:i:s'),
                'updated_at'        => date('Y-m-d H:i:s'),
            ];
            if ($archId > 0 && $mgrId > 0) {
                $row['architect_id']      = $archId;
                $row['site_manager_id']   = $mgrId;
            }
            $db->table('projects')->insert($row);
            $projectId = (int) $db->insertID();
            if ($projectId > 0 && $db->fieldExists('status', 'projects')) {
                $db->table('projects')->where('id', $projectId)->update([
                    'status'             => 'ejecucion',
                    'progress_percent'   => 38,
                ]);
            }
        } else {
            $rowP = $db->table('projects')->select('id')->where('name', 'Proyecto demo')->get()->getFirstRow('array');
            $projectId = (int) ($rowP['id'] ?? 0);
        }

        if ($db->table('projects')->where('name', 'Proyecto demo NL')->countAllResults() === 0) {
            $rowNl = [
                'name'              => 'Proyecto demo NL',
                'city'              => 'Monterrey',
                'state'             => 'Nuevo León',
                'architect_name'    => 'Arq. Demo',
                'site_manager_name' => 'Ing. Responsable Demo',
                'start_date'        => date('Y-m-d', strtotime('-10 days')),
                'end_date'          => date('Y-m-d', strtotime('+200 days')),
                'description'       => 'Obra de ejemplo (Nuevo León) para pruebas del visor.',
                'created_at'        => date('Y-m-d H:i:s'),
                'updated_at'        => date('Y-m-d H:i:s'),
            ];
            if ($archId > 0 && $mgrId > 0) {
                $rowNl['architect_id']    = $archId;
                $rowNl['site_manager_id'] = $mgrId;
            }
            $db->table('projects')->insert($rowNl);
            $nlId = (int) $db->insertID();
            if ($nlId > 0 && $db->fieldExists('status', 'projects')) {
                $db->table('projects')->where('id', $nlId)->update([
                    'status'           => 'planificacion',
                    'progress_percent' => 5,
                ]);
            }
        }

        $row = $db->table('users')->select('id')->where('email', 'colaborador@obra.local')->get()->getFirstRow('array');
        $colabId = (int) ($row['id'] ?? 0);

        if ($projectId > 0 && $colabId > 0) {
            $existsPu = $db->table('project_users')
                ->where('project_id', $projectId)
                ->where('user_id', $colabId)
                ->countAllResults() > 0;
            if (! $existsPu) {
                $db->table('project_users')->insert([
                    'project_id' => $projectId,
                    'user_id'    => $colabId,
                ]);
            }
        }
    }
}
