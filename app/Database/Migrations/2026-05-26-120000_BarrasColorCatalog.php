<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class BarrasColorCatalog extends Migration
{
    public function up(): void
    {
        if (! $this->db->tableExists('barras')) {
            return;
        }

        if ($this->db->fieldExists('color', 'barras')) {
            return;
        }

        $this->forge->addColumn('barras', [
            'color' => [
                'type'       => 'VARCHAR',
                'constraint' => 7,
                'default'    => '#475569',
                'null'       => false,
                'after'      => 'name',
                'comment'    => 'Hex #RRGGBB',
            ],
        ]);
    }

    public function down(): void
    {
        if (! $this->db->tableExists('barras') || ! $this->db->fieldExists('color', 'barras')) {
            return;
        }

        $this->forge->dropColumn('barras', 'color');
    }
}
