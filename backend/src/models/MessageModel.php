<?php
// backend/src/models/MessageModel.php

declare(strict_types=1);

namespace App\Models;

use PDO;

class MessageModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \getDatabase();
    }

    public function create(int $matchId, int $senderId, string $body): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO messages (match_id, sender_id, body, created_at)
            VALUES (:match_id, :sender_id, :body, NOW())
        ");
        $stmt->execute([
            ':match_id' => $matchId,
            ':sender_id' => $senderId,
            ':body' => $body,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function listForMatch(int $matchId, int $userId, int $limit = 50): array
    {
        // Verify user is a member of the match
        $matchModel = new MatchModel();
        $match = $matchModel->findById($matchId);
        if (!$match || ((int) $match['user1_id'] !== $userId && (int) $match['user2_id'] !== $userId)) {
            return [];
        }

        $stmt = $this->db->prepare("
            SELECT m.id, m.body, m.sender_id, m.created_at, p.username AS sender_username
            FROM messages m
            LEFT JOIN profiles p ON p.user_id = m.sender_id
            WHERE m.match_id = :match_id
            ORDER BY m.created_at DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':match_id', $matchId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();
        return array_reverse($rows);
    }

    public function countByUserPerMinute(int $userId): int
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM messages
            WHERE sender_id = :user_id AND created_at > DATE_SUB(NOW(), INTERVAL 1 MINUTE)
        ");
        $stmt->execute([':user_id' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    public function deleteOldInactive(int $days): int
    {
        // matches has no per-user status columns; base retention on message age
        $stmt = $this->db->prepare("
            DELETE FROM messages
            WHERE created_at < DATE_SUB(NOW(), INTERVAL :days DAY)
        ");
        $stmt->bindValue(':days', $days, PDO::PARAM_INT);
        $stmt->execute();
        return (int) $stmt->rowCount();
    }
}