<?php
// backend/src/models/SessionModel.php

declare(strict_types=1);

namespace App\Models;

use PDO;

class SessionModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \getDatabase();
    }

    public function create(int $userId, string $token, string $expiresAt): bool
    {
        $stmt = $this->db->prepare("
            INSERT INTO sessions (user_id, token, expires_at, created_at)
            VALUES (:user_id, :token, :expires_at, NOW())
        ");
        return $stmt->execute([
            ':user_id' => $userId,
            ':token' => $token,
            ':expires_at' => $expiresAt,
        ]);
    }

    public function findValidByToken(string $token): ?array
    {
        $stmt = $this->db->prepare("
            SELECT * FROM sessions
            WHERE token = :token AND expires_at > NOW() AND revoked_at IS NULL
            LIMIT 1
        ");
        $stmt->execute([':token' => $token]);
        return $stmt->fetch() ?: null;
    }

    public function findValidByUserId(int $userId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT * FROM sessions
            WHERE user_id = :user_id AND expires_at > NOW() AND revoked_at IS NULL
            ORDER BY created_at DESC LIMIT 1
        ");
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetch() ?: null;
    }

    public function revoke(int $userId): bool
    {
        $stmt = $this->db->prepare("
            UPDATE sessions SET revoked_at = NOW() WHERE user_id = :user_id AND revoked_at IS NULL
        ");
        return $stmt->execute([':user_id' => $userId]);
    }

    public function revokeToken(string $token): bool
    {
        $stmt = $this->db->prepare("
            UPDATE sessions SET revoked_at = NOW() WHERE token = :token AND revoked_at IS NULL
        ");
        return $stmt->execute([':token' => $token]);
    }

    public function cleanupExpired(): int
    {
        $stmt = $this->db->prepare("DELETE FROM sessions WHERE expires_at < NOW() OR revoked_at IS NOT NULL");
        $stmt->execute();
        return (int) $stmt->rowCount();
    }
}