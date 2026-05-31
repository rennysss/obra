<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddProjectDetails extends Migration
{
    public function up(): void
    {
        $fields = [
            'city'               => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true, 'after' => 'name'],
            'state'              => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true, 'after' => 'city'],
            'architect_name'     => ['type' => 'VARCHAR', 'constraint' => 191, 'null' => true, 'after' => 'state'],
            'site_manager_name' => ['type' => 'VARCHAR', 'constraint' => 191, 'null' => true, 'after' => 'architect_name'],
            'start_date'         => ['type' => 'DATE', 'null' => true, 'after' => 'site_manager_name'],
            'end_date'           => ['type' => 'DATE', 'null' => true, 'after' => 'start_date'],
        ];

        $this->forge->addColumn('projects', $fields);
    }

    public function down(): void
    {
        $this->forge->dropColumn('projects', [
            'city',
            'state',
            'architect_name',
            'site_manager_name',
            'start_date',
            'end_date',
        ]);
    }
}
