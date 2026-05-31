<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddProjectInternetFields extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('projects', [
            'internet_contrato' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'energia_regulada',
            ],
            'internet_contract_type_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'internet_contrato',
            ],
            'internet_fecha_corte' => [
                'type' => 'DATE',
                'null' => true,
                'after' => 'internet_contract_type_id',
            ],
            'internet_ssid' => [
                'type'       => 'VARCHAR',
                'constraint' => 128,
                'null'       => true,
                'after'      => 'internet_fecha_corte',
            ],
            'internet_clave' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'internet_ssid',
            ],
            'internet_ip' => [
                'type'       => 'VARCHAR',
                'constraint' => 45,
                'null'       => true,
                'after'      => 'internet_clave',
            ],
            'internet_submascara' => [
                'type'       => 'VARCHAR',
                'constraint' => 45,
                'null'       => true,
                'after'      => 'internet_ip',
            ],
            'internet_gateway' => [
                'type'       => 'VARCHAR',
                'constraint' => 45,
                'null'       => true,
                'after'      => 'internet_submascara',
            ],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropColumn('projects', [
            'internet_contrato',
            'internet_contract_type_id',
            'internet_fecha_corte',
            'internet_ssid',
            'internet_clave',
            'internet_ip',
            'internet_submascara',
            'internet_gateway',
        ]);
    }
}
