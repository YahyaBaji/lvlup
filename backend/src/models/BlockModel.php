<?php
// backend/src/models/BlockModel.php

declare(strict_types=1);

namespace App\Models;

use PDO;

class BlockModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \getDatabase();
    }

    public function create(int $blockerId, int $blockedId): bool
    {
        $stmt = $this->db->prepare("
            INSERT IGNORE INTO blocks (blocker_id, blocked_id, created_at)
            VALUES (:blocker_id, :blocked_id, NOW())
        ");
        return $stmt->execute([
            ':blocker_id' => $blockerId,
            ':blocked_id' => $blockedId,
        ]);
    }

    public function remove(int $blockerId, int $blockedId): bool
    {
        $stmt = $this->db->prepare("
            DELETE FROM blocks WHERE blocker_id = :blocker_id AND blocked_id = :blocked_id
        ");
        return $stmt->execute([':blocker_id' => $blockerId, ':blocked_id' => $blockedId]);
    }

    public function isBlocked(int $user1Id, int $user2Id): bool
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM blocks
            WHERE (blocker_id = :u1a AND blocked_id = :u2a) OR (blocker_id = :u2b AND blocked_id = :u1b)
        ");
        $stmt->execute([
            ':u1a' => $user1Id,
            ':u2a' => $user2Id,
            ':u2b' => $user2Id,
            ':u1b' => $user1Id,
        ]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function listForUser(int $userId): array
    {
        $stmt = $this->db->prepare("
            SELECT b.*, p.username AS blocked_username
            FROM blocks b
            JOIN users u ON u.id = b.blocked_id
            LEFT JOIN profiles p ON p.user_id = b.blocked_id
            WHERE b.blocker_id = :user_id
            ORDER BY b.created_at DESC
        ");
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public function getBlockedUserIds(int $userId): array
    {
        $stmt = $this->db->prepare("
            SELECT blocked_id FROM blocks WHERE blocker_id = :user_id_1
            UNION
            SELECT blocker_id AS blocked_id FROM blocks WHERE blocked_id = :user_id_2
        ");
        $stmt->execute([':user_id_1' => $userId, ':user_id_2' => $userId]);
        return array_column($stmt->fetchAll(), 'blocked_id');
    }
}