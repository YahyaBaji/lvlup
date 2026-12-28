<?php
// backend/src/middleware/RateLimitMiddleware.php
// Database-backed rate limiting for sensitive endpoints.

declare(strict_types=1);

namespace App\Middleware;

use App\Models\RateLimitModel;

class RateLimitMiddleware
{
    private string $key;

    public function __construct(string $key)
    {
        $this->key = $key;
    }

    public function handle(): bool|array
    {
        // Behind the local Vite proxy / Cloudflare tunnel REMOTE_ADDR is 127.0.0.1;
        // use X-Forwarded-For from local proxies so each visitor has their own bucket.
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        if (in_array($ip, ['127.0.0.1', '::1'], true) && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $firstIp = trim(explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
            if (filter_var($firstIp, FILTER_VALIDATE_IP)) {
                $ip = $firstIp;
            }
        }
        $email = $_POST['email'] ?? $_GET['email'] ?? null;
        $json = file_get_contents('php://input');
        $data = json_decode($json, true);
        if ($data && isset($data['email'])) {
            $email = $data['email'];
        }

        $rateLimitModel = new RateLimitModel();

        $email = is_string($email) ? strtolower(trim($email)) : '';

        switch ($this->key) {
            case 'login':
                $limit = (int)($_ENV['LOGIN_RATE_LIMIT_ATTEMPTS'] ?? $_SERVER['LOGIN_RATE_LIMIT_ATTEMPTS'] ?? 5);
                $window = (int)($_ENV['LOGIN_RATE_LIMIT_WINDOW'] ?? $_SERVER['LOGIN_RATE_LIMIT_WINDOW'] ?? 900);
                $identifier = 'login:' . $ip . ':' . $email;
                $ipIdentifier = 'login_ip:' . $ip;
                $ipLimit = max($limit * 12, 60);
                break;
            case 'register':
                $limit = (int)($_ENV['LOGIN_RATE_LIMIT_ATTEMPTS'] ?? $_SERVER['LOGIN_RATE_LIMIT_ATTEMPTS'] ?? 5);
                $window = (int)($_ENV['LOGIN_RATE_LIMIT_WINDOW'] ?? $_SERVER['LOGIN_RATE_LIMIT_WINDOW'] ?? 900);
                $identifier = 'register:' . $ip . ':' . $email;
                $ipIdentifier = 'register_ip:' . $ip;
                $ipLimit = max($limit * 6, 30);
                break;
            case 'forgot':
                $limit = 4;
                $window = 900;
                $identifier = 'forgot:' . $ip . ':' . $email;
                $ipIdentifier = 'forgot_ip:' . $ip;
                $ipLimit = 30;
                break;
            default:
                return true;
        }

        $count = $rateLimitModel->increment($identifier, $window);
        $ipCount = $ipIdentifier ? $rateLimitModel->increment($ipIdentifier, $window) : 0;

        if ($count > $limit || ($ipIdentifier && $ipCount > $ipLimit)) {
            return ['code' => 429, 'message' => 'Too many requests. Please try again later.'];
        }

        return true;
    }
}