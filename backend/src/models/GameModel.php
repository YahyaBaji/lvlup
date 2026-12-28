<?php
// backend/src/models/GameModel.php

declare(strict_types=1);

namespace App\Models;

use PDO;

class GameModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \getDatabase();
    }

    public function listAll(): array
    {
        $stmt = $this->db->prepare('SELECT * FROM games ORDER BY name');
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM games WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function getUserGames(int $userId): array
    {
        $stmt = $this->db->prepare("
            SELECT g.id, g.name, g.slug, ug.skill_tier, ug.hours_played_range, ug.win_rate_range, ug.experience_level
            FROM user_games ug
            JOIN games g ON g.id = ug.game_id
            WHERE ug.user_id = :user_id
            ORDER BY g.name
        ");
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public function setUserGames(int $userId, array $games): bool
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('DELETE FROM user_games WHERE user_id = :user_id');
            $stmt->execute([':user_id' => $userId]);

            $stmt = $this->db->prepare("
                INSERT INTO user_games (user_id, game_id, skill_tier, hours_played_range, win_rate_range, experience_level, created_at)
                VALUES (:user_id, :game_id, :skill_tier, :hours_played_range, :win_rate_range, :experience_level, NOW())
            ");

            foreach ($games as $game) {
                $stmt->execute([
                    ':user_id' => $userId,
                    ':game_id' => $game['game_id'],
                    ':skill_tier' => $game['skill_tier'] ?? null,
                    ':hours_played_range' => $game['hours_played_range'] ?? null,
                    ':win_rate_range' => $game['win_rate_range'] ?? null,
                    ':experience_level' => $game['experience_level'] ?? null,
                ]);
            }

            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            return false;
        }
    }

    public function listLanguages(): array
    {
        $stmt = $this->db->prepare('SELECT code, name FROM languages WHERE is_matching = 1 ORDER BY name');
        $stmt->execute();
        return $stmt->fetchAll();
    }
}