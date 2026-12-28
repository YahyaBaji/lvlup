<?php
// backend/src/models/MatchModel.php

declare(strict_types=1);

namespace App\Models;

use PDO;

class MatchModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \getDatabase();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT m.*, p1.username AS user1_username, p1.avatar_type AS user1_avatar,
                   p2.username AS user2_username, p2.avatar_type AS user2_avatar
            FROM matches m
            JOIN users u1 ON u1.id = m.user1_id
            LEFT JOIN profiles p1 ON p1.user_id = m.user1_id
            JOIN users u2 ON u2.id = m.user2_id
            LEFT JOIN profiles p2 ON p2.user_id = m.user2_id
            WHERE m.id = :id
        ");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function findByUsers(int $user1Id, int $user2Id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT * FROM matches
            WHERE (user1_id = :u1a AND user2_id = :u2a) OR (user1_id = :u2b AND user2_id = :u1b)
        ");
        $stmt->execute([
            ':u1a' => $user1Id,
            ':u2a' => $user2Id,
            ':u2b' => $user2Id,
            ':u1b' => $user1Id,
        ]);
        return $stmt->fetch() ?: null;
    }

    public function create(int $user1Id, int $user2Id, ?int $sharedGameId, float $score): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO matches (user1_id, user2_id, shared_game_id, match_score, created_at)
            VALUES (:user1_id, :user2_id, :shared_game_id, :score, NOW())
        ");
        $stmt->execute([
            ':user1_id' => $user1Id,
            ':user2_id' => $user2Id,
            ':shared_game_id' => $sharedGameId,
            ':score' => $score,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function listMyMatches(int $userId): array
    {
        $stmt = $this->db->prepare("
            SELECT m.id, m.shared_game_id, m.match_score, m.created_at,
                   CASE WHEN m.user1_id = :uid1 THEN m.user2_id ELSE m.user1_id END AS other_user_id,
                   p.username AS other_username, p.avatar_type, u.age_pool
            FROM matches m
            JOIN users u ON u.id = CASE WHEN m.user1_id = :uid2 THEN m.user2_id ELSE m.user1_id END
            LEFT JOIN profiles p ON p.user_id = CASE WHEN m.user1_id = :uid3 THEN m.user2_id ELSE m.user1_id END
            WHERE (m.user1_id = :uid4 OR m.user2_id = :uid5)
            AND u.status = 'active'
            AND NOT EXISTS (
                SELECT 1 FROM blocks b
                WHERE (b.blocker_id = m.user1_id AND b.blocked_id = m.user2_id)
                   OR (b.blocker_id = m.user2_id AND b.blocked_id = m.user1_id)
            )
            ORDER BY m.created_at DESC
        ");
        $stmt->execute([
            ':uid1' => $userId,
            ':uid2' => $userId,
            ':uid3' => $userId,
            ':uid4' => $userId,
            ':uid5' => $userId,
        ]);
        return $stmt->fetchAll();
    }

    public function exists(int $user1Id, int $user2Id): bool
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM matches
            WHERE (user1_id = :u1a AND user2_id = :u2a) OR (user1_id = :u2b AND user2_id = :u1b)
        ");
        $stmt->execute([
            ':u1a' => $user1Id,
            ':u2a' => $user2Id,
            ':u2b' => $user2Id,
            ':u1b' => $user1Id,
        ]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function lastActivity(int $matchId): ?string
    {
        $stmt = $this->db->prepare("
            SELECT MAX(created_at) AS last_activity FROM messages WHERE match_id = :match_id
        ");
        $stmt->execute([':match_id' => $matchId]);
        $row = $stmt->fetch();
        return $row ? $row['last_activity'] : null;
    }
}