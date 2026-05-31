<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class DuctTypesAddIconSvg extends Migration
{
    public function up(): void
    {
        if ($this->db->fieldExists('icon_svg', 'duct_types')) {
            return;
        }

        $this->forge->addColumn('duct_types', [
            'icon_svg' => [
                'type'       => 'VARCHAR',
                'constraint' => 512,
                'null'       => true,
            ],
        ]);
    }

    public function down(): void
    {
        if ($this->db->fieldExists('icon_svg', 'duct_types')) {
            $this->forge->dropColumn('duct_types', 'icon_svg');
        }
    }
}
