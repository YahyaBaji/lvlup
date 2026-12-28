<?php
// backend/src/middleware/AuthMiddleware.php
// Verifies server-side session authentication.

declare(strict_types=1);

namespace App\Middleware;

use App\Models\SessionModel;
use App\Models\UserModel;

class AuthMiddleware
{
    public function handle(string $key = null): bool|array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $userId = $_SESSION['user_id'] ?? null;

        if (!$userId) {
            return ['code' => 401, 'message' => 'Authentication required'];
        }

        // Verify this exact session token is still valid in the database
        $sessionModel = new SessionModel();
        $sessionToken = $_SESSION['session_token'] ?? null;
        $session = is_string($sessionToken) && $sessionToken !== ''
            ? $sessionModel->findValidByToken($sessionToken)
            : null;

        if (!$session || (int) $session['user_id'] !== (int) $userId) {
            session_destroy();
            return ['code' => 401, 'message' => 'Session expired or invalid'];
        }

        // Check account status
        $userModel = new UserModel();
        $user = $userModel->findById($userId);

        if (!$user) {
            session_destroy();
            return ['code' => 401, 'message' => 'User not found'];
        }

        if (!in_array($user['status'], ['active'], true)) {
            session_destroy();
            $status = $user['status'] === 'suspended' ? 'Account suspended' : 'Account banned';
            return ['code' => 403, 'message' => $status];
        }

        // Attach safe user fields to session for controllers to use (never store password_hash)
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'email' => $user['email'],
            'role' => $user['role'],
            'status' => $user['status'],
            'age_pool' => $user['age_pool'] ?? null,
            'interface_language' => $user['interface_language'] ?? 'en',
            'email_verified' => (bool) $user['email_verified'],
            'onboarding_completed' => (bool) $user['onboarding_completed'],
        ];
        $_SESSION['user_id'] = $user['id'];

        return true;
    }
}