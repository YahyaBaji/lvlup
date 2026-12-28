<?php
// backend/src/models/AnalyticsModel.php

declare(strict_types=1);

namespace App\Models;

use PDO;

class AnalyticsModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \getDatabase();
    }

    public function record(int $userId, string $eventName, ?string $game, ?string $language, string $agePool): bool
    {
        $stmt = $this->db->prepare("
            INSERT INTO analytics_events (user_id, event_name, game, language, age_pool, created_at)
            VALUES (:user_id, :event_name, :game, :language, :age_pool, NOW())
        ");
        return $stmt->execute([
            ':user_id' => $userId,
            ':event_name' => $eventName,
            ':game' => $game,
            ':language' => $language,
            ':age_pool' => $agePool,
        ]);
    }

    public function getFunnelStats(): array
    {
        $events = [
            'sign_up', 'email_verified', 'onboarding_completed', 'feed_viewed',
            'request_sent', 'request_accepted', 'login',
        ];

        $stats = [];
        foreach ($events as $event) {
            $stmt = $this->db->prepare("SELECT COUNT(*) AS cnt FROM analytics_events WHERE event_name = :event");
            $stmt->execute([':event' => $event]);
            $stats[$event] = (int) $stmt->fetchColumn();
        }

        return $stats;
    }
}