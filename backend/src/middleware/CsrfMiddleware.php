<?php
// backend/src/middleware/CsrfMiddleware.php
// CSRF protection for state-changing requests.

declare(strict_types=1);

namespace App\Middleware;

class CsrfMiddleware
{
    public function handle(string $key = null): bool|array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $tokenName = $_ENV['CSRF_TOKEN_NAME'] ?? $_SERVER['CSRF_TOKEN_NAME'] ?? 'X-CSRF-Token';

        $providedToken = $_SERVER['HTTP_' . strtoupper(str_replace('-', '_', $tokenName))] ?? null;

        if (!$providedToken) {
            return ['code' => 403, 'message' => 'CSRF token missing'];
        }

        $sessionToken = $_SESSION['csrf_token'] ?? null;

        if (!$sessionToken || !hash_equals($sessionToken, $providedToken)) {
            return ['code' => 403, 'message' => 'Invalid CSRF token'];
        }

        return true;
    }

    public static function generateToken(): string
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $token = bin2hex(random_bytes(32));
        $_SESSION['csrf_token'] = $token;

        return $token;
    }
}