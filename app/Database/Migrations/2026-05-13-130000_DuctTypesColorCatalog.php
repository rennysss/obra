<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class DuctTypesColorCatalog extends Migration
{
    public function up(): void
    {
        if (! $this->db->tableExists('duct_types')) {
            return;
        }

        if ($this->db->fieldExists('color', 'duct_types')) {
            return;
        }

        $this->forge->addColumn('duct_types', [
            'color' => [
                'type'       => 'VARCHAR',
                'constraint' => 7,
                'default'    => '#F97316',
                'null'       => false,
                'after'      => 'name',
                'comment'    => 'Hex #RRGGBB',
            ],
        ]);
    }

    public function down(): void
    {
        if (! $this->db->tableExists('duct_types') || ! $this->db->fieldExists('color', 'duct_types')) {
            return;
        }

        $this->forge->dropColumn('duct_types', 'color');
    }
}
