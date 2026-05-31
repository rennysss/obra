<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddFloorplanDimensions extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('projects', [
            'floorplan_height_m' => [
                'type'       => 'DECIMAL',
                'constraint' => '12,4',
                'null'       => true,
                'after'      => 'scale_meters_per_pixel',
            ],
            'floorplan_width_m' => [
                'type'       => 'DECIMAL',
                'constraint' => '12,4',
                'null'       => true,
                'after'      => 'floorplan_height_m',
            ],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropColumn('projects', ['floorplan_height_m', 'floorplan_width_m']);
    }
}
