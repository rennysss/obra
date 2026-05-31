<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddEquipoIsInstalacion extends Migration
{
    public function up(): void
    {
        if (! $this->db->tableExists('equipos')) {
            return;
        }
        if ($this->db->fieldExists('is_instalacion', 'equipos')) {
            return;
        }
        $this->forge->addColumn('equipos', [
            'is_instalacion' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'unsigned'   => true,
                'default'    => 0,
                'after'      => 'is_repetidor',
            ],
        ]);
    }

    public function down(): void
    {
        if (! $this->db->tableExists('equipos') || ! $this->db->fieldExists('is_instalacion', 'equipos')) {
            return;
        }
        $this->forge->dropColumn('equipos', 'is_instalacion');
    }
}
