<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateArchitectsAndSiteManagers extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 191],
            'active'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('architects');

        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 191],
            'active'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('site_managers');

        $this->forge->addColumn('projects', [
            'architect_id' => [
                'type'       => 'INT',
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'architect_name',
            ],
            'site_manager_id' => [
                'type'       => 'INT',
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'site_manager_name',
            ],
        ]);

        $this->forge->addForeignKey('architect_id', 'architects', 'id', 'CASCADE', 'SET NULL', 'fk_projects_architect');
        $this->forge->addForeignKey('site_manager_id', 'site_managers', 'id', 'CASCADE', 'SET NULL', 'fk_projects_site_manager');
    }

    public function down(): void
    {
        $this->forge->dropForeignKey('projects', 'fk_projects_site_manager');
        $this->forge->dropForeignKey('projects', 'fk_projects_architect');
        $this->forge->dropColumn('projects', ['architect_id', 'site_manager_id']);
        $this->forge->dropTable('site_managers', true);
        $this->forge->dropTable('architects', true);
    }
}
