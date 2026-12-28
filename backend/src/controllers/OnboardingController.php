<?php
// backend/src/controllers/OnboardingController.php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\ProfileModel;
use App\Models\LanguageModel;
use App\Models\GameModel;
use App\Models\QuizModel;
use App\Models\AvailabilityModel;
use App\Models\RankBandModel;
use App\Models\AnalyticsModel;

class OnboardingController
{
    public function status(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $userId = $_SESSION['user_id'] ?? null;

        if (!$userId) {
            return ['status' => 401, 'body' => ['error' => 'Not authenticated']];
        }

        $profileModel = new ProfileModel();
        $profile = $profileModel->findByUserId((int) $userId);

        $completed = $profile ? (bool) $profile['onboarding_completed'] : false;

        return [
            'body' => [
                'onboarding_completed' => $completed,
            ],
        ];
    }

    public function saveStep(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $userId = $_SESSION['user_id'] ?? null;

        if (!$userId) {
            return ['status' => 401, 'body' => ['error' => 'Not authenticated']];
        }

        $input = $this->getJsonInput();
        $step = $input['step'] ?? 0;
        $data = $input['data'] ?? [];

        $profileModel = new ProfileModel();

        switch ($step) {
            case 1:
                // Languages
                if (!isset($data['languages']) || !is_array($data['languages']) || count($data['languages']) === 0) {
                    return ['status' => 400, 'body' => ['error' => 'At least one language is required']];
                }
                $codes = array_values(array_filter($data['languages'], 'is_string'));
                if (empty($codes)) {
                    return ['status' => 400, 'body' => ['error' => 'At least one language is required']];
                }
                $languageModel = new LanguageModel();
                if (!$languageModel->setUserLanguages((int) $userId, $codes)) {
                    return ['status' => 400, 'body' => ['error' => 'Invalid language selection']];
                }
                break;

            case 2:
            case 3:
                // Games / skill information per game
                if (!isset($data['games']) || !is_array($data['games']) || count($data['games']) === 0) {
                    return ['status' => 400, 'body' => ['error' => 'At least one game is required']];
                }
                $games = [];
                foreach ($data['games'] as $game) {
                    if (is_numeric($game)) {
                        $games[] = ['game_id' => (int) $game, 'skill_tier' => null];
                    } elseif (is_array($game) && isset($game['game_id']) && is_numeric($game['game_id'])) {
                        $games[] = [
                            'game_id' => (int) $game['game_id'],
                            'skill_tier' => isset($game['skill_tier']) && is_numeric($game['skill_tier']) ? (int) $game['skill_tier'] : null,
                            'hours_played_range' => isset($game['hours_played_range']) && is_string($game['hours_played_range']) ? $game['hours_played_range'] : null,
                            'win_rate_range' => isset($game['win_rate_range']) && is_string($game['win_rate_range']) ? $game['win_rate_range'] : null,
                            'experience_level' => isset($game['experience_level']) && is_string($game['experience_level']) ? $game['experience_level'] : null,
                        ];
                    } else {
                        return ['status' => 400, 'body' => ['error' => 'Invalid game data']];
                    }
                }
                $gameModel = new GameModel();
                if (!$gameModel->setUserGames((int) $userId, $games)) {
                    return ['status' => 400, 'body' => ['error' => 'Invalid game selection']];
                }
                break;

            case 4:
                // Availability
                if (!isset($data['availability']) || !is_array($data['availability'])) {
                    return ['status' => 400, 'body' => ['error' => 'Invalid availability data']];
                }
                foreach ($data['availability'] as $slot) {
                    if (!is_array($slot) || !is_numeric($slot['day_of_week'] ?? null) || !is_string($slot['time_slot'] ?? null)) {
                        return ['status' => 400, 'body' => ['error' => 'Invalid availability data']];
                    }
                }
                $availabilityModel = new AvailabilityModel();
                if (!$availabilityModel->setUserAvailability((int) $userId, $data['availability'])) {
                    return ['status' => 400, 'body' => ['error' => 'Invalid availability data']];
                }
                break;

            case 5:
                // Quiz answers
                if (!isset($data['answers']) || !is_array($data['answers']) || count($data['answers']) === 0) {
                    return ['status' => 400, 'body' => ['error' => 'Quiz answers are required']];
                }
                $quizModel = new QuizModel();
                if (!$quizModel->saveAnswers((int) $userId, $data['answers'])) {
                    return ['status' => 400, 'body' => ['error' => 'Invalid quiz answers']];
                }
                break;

            case 6:
                // Avatar and username
                $username = isset($data['username']) && is_string($data['username']) ? trim($data['username']) : '';
                $avatarType = isset($data['avatar_type']) && is_string($data['avatar_type']) ? trim($data['avatar_type']) : '';
                if ($username === '' || $avatarType === '') {
                    return ['status' => 400, 'body' => ['error' => 'Username and avatar are required']];
                }
                if (mb_strlen($username) > 32 || mb_strlen($avatarType) > 32) {
                    return ['status' => 400, 'body' => ['error' => 'Username or avatar is too long']];
                }

                // Create or update profile
                try {
                    $existing = $profileModel->findByUserId((int) $userId);
                    $saved = $existing
                        ? $profileModel->update((int) $userId, ['username' => $username, 'avatar_type' => $avatarType])
                        : $profileModel->create((int) $userId, ['username' => $username, 'avatar_type' => $avatarType]);
                } catch (\PDOException $e) {
                    if ((string) $e->getCode() === '23000') {
                        return ['status' => 409, 'body' => ['error' => 'Username is already taken']];
                    }
                    return ['status' => 400, 'body' => ['error' => 'Could not save profile']];
                }
                if (!$saved) {
                    return ['status' => 400, 'body' => ['error' => 'Could not save profile']];
                }

                $profileModel->completeOnboarding((int) $userId);
                $this->markUserOnboardingCompleted((int) $userId);

                // Analytics
                $analytics = new AnalyticsModel();
                $user = $this->getUserAgePool((int) $userId);
                $analytics->record((int) $userId, 'onboarding_completed', null, null, $user);
                break;

            default:
                return ['status' => 400, 'body' => ['error' => 'Invalid step']];
        }

        return ['body' => ['message' => 'Step ' . $step . ' saved']];
    }

    public function quizQuestions(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $languageCode = $_GET['lang'] ?? 'en';

        $quizModel = new QuizModel();
        $questions = $quizModel->getQuestions($languageCode);

        // Strip score values from client response (temperament score is private)
        $sanitized = array_map(fn($q) => [
            'id' => $q['id'],
            'question_text' => $q['question_text'],
            'options' => array_map(fn($o) => [
                'id' => $o['id'],
                'option_text' => $o['option_text'],
            ], $q['options']),
        ], $questions);

        return ['body' => ['questions' => $sanitized]];
    }

    private function getJsonInput(): array
    {
        $json = file_get_contents('php://input');
        $data = json_decode($json, true);
        return is_array($data) ? $data : [];
    }

    private function markUserOnboardingCompleted(int $userId): void
    {
        $db = \getDatabase();
        $stmt = $db->prepare('UPDATE users SET onboarding_completed = 1, updated_at = NOW() WHERE id = :id');
        $stmt->execute([':id' => $userId]);
    }

    private function getUserAgePool(int $userId): string
    {
        $db = \getDatabase();
        $stmt = $db->prepare('SELECT age_pool FROM users WHERE id = :id');
        $stmt->execute([':id' => $userId]);
        $row = $stmt->fetch();
        return $row ? $row['age_pool'] : '18_plus';
    }
}