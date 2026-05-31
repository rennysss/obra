<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddUserUsernameAvatar extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('users', [
            'username' => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true, 'after' => 'id'],
            'avatar'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'after' => 'name'],
        ]);

        $db    = $this->db;
        $users = $db->table('users')->select('id, email')->get()->getResultArray();
        $used  = [];
        foreach ($users as $row) {
            $email = (string) $row['email'];
            $local = strstr($email, '@', true);
            if ($local === false || $local === '') {
                $local = 'user' . $row['id'];
            }
            $base = preg_replace('/[^a-zA-Z0-9._-]/', '', $local) ?: ('user' . $row['id']);
            $candidate = $base;
            $i         = 0;
            while (isset($used[$candidate])) {
                $candidate = $base . (++$i);
            }
            $used[$candidate] = true;
            $db->table('users')->where('id', (int) $row['id'])->update(['username' => $candidate]);
        }

        $this->forge->modifyColumn('users', [
            'username' => [
                'name'       => 'username',
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => false,
            ],
        ]);

        $this->db->query('ALTER TABLE `users` ADD UNIQUE KEY `users_username_unique` (`username`)');
    }

    public function down(): void
    {
        $this->forge->dropKey('users', 'users_username_unique');
        $this->forge->dropColumn('users', ['username', 'avatar']);
    }
}
