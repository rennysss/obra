<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Sustituye `internet_tipo_contrato` (texto fijo) por FK a `internet_contract_types`.
 */
class ProjectsInternetContractTypeId extends Migration
{
    public function up(): void
    {
        $db = $this->db;
        if (! $db->tableExists('projects')) {
            return;
        }

        if (! $db->fieldExists('internet_contract_type_id', 'projects')) {
            $this->forge->addColumn('projects', [
                'internet_contract_type_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                    'after'      => 'internet_contrato',
                ],
            ]);
        }

        if ($db->fieldExists('internet_tipo_contrato', 'projects')) {
            $this->forge->dropColumn('projects', 'internet_tipo_contrato');
        }

        if (! $db->tableExists('internet_contract_types') || ! $db->fieldExists('internet_contract_type_id', 'projects')) {
            return;
        }

        $constraint = 'fk_projects_internet_contract_type';
        $exists       = $db->query(
            'SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ?',
            ['projects', $constraint]
        );
        if ($exists !== false && $exists->getNumRows() > 0) {
            return;
        }

        $this->db->query(
            'ALTER TABLE `projects` ADD CONSTRAINT `' . $constraint . '` FOREIGN KEY (`internet_contract_type_id`) REFERENCES `internet_contract_types` (`id`) ON DELETE SET NULL ON UPDATE CASCADE'
        );
    }

    public function down(): void
    {
        $db = $this->db;
        if (! $db->tableExists('projects')) {
            return;
        }

        try {
            $this->db->query('ALTER TABLE `projects` DROP FOREIGN KEY `fk_projects_internet_contract_type`');
        } catch (\Throwable) {
            /* puede tener otro nombre en instalaciones antiguas */
        }

        if ($db->fieldExists('internet_contract_type_id', 'projects')) {
            $this->forge->dropColumn('projects', 'internet_contract_type_id');
        }

        if (! $db->fieldExists('internet_tipo_contrato', 'projects')) {
            $this->forge->addColumn('projects', [
                'internet_tipo_contrato' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 120,
                    'null'       => true,
                    'after'      => 'internet_contrato',
                ],
            ]);
        }
    }
}
