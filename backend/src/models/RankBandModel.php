<?php
// backend/src/models/RankBandModel.php

declare(strict_types=1);

namespace App\Models;

use PDO;

class RankBandModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \getDatabase();
    }

    public function listAll(): array
    {
        $stmt = $this->db->prepare('SELECT * FROM rank_bands ORDER BY game_id, tier');
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findByGameAndTier(int $gameId, int $tier): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM rank_bands WHERE game_id = :game_id AND tier = :tier');
        $stmt->execute([':game_id' => $gameId, ':tier' => $tier]);
        return $stmt->fetch() ?: null;
    }

    public function getTierForRank(int $gameId, string $rank): ?int
    {
        $stmt = $this->db->prepare('SELECT tier, rank_min, rank_max FROM rank_bands WHERE game_id = :game_id ORDER BY tier ASC');
        $stmt->execute([':game_id' => $gameId]);
        $bands = $stmt->fetchAll();
        if (empty($bands)) {
            return null;
        }

        // Build the rank progression from the ordered bands; comparing rank labels
        // alphabetically in SQL (BETWEEN) does not reflect tier ordering.
        $progression = [];
        foreach ($bands as $band) {
            foreach ([$band['rank_min'], $band['rank_max']] as $label) {
                $key = mb_strtolower(trim((string) $label));
                if ($key !== '' && !in_array($key, $progression, true)) {
                    $progression[] = $key;
                }
            }
        }

        $targetIndex = array_search(mb_strtolower(trim($rank)), $progression, true);
        if ($targetIndex === false) {
            return null;
        }

        foreach ($bands as $band) {
            $minIndex = array_search(mb_strtolower(trim((string) $band['rank_min'])), $progression, true);
            $maxIndex = array_search(mb_strtolower(trim((string) $band['rank_max'])), $progression, true);
            if ($minIndex !== false && $maxIndex !== false && $targetIndex >= $minIndex && $targetIndex <= $maxIndex) {
                return (int) $band['tier'];
            }
        }

        return null;
    }
}