<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Las barras pasan a ser catálogo global (sin ambiente_id).
 */
class BarrasSinAmbiente extends Migration
{
    public function up(): void
    {
        if (! $this->db->tableExists('barras')) {
            return;
        }

        if (! $this->db->fieldExists('ambiente_id', 'barras')) {
            return;
        }

        $this->forge->dropForeignKey('barras', 'fk_barras_ambiente');
        $this->forge->dropColumn('barras', 'ambiente_id');
    }

    public function down(): void
    {
        if (! $this->db->tableExists('barras') || $this->db->fieldExists('ambiente_id', 'barras')) {
            return;
        }

        $this->forge->addColumn('barras', [
            'ambiente_id' => [
                'type'     => 'INT',
                'unsigned' => true,
                'null'     => true,
                'after'    => 'id',
            ],
        ]);
        // No se restaura la FK en down(): podría fallar con filas huérfanas.
    }
}
