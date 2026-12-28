<?php
// backend/src/middleware/RoleMiddleware.php
// Role-based access control middleware.

declare(strict_types=1);

namespace App\Middleware;

class RoleMiddleware
{
    private string $requiredRole;

    public function __construct(string $requiredRole)
    {
        $this->requiredRole = $requiredRole;
    }

    public function handle(): bool|array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $user = $_SESSION['user'] ?? null;

        if (!$user || $user['role'] !== $this->requiredRole) {
            return ['code' => 403, 'message' => 'Insufficient permissions'];
        }

        return true;
    }
}