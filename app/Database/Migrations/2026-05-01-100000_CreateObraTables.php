<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateObraTables extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'email'      => ['type' => 'VARCHAR', 'constraint' => 191],
            'password'   => ['type' => 'VARCHAR', 'constraint' => 255],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 120],
            'role'       => ['type' => 'VARCHAR', 'constraint' => 32, 'default' => 'colaborador'],
            'active'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('email');
        $this->forge->createTable('users');

        $this->forge->addField([
            'id'                      => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'name'                    => ['type' => 'VARCHAR', 'constraint' => 191],
            'description'             => ['type' => 'TEXT', 'null' => true],
            'floorplan_file'          => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'scale_meters_per_pixel'  => ['type' => 'DECIMAL', 'constraint' => '14,8', 'null' => true],
            'created_at'              => ['type' => 'DATETIME', 'null' => true],
            'updated_at'              => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('projects');

        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'project_id' => ['type' => 'INT', 'unsigned' => true],
            'user_id'    => ['type' => 'INT', 'unsigned' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['project_id', 'user_id'], 'uniq_project_user');
        $this->forge->addForeignKey('project_id', 'projects', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('project_users');

        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'project_id' => ['type' => 'INT', 'unsigned' => true],
            'item_type'  => ['type' => 'VARCHAR', 'constraint' => 64],
            'label'      => ['type' => 'VARCHAR', 'constraint' => 191, 'default' => ''],
            'pos_x'      => ['type' => 'DOUBLE', 'null' => false],
            'pos_y'      => ['type' => 'DOUBLE', 'null' => false],
            'rotation'   => ['type' => 'DOUBLE', 'default' => 0],
            'meta'       => ['type' => 'JSON', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('project_id', 'projects', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('plan_placements');

        $this->forge->addField([
            'id'               => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'project_id'       => ['type' => 'INT', 'unsigned' => true],
            'kind'             => ['type' => 'VARCHAR', 'constraint' => 32],
            'name'             => ['type' => 'VARCHAR', 'constraint' => 191],
            'color_hex'        => ['type' => 'CHAR', 'constraint' => 7, 'default' => '#3B82F6'],
            'progress_percent' => ['type' => 'TINYINT', 'unsigned' => true, 'default' => 0],
            'points_json'      => ['type' => 'JSON', 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('project_id', 'projects', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('trace_runs');

        $this->forge->addField([
            'id'          => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'project_id'  => ['type' => 'INT', 'unsigned' => true],
            'device_type' => ['type' => 'VARCHAR', 'constraint' => 32],
            'u_position'  => ['type' => 'SMALLINT', 'unsigned' => true, 'null' => true],
            'label'       => ['type' => 'VARCHAR', 'constraint' => 191, 'default' => ''],
            'notes'       => ['type' => 'TEXT', 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('project_id', 'projects', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('rack_items');
    }

    public function down(): void
    {
        $this->forge->dropTable('rack_items', true);
        $this->forge->dropTable('trace_runs', true);
        $this->forge->dropTable('plan_placements', true);
        $this->forge->dropTable('project_users', true);
        $this->forge->dropTable('projects', true);
        $this->forge->dropTable('users', true);
    }
}
