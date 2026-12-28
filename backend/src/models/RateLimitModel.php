<?php
// backend/src/models/RateLimitModel.php

declare(strict_types=1);

namespace App\Models;

use PDO;

class RateLimitModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \getDatabase();
    }

    public function increment(string $identifier, int $windowSeconds): int
    {
        $now = time();
        $expiresAt = date('Y-m-d H:i:s', $now + $windowSeconds);

        // Clean up expired entries for this identifier
        $cleanup = $this->db->prepare("
            DELETE FROM rate_limits WHERE identifier = :identifier AND window_expires < NOW()
        ");
        $cleanup->execute([':identifier' => $identifier]);

        // Insert current hit
        $insert = $this->db->prepare("
            INSERT INTO rate_limits (identifier, hit_at, window_expires)
            VALUES (:identifier, NOW(), :expires)
        ");
        $insert->execute([':identifier' => $identifier, ':expires' => $expiresAt]);

        // Count hits in window
        $count = $this->db->prepare("
            SELECT COUNT(*) FROM rate_limits
            WHERE identifier = :identifier AND window_expires >= NOW()
        ");
        $count->execute([':identifier' => $identifier]);

        return (int) $count->fetchColumn();
    }

    public function clear(string $identifier): void
    {
        $stmt = $this->db->prepare('DELETE FROM rate_limits WHERE identifier = :identifier');
        $stmt->execute([':identifier' => $identifier]);
    }
}