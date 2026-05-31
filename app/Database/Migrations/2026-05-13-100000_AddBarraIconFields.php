<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddBarraIconFields extends Migration
{
    public function up(): void
    {
        if (! $this->db->tableExists('barras')) {
            return;
        }

        if (! $this->db->fieldExists('icon_bootstrap', 'barras')) {
            $this->forge->addColumn('barras', [
                'icon_bootstrap' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 191,
                    'null'       => true,
                    'after'      => 'name',
                ],
            ]);
        }

        if (! $this->db->fieldExists('icon_svg', 'barras')) {
            $this->forge->addColumn('barras', [
                'icon_svg' => [
                    'type'    => 'MEDIUMTEXT',
                    'null'    => true,
                    'after'   => 'icon_bootstrap',
                ],
            ]);
        }
    }

    public function down(): void
    {
        if (! $this->db->tableExists('barras')) {
            return;
        }

        if ($this->db->fieldExists('icon_svg', 'barras')) {
            $this->forge->dropColumn('barras', 'icon_svg');
        }

        if ($this->db->fieldExists('icon_bootstrap', 'barras')) {
            $this->forge->dropColumn('barras', 'icon_bootstrap');
        }
    }
}
