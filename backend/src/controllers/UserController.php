<?php
// backend/src/controllers/UserController.php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\UserModel;
use App\Models\ProfileModel;
use App\Models\LanguageModel;
use App\Models\BlockModel;
use App\Models\AnalyticsModel;

class UserController
{
    public function me(): array
    {
        if (function_exists('appEnsureSessionStarted')) {
            appEnsureSessionStarted();
        } elseif (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // AuthMiddleware and appRestoreSessionFromCookie() have already validated
        // the session against the DB (and refreshed the persistent cookie).
        $sessionUser = $_SESSION['user'] ?? null;
        if (!$sessionUser || empty($sessionUser['id'])) {
            return ['status' => 401, 'body' => ['error' => 'Not authenticated']];
        }

        // Read fresh values so onboarding/moderator changes are reflected immediately
        $userModel = new UserModel();
        $user = $userModel->findById((int) $sessionUser['id']) ?: $sessionUser;

        if (($user['status'] ?? 'active') !== 'active') {
            return ['status' => 403, 'body' => ['error' => 'Account is not active']];
        }

        // Keep session cache in sync with the database
        foreach (['email', 'role', 'status', 'age_pool', 'interface_language'] as $field) {
            if (isset($user[$field])) {
                $_SESSION['user'][$field] = $user[$field];
            }
        }
        $_SESSION['user']['email_verified'] = (bool) ($user['email_verified'] ?? false);
        $_SESSION['user']['onboarding_completed'] = (bool) ($user['onboarding_completed'] ?? false);

        $profileModel = new ProfileModel();
        $profile = $profileModel->findByUserId((int) $user['id']);

        $languageModel = new LanguageModel();
        $userLanguages = $languageModel->getUserLanguages((int) $user['id']);
        $userGames = (new \App\Models\GameModel())->getUserGames((int) $user['id']);
        $userAvailability = (new \App\Models\AvailabilityModel())->getUserAvailability((int) $user['id']);

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return [
            'body' => [
                'id' => (int) $user['id'],
                'email' => $user['email'],
                'role' => $user['role'],
                'status' => $user['status'],
                'age_pool' => $user['age_pool'],
                'interface_language' => $user['interface_language'] ?? 'en',
                'email_verified' => (bool) ($user['email_verified'] ?? false),
                'onboarding_completed' => (bool) ($user['onboarding_completed'] ?? false),
                'discord_username' => $user['discord_username'] ?? null,
                'discord_reveal_enabled' => (bool) ($user['discord_reveal_enabled'] ?? false),
                'profile' => $profile,
                'languages' => $userLanguages,
                'games' => $userGames,
                'availability' => $userAvailability,
                'csrf_token' => $_SESSION['csrf_token'],
            ],
        ];
    }

    public function getPublic(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $routeParams = $_GET['_route_params'] ?? [];
        $targetId = $routeParams['id'] ?? null;

        if (!$targetId || !ctype_digit((string) $targetId)) {
            return ['status' => 400, 'body' => ['error' => 'Valid user ID is required']];
        }

        $profileModel = new ProfileModel();
        $profile = $profileModel->findPublicByUserId((int) $targetId);

        if (!$profile) {
            return ['status' => 404, 'body' => ['error' => 'User not found']];
        }

        $publicLanguages = (new LanguageModel())->getUserLanguages((int) $targetId);
        $publicGames = (new \App\Models\GameModel())->getUserGames((int) $targetId);

        return [
            'body' => [
                'id' => (int) $targetId,
                'username' => $profile['username'],
                'avatar_type' => $profile['avatar_type'],
                'age_pool' => $profile['age_pool'],
                'onboarding_completed' => (bool) $profile['onboarding_completed'],
                'languages' => $publicLanguages,
                'games' => $publicGames,
            ],
        ];
    }

    public function updateMe(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $userId = $_SESSION['user_id'] ?? null;

        if (!$userId) {
            return ['status' => 401, 'body' => ['error' => 'Not authenticated']];
        }

        $input = $this->getJsonInput();

        // Birth date, age pool, role and status are NOT editable through this endpoint
        unset($input['birth_date'], $input['age_pool'], $input['role'], $input['status'], $input['email']);

        $userData = [];
        $profileData = [];

        if (array_key_exists('interface_language', $input)) {
            if (!in_array($input['interface_language'], ['en', 'fr', 'ar'], true)) {
                return ['status' => 400, 'body' => ['error' => 'Invalid interface language']];
            }
            $userData['interface_language'] = $input['interface_language'];
        }
        if (array_key_exists('discord_username', $input)) {
            if ($input['discord_username'] !== null && (!is_string($input['discord_username']) || mb_strlen($input['discord_username']) > 32)) {
                return ['status' => 400, 'body' => ['error' => 'Invalid Discord username']];
            }
            $userData['discord_username'] = $input['discord_username'];
        }
        if (array_key_exists('discord_reveal_enabled', $input)) {
            $userData['discord_reveal_enabled'] = !empty($input['discord_reveal_enabled']) ? 1 : 0;
        }
        if (array_key_exists('username', $input)) {
            $username = is_string($input['username']) ? trim($input['username']) : '';
            if ($username === '' || mb_strlen($username) > 32) {
                return ['status' => 400, 'body' => ['error' => 'Username must be 1-32 characters']];
            }
            $profileData['username'] = $username;
        }
        if (array_key_exists('avatar_type', $input)) {
            if (!is_string($input['avatar_type']) || $input['avatar_type'] === '' || mb_strlen($input['avatar_type']) > 32) {
                return ['status' => 400, 'body' => ['error' => 'Invalid avatar type']];
            }
            $profileData['avatar_type'] = $input['avatar_type'];
        }

        if (empty($userData) && empty($profileData)) {
            return ['status' => 400, 'body' => ['error' => 'No valid fields to update']];
        }

        try {
            if (!empty($userData)) {
                $userModel = new UserModel();
                if (!$userModel->update((int) $userId, $userData)) {
                    return ['status' => 400, 'body' => ['error' => 'Failed to update profile']];
                }
            }
            if (!empty($profileData)) {
                $profileModel = new ProfileModel();
                if (!$profileModel->findByUserId((int) $userId)) {
                    // Users that have not completed onboarding may not have a profile row yet
                    $profileModel->create((int) $userId, [
                        'username' => $profileData['username'] ?? ('Player' . (int) $userId),
                        'avatar_type' => $profileData['avatar_type'] ?? 'default',
                    ]);
                    unset($profileData['username'], $profileData['avatar_type']);
                }
                if (!empty($profileData) && !$profileModel->update((int) $userId, $profileData)) {
                    return ['status' => 400, 'body' => ['error' => 'Failed to update profile']];
                }
            }
        } catch (\PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                return ['status' => 409, 'body' => ['error' => 'Username is already taken']];
            }
            return ['status' => 400, 'body' => ['error' => 'Failed to update profile']];
        }

        // Keep session cache in sync
        if (isset($_SESSION['user']) && is_array($_SESSION['user'])) {
            foreach (['interface_language', 'discord_username', 'discord_reveal_enabled'] as $field) {
                if (array_key_exists($field, $userData)) {
                    $_SESSION['user'][$field] = $userData[$field];
                }
            }
        }

        return ['body' => ['message' => 'Profile updated']];
    }

    public function deleteMe(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $userId = $_SESSION['user_id'] ?? null;

        if (!$userId) {
            return ['status' => 401, 'body' => ['error' => 'Not authenticated']];
        }

        $db = \getDatabase();
        $db->beginTransaction();
        try {
            $userModel = new UserModel();
            $userModel->delete((int) $userId);

            $db->commit();
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
            }
            if (function_exists('appClearAuthCookies')) {
                appClearAuthCookies();
            }
            session_destroy();
            return ['body' => ['message' => 'Account deleted']];
        } catch (\Throwable $e) {
            $db->rollBack();
            return ['status' => 500, 'body' => ['error' => 'Failed to delete account']];
        }
    }

    public function settings(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $user = $_SESSION['user'] ?? null;

        if (!$user) {
            return ['status' => 401, 'body' => ['error' => 'Not authenticated']];
        }

        $languageModel = new LanguageModel();
        $languages = $languageModel->listAll();

        $blockModel = new BlockModel();
        $blocked = $blockModel->listForUser((int) $user['id']);

        return [
            'body' => [
                'interface_language' => $user['interface_language'],
                'languages' => $languages,
                'blocked_users' => $blocked,
            ],
        ];
    }

    public function updateSettings(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $userId = $_SESSION['user_id'] ?? null;

        if (!$userId) {
            return ['status' => 401, 'body' => ['error' => 'Not authenticated']];
        }

        $input = $this->getJsonInput();

        if (isset($input['interface_language'])) {
            if (!in_array($input['interface_language'], ['en', 'fr', 'ar'], true)) {
                return ['status' => 400, 'body' => ['error' => 'Invalid interface language']];
            }
            $userModel = new UserModel();
            if (!$userModel->update((int) $userId, ['interface_language' => $input['interface_language']])) {
                return ['status' => 400, 'body' => ['error' => 'Failed to update settings']];
            }
            $_SESSION['user']['interface_language'] = $input['interface_language'];
        }

        if (isset($input['languages'])) {
            if (!is_array($input['languages']) || empty($input['languages'])) {
                return ['status' => 400, 'body' => ['error' => 'At least one language is required']];
            }
            $codes = array_values(array_filter($input['languages'], 'is_string'));
            if (empty($codes)) {
                return ['status' => 400, 'body' => ['error' => 'Invalid languages']];
            }
            $languageModel = new LanguageModel();
            if (!$languageModel->setUserLanguages((int) $userId, $codes)) {
                return ['status' => 400, 'body' => ['error' => 'Invalid languages']];
            }
        }

        return ['body' => ['message' => 'Settings updated']];
    }

    public function updateDiscord(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $userId = $_SESSION['user_id'] ?? null;

        if (!$userId) {
            return ['status' => 401, 'body' => ['error' => 'Not authenticated']];
        }

        $input = $this->getJsonInput();

        $discordUsername = $input['discord_username'] ?? null;
        if ($discordUsername !== null && (!is_string($discordUsername) || mb_strlen($discordUsername) > 32)) {
            return ['status' => 400, 'body' => ['error' => 'Invalid Discord username']];
        }

        $userModel = new UserModel();
        if (!$userModel->update((int) $userId, [
            'discord_username' => $discordUsername,
            'discord_reveal_enabled' => !empty($input['discord_reveal_enabled']) ? 1 : 0,
        ])) {
            return ['status' => 400, 'body' => ['error' => 'Failed to update Discord settings']];
        }

        return ['body' => ['message' => 'Discord settings updated']];
    }

    private function getJsonInput(): array
    {
        $json = file_get_contents('php://input');
        $data = json_decode($json, true);
        return is_array($data) ? $data : [];
    }
}