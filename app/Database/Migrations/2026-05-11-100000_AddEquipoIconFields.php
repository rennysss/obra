<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddEquipoIconFields extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('equipos', [
            'icon_bootstrap' => [
                'type'       => 'VARCHAR',
                'constraint' => 191,
                'null'       => true,
                'after'      => 'name',
            ],
            'icon_svg' => [
                'type' => 'MEDIUMTEXT',
                'null' => true,
                'after' => 'icon_bootstrap',
            ],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropColumn('equipos', ['icon_bootstrap', 'icon_svg']);
    }
}
