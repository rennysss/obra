<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class NotificationModel extends Model
{
    protected $table            = 'notifications';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'user_id',
        'type',
        'title',
        'body',
        'link',
        'payload',
        'read_at',
    ];

    protected array $casts = [
        'user_id' => 'integer',
        'payload' => '?json-array',
    ];

    /**
     * @param array<string, mixed>|null $payload
     */
    public function notifyUser(int $userId, string $type, string $title, string $body = '', ?string $link = null, ?array $payload = null): int
    {
        $this->insert([
            'user_id' => $userId,
            'type'    => $type,
            'title'   => $title,
            'body'    => $body !== '' ? $body : null,
            'link'    => $link,
            'payload' => $payload,
        ]);

        return (int) $this->getInsertID();
    }

    /** @return list<int> */
    public function adminUserIds(): array
    {
        $rows = $this->db->table('users')
            ->select('id')
            ->where('role', 'admin')
            ->where('active', 1)
            ->get()
            ->getResultArray();

        $out = [];
        foreach ($rows as $r) {
            $id = (int) ($r['id'] ?? 0);
            if ($id > 0) {
                $out[] = $id;
            }
        }

        return $out;
    }

    public function notifyAllAdmins(string $type, string $title, string $body = '', ?string $link = null, ?array $payload = null): void
    {
        foreach ($this->adminUserIds() as $adminId) {
            $this->notifyUser($adminId, $type, $title, $body, $link, $payload);
        }
    }

    public function countUnread(int $userId): int
    {
        if (! $this->db->tableExists($this->table)) {
            return 0;
        }

        return $this->where('user_id', $userId)->where('read_at', null)->countAllResults();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listForUser(int $userId, int $limit = 30): array
    {
        if (! $this->db->tableExists($this->table)) {
            return [];
        }

        return $this->where('user_id', $userId)
            ->orderBy('created_at', 'DESC')
            ->findAll($limit);
    }

    public function markRead(int $notificationId, int $userId): bool
    {
        $row = $this->where('id', $notificationId)->where('user_id', $userId)->first();
        if ($row === null) {
            return false;
        }

        if ($row['read_at'] !== null) {
            return true;
        }

        return $this->update($notificationId, ['read_at' => date('Y-m-d H:i:s')]);
    }
}
