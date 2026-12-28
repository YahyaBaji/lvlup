<?php
// backend/src/models/NotificationModel.php

declare(strict_types=1);

namespace App\Models;

use PDO;

class NotificationModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \getDatabase();
    }

    public function create(int $userId, string $type, string $title, string $body, ?int $referenceId = null): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO notifications (user_id, type, title, body, reference_id, is_read, created_at)
            VALUES (:user_id, :type, :title, :body, :reference_id, 0, NOW())
        ");
        $stmt->execute([
            ':user_id' => $userId,
            ':type' => $type,
            ':title' => $title,
            ':body' => $body,
            ':reference_id' => $referenceId,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function listForUser(int $userId, int $limit = 20): array
    {
        $stmt = $this->db->prepare("
            SELECT * FROM notifications
            WHERE user_id = :user_id
            ORDER BY created_at DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();
        foreach ($rows as &$row) {
            $row['is_read'] = (bool) ($row['is_read'] ?? false);
        }
        unset($row);
        return $rows;
    }

    public function markRead(int $notificationId, int $userId): bool
    {
        $stmt = $this->db->prepare("
            UPDATE notifications SET is_read = 1 WHERE id = :id AND user_id = :user_id
        ");
        return $stmt->execute([':id' => $notificationId, ':user_id' => $userId]);
    }

    public function markAllRead(int $userId): bool
    {
        $stmt = $this->db->prepare("
            UPDATE notifications SET is_read = 1 WHERE user_id = :user_id AND is_read = 0
        ");
        return $stmt->execute([':user_id' => $userId]);
    }

    public function countUnread(int $userId): int
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND is_read = 0
        ");
        $stmt->execute([':user_id' => $userId]);
        return (int) $stmt->fetchColumn();
    }
}