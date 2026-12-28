<?php
// backend/src/models/ModerationModel.php

declare(strict_types=1);

namespace App\Models;

use PDO;

class ModerationModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \getDatabase();
    }

    public function logAction(int $moderatorId, ?int $targetUserId, string $action, string $reason): bool
    {
        $stmt = $this->db->prepare("
            INSERT INTO moderation_actions (moderator_id, target_user_id, action, reason, created_at)
            VALUES (:moderator_id, :target_user_id, :action, :reason, NOW())
        ");
        return $stmt->execute([
            ':moderator_id' => $moderatorId,
            ':target_user_id' => $targetUserId,
            ':action' => $action,
            ':reason' => $reason,
        ]);
    }

    public function listAuditLog(int $limit = 50): array
    {
        $stmt = $this->db->prepare("
            SELECT ma.*, p.username AS moderator_username
            FROM moderation_actions ma
            LEFT JOIN profiles p ON p.user_id = ma.moderator_id
            ORDER BY ma.created_at DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getFlaggedUsers(): array
    {
        // Users with 3+ reports from different users in 7 days
        $stmt = $this->db->prepare("
            SELECT r.reported_id, COUNT(DISTINCT r.reporter_id) AS reporter_count
            FROM reports r
            WHERE r.created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)
            GROUP BY r.reported_id
            HAVING reporter_count >= 3
        ");
        $stmt->execute();
        return $stmt->fetchAll();
    }
}