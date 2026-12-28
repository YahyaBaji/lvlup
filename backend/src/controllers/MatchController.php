<?php
// backend/src/controllers/MatchController.php

declare(strict_types=1);

namespace App\Controllers;

use PDO;
use App\Models\MatchModel;
use App\Models\PlayRequestModel;
use App\Models\BlockModel;
use App\Models\UserModel;
use App\Models\ProfileModel;
use App\Models\QuizModel;
use App\Models\AvailabilityModel;
use App\Models\GameModel;
use App\Models\RankBandModel;
use App\Models\AnalyticsModel;

class MatchController
{
    public function feed(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $userId = $_SESSION['user_id'] ?? null;

        if (!$userId) {
            return ['status' => 401, 'body' => ['error' => 'Not authenticated']];
        }

        $user = $_SESSION['user'] ?? null;
        $agePool = $user['age_pool'] ?? '18_plus';

        $gameId = $_GET['game_id'] ?? null;
        $language = $_GET['language'] ?? null;
        $skillTier = $_GET['skill_tier'] ?? null;
        $lookingNow = $_GET['looking_now'] ?? null;
        $newPlayers = $_GET['new_players'] ?? null;
        if ($gameId === 'all' || $gameId === '') {
            $gameId = null;
        }
        if ($language === 'all' || $language === '') {
            $language = null;
        }
        $newPlayersOnly = $newPlayers === '1' || $newPlayers === 'true';

        $matchModel = new MatchModel();
        $blockModel = new BlockModel();
        $userModel = new UserModel();
        $profileModel = new ProfileModel();
        $quizModel = new QuizModel();
        $availabilityModel = new AvailabilityModel();

        $blockedIds = $blockModel->getBlockedUserIds((int) $userId);
        $blockedIds[] = (int) $userId;

        $suggestions = $this->getEligibleMatches(
            (int) $userId,
            $agePool,
            $gameId,
            $language,
            $skillTier,
            $lookingNow,
            $newPlayersOnly,
            $blockedIds,
            $matchModel,
            $userModel,
            $profileModel,
            $quizModel,
            $availabilityModel
        );

        // Limit to 20
        $suggestions = array_slice($suggestions, 0, 20);

        // Analytics
        $analytics = new AnalyticsModel();
        $analytics->record((int) $userId, 'feed_viewed', is_string($gameId) && $gameId !== '' ? $gameId : null, is_string($language) ? $language : null, $agePool);

        return ['body' => ['suggestions' => $suggestions]];
    }

    public function suggestions(): array
    {
        // Alias for feed
        return $this->feed();
    }

    public function listMyMatches(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $userId = $_SESSION['user_id'] ?? null;

        if (!$userId) {
            return ['status' => 401, 'body' => ['error' => 'Not authenticated']];
        }

        $matchModel = new MatchModel();
        $matches = $matchModel->listMyMatches((int) $userId);

        return ['body' => ['matches' => $matches]];
    }

    /**
     * Get eligible matches for a user based on hard rules and scoring.
     */
    private function getEligibleMatches(
        int $userId,
        string $agePool,
        ?string $gameId,
        ?string $language,
        ?string $skillTier,
        ?string $lookingNow,
        bool $newPlayersOnly,
        array $blockedIds,
        MatchModel $matchModel,
        UserModel $userModel,
        ProfileModel $profileModel,
        QuizModel $quizModel,
        AvailabilityModel $availabilityModel
    ): array {
        $db = \getDatabase();

        // Get user's games
        $userGames = $this->getUserGameTiers((int) $userId, $db);

        if (empty($userGames)) {
            return [];
        }

        $blockPlaceholders = [];
        $params = [':age_pool' => $agePool];
        foreach ($blockedIds as $index => $blockedId) {
            $key = ':block_' . $index;
            $blockPlaceholders[] = $key;
            $params[$key] = (int) $blockedId;
        }

        // Build query (all placeholders named; PDO native prepares cannot mix named and positional)
        $sql = "
            SELECT DISTINCT u.id, u.age_pool, u.onboarding_completed,
                   p.username AS profile_username, p.avatar_type AS profile_avatar
            FROM users u
            JOIN profiles p ON p.user_id = u.id
            JOIN user_games ug ON ug.user_id = u.id
            WHERE u.status = 'active'
              AND u.age_pool = :age_pool
              AND u.id NOT IN (" . implode(', ', $blockPlaceholders) . ")
              AND u.onboarding_completed = 1
        ";

        if ($gameId) {
            $sql .= ' AND ug.game_id = :game_id';
            $params[':game_id'] = (int) $gameId;
        }
        if ($skillTier !== null && $skillTier !== '' && $skillTier !== 'all') {
            $sql .= ' AND ug.skill_tier = :skill_tier';
            $params[':skill_tier'] = (int) $skillTier;
        }
        if ($lookingNow) {
            $today = (int) date('w');
            $sql .= ' AND EXISTS (
                SELECT 1 FROM availability a
                WHERE a.user_id = u.id AND a.day_of_week = :today
            )';
            $params[':today'] = $today;
        }
        if ($newPlayersOnly) {
            $sql .= ' AND u.created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)';
        }

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $candidates = $stmt->fetchAll();

        $results = [];
        $userAvailability = $availabilityModel->getUserAvailability((int) $userId);
        $userLanguages = $this->getUserLanguageCodes((int) $userId, $db);

        foreach ($candidates as $candidate) {
            $candidateId = (int) $candidate['id'];

            // Check shared games
            $candidateGames = $this->getUserGameTiers($candidateId, $db);
            $sharedGames = array_intersect_key($userGames, $candidateGames);

            if (empty($sharedGames)) {
                continue;
            }

            // Check shared language (and requested language filter, if any)
            $candidateLanguages = $this->getUserLanguageCodes($candidateId, $db);
            $sharedLanguages = array_intersect($userLanguages, $candidateLanguages);
            if (empty($sharedLanguages)) {
                continue;
            }
            if ($language !== null && (!in_array($language, $candidateLanguages, true) || !in_array($language, $userLanguages, true))) {
                continue;
            }

            // Calculate best shared game score
            $bestScore = 0;
            $bestGameId = null;

            foreach ($sharedGames as $gameIdKey => $userTier) {
                $candidateTier = $candidateGames[$gameIdKey] ?? null;
                if ($candidateTier === null) {
                    continue;
                }

                $score = $this->calculateMatchScore(
                    $userId,
                    $candidateId,
                    (int) $gameIdKey,
                    (int) $userTier,
                    (int) $candidateTier,
                    $userAvailability,
                    $availabilityModel,
                    $quizModel,
                    $db
                );

                if ($score > $bestScore) {
                    $bestScore = $score;
                    $bestGameId = (int) $gameIdKey;
                }
            }

            if ($bestScore === 0) {
                continue;
            }

            $results[] = [
                'id' => $candidateId,
                'username' => $candidate['profile_username'] ?? 'Player',
                'avatar_type' => $candidate['profile_avatar'] ?? 'default',
                'age_pool' => $candidate['age_pool'],
                'shared_game_id' => $bestGameId,
                'match_score' => round($bestScore, 1),
            ];
        }

        // Sort by match score descending
        usort($results, fn($a, $b) => $b['match_score'] <=> $a['match_score']);

        return $results;
    }

    private function getUserGameTiers(int $userId, PDO $db): array
    {
        $stmt = $db->prepare('SELECT game_id, skill_tier FROM user_games WHERE user_id = :user_id');
        $stmt->execute([':user_id' => $userId]);
        $rows = $stmt->fetchAll();
        $result = [];
        foreach ($rows as $row) {
            $result[(int) $row['game_id']] = (int) ($row['skill_tier'] ?? 0);
        }
        return $result;
    }

    private function getUserLanguageCodes(int $userId, PDO $db): array
    {
        $stmt = $db->prepare('SELECT language_code FROM user_languages WHERE user_id = :user_id');
        $stmt->execute([':user_id' => $userId]);
        return array_column($stmt->fetchAll(), 'language_code');
    }

    private function calculateMatchScore(
        int $userId,
        int $candidateId,
        int $gameId,
        int $userTier,
        int $candidateTier,
        array $userAvailability,
        AvailabilityModel $availabilityModel,
        QuizModel $quizModel,
        PDO $db
    ): float {
        // Skill closeness: 35 points
        $tierDiff = abs($userTier - $candidateTier);
        $skillScore = max(0, 35 - ($tierDiff * 10));

        // Play-time overlap: 25 points
        $candidateAvailability = $availabilityModel->getUserAvailability($candidateId);
        $overlapScore = $availabilityModel->calculateOverlap($userAvailability, $candidateAvailability) * 0.25;

        // Temperament similarity: 25 points
        $temperamentScore = $quizModel->getTemperamentSimilarity($userId, $candidateId) * 0.25;

        // Primary language preference: 15 points
        $languageScore = 15; // Simplified — both share at least one language

        return $skillScore + $overlapScore + $temperamentScore + $languageScore;
    }
}