<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddProjectStatusAndProgress extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('projects', [
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 32,
                'default'    => 'ejecucion',
                'null'       => false,
                'after'      => 'name',
            ],
            'progress_percent' => [
                'type'       => 'TINYINT',
                'constraint' => 3,
                'unsigned'   => true,
                'default'    => 0,
                'null'       => false,
                'after'      => 'status',
            ],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropColumn('projects', ['status', 'progress_percent']);
    }
}
