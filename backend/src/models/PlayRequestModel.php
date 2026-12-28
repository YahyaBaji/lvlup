<?php
// backend/src/models/PlayRequestModel.php

declare(strict_types=1);

namespace App\Models;

use PDO;

class PlayRequestModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \getDatabase();
    }

    public function create(int $fromUserId, int $toUserId, ?string $message): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO play_requests (from_user_id, to_user_id, message, status, created_at, expires_at)
            VALUES (:from_user_id, :to_user_id, :message, 'pending', NOW(), DATE_ADD(NOW(), INTERVAL 7 DAY))
        ");
        $stmt->execute([
            ':from_user_id' => $fromUserId,
            ':to_user_id' => $toUserId,
            ':message' => $message,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM play_requests WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function getIncoming(int $userId): array
    {
        $stmt = $this->db->prepare("
            SELECT pr.*, p.username AS from_username, p.avatar_type
            FROM play_requests pr
            LEFT JOIN profiles p ON p.user_id = pr.from_user_id
            WHERE pr.to_user_id = :user_id AND pr.status = 'pending' AND pr.expires_at > NOW()
            ORDER BY pr.created_at DESC
        ");
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public function getOutgoing(int $userId): array
    {
        $stmt = $this->db->prepare("
            SELECT pr.*, p.username AS to_username, p.avatar_type
            FROM play_requests pr
            LEFT JOIN profiles p ON p.user_id = pr.to_user_id
            WHERE pr.from_user_id = :user_id AND pr.status = 'pending' AND pr.expires_at > NOW()
            ORDER BY pr.created_at DESC
        ");
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public function respond(int $requestId, int $respondingUserId, string $response): bool
    {
        // response: 'accept' | 'decline'
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("
                UPDATE play_requests
                SET status = :status, responded_at = NOW()
                WHERE id = :id AND to_user_id = :user_id AND status = 'pending' AND expires_at > NOW()
            ");
            $status = $response === 'accept' ? 'accepted' : 'declined';
            $stmt->execute([
                ':status' => $status,
                ':id' => $requestId,
                ':user_id' => $respondingUserId,
            ]);

            if ($stmt->rowCount() === 0) {
                $this->db->rollBack();
                return false;
            }

            if ($response === 'accept') {
                $request = $this->findById($requestId);
                $matchModel = new MatchModel();

                // Check if match already exists
                if (!$matchModel->exists((int) $request['from_user_id'], (int) $request['to_user_id'])) {
                    // shared_game_id is nullable (FK to games); 0 is not a valid game id
                    $matchModel->create((int) $request['from_user_id'], (int) $request['to_user_id'], null, 0.0);
                }
            }

            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            return false;
        }
    }

    public function cancel(int $requestId, int $fromUserId): bool
    {
        $stmt = $this->db->prepare("
            UPDATE play_requests SET status = 'cancelled' WHERE id = :id AND from_user_id = :user_id AND status = 'pending'
        ");
        return $stmt->execute([':id' => $requestId, ':user_id' => $fromUserId]);
    }

    public function countPendingOutgoing(int $userId): int
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM play_requests WHERE from_user_id = :user_id AND status = 'pending'
        ");
        $stmt->execute([':user_id' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    public function countToday(int $userId): int
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM play_requests
            WHERE from_user_id = :user_id AND DATE(created_at) = CURDATE()
        ");
        $stmt->execute([':user_id' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    public function hasPendingBetween(int $fromUserId, int $toUserId): bool
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM play_requests
            WHERE ((from_user_id = :from1 AND to_user_id = :to1) OR (from_user_id = :from2 AND to_user_id = :to2))
              AND status = 'pending' AND expires_at > NOW()
        ");
        $stmt->execute([
            ':from1' => $fromUserId,
            ':to1' => $toUserId,
            ':from2' => $toUserId,
            ':to2' => $fromUserId,
        ]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function expireOld(): int
    {
        $stmt = $this->db->prepare("
            UPDATE play_requests SET status = 'expired'
            WHERE status = 'pending' AND expires_at < NOW()
        ");
        $stmt->execute();
        return (int) $stmt->rowCount();
    }

    public function lazyExpire(int $requestId): bool
    {
        $stmt = $this->db->prepare("
            UPDATE play_requests
            SET status = 'expired'
            WHERE id = :id AND status = 'pending' AND expires_at < NOW()
        ");
        $stmt->execute([':id' => $requestId]);
        return $stmt->rowCount() > 0;
    }
}