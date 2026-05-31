<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddEquipoIsRepetidor extends Migration
{
    public function up(): void
    {
        if (! $this->db->tableExists('equipos')) {
            return;
        }
        if ($this->db->fieldExists('is_repetidor', 'equipos')) {
            return;
        }
        $this->forge->addColumn('equipos', [
            'is_repetidor' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'unsigned'   => true,
                'default'    => 0,
                'after'      => 'active',
            ],
        ]);
    }

    public function down(): void
    {
        if (! $this->db->tableExists('equipos') || ! $this->db->fieldExists('is_repetidor', 'equipos')) {
            return;
        }
        $this->forge->dropColumn('equipos', 'is_repetidor');
    }
}
