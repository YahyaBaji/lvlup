<?php
// backend/src/models/AvailabilityModel.php

declare(strict_types=1);

namespace App\Models;

use PDO;

class AvailabilityModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \getDatabase();
    }

    public function getUserAvailability(int $userId): array
    {
        $stmt = $this->db->prepare("
            SELECT day_of_week, time_slot FROM availability WHERE user_id = :user_id
        ");
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public function setUserAvailability(int $userId, array $slots): bool
    {
        // slots: [{day_of_week: 0-6, time_slot: 'morning|afternoon|evening|night'}]
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('DELETE FROM availability WHERE user_id = :user_id');
            $stmt->execute([':user_id' => $userId]);

            $stmt = $this->db->prepare("
                INSERT INTO availability (user_id, day_of_week, time_slot, created_at)
                VALUES (:user_id, :day_of_week, :time_slot, NOW())
            ");

            foreach ($slots as $slot) {
                $stmt->execute([
                    ':user_id' => $userId,
                    ':day_of_week' => $slot['day_of_week'],
                    ':time_slot' => $slot['time_slot'],
                ]);
            }

            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            return false;
        }
    }

    public function calculateOverlap(array $user1Slots, array $user2Slots): float
    {
        // Returns 0-100 overlap score based on shared day/time slots (symmetric, Jaccard-style)
        $key = fn($s) => $s['day_of_week'] . ':' . $s['time_slot'];
        $set1 = array_unique(array_map($key, $user1Slots));
        $set2 = array_unique(array_map($key, $user2Slots));

        $union = array_unique(array_merge($set1, $set2));
        if (count($union) === 0) {
            return 0.0;
        }
        $shared = count(array_intersect($set1, $set2));

        return round(($shared / count($union)) * 100, 2);
    }
}