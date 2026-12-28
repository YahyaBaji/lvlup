<?php
// backend/config/cors.php
// Security headers and same-origin CORS policy.

declare(strict_types=1);

function sendSecurityHeaders(): void
{
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header('Content-Security-Policy: default-src \'self\'; img-src \'self\' data:; script-src \'self\'; style-src \'self\' \'unsafe-inline\' https://fonts.googleapis.com; font-src \'self\' https://fonts.gstatic.com; connect-src \'self\';');
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains', false);
}

function handleCors(): bool
{
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    $allowedOrigins = [
        'http://localhost:5173',
        'http://127.0.0.1:5173',
    ];

    $appUrl = $_ENV['APP_URL'] ?? $_SERVER['APP_URL'] ?? '';
    if ($appUrl && !in_array($appUrl, $allowedOrigins, true)) {
        $allowedOrigins[] = $appUrl;
    }

    if ($origin && in_array($origin, $allowedOrigins, true)) {
        header("Access-Control-Allow-Origin: $origin");
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, ' . ($_ENV['CSRF_TOKEN_NAME'] ?? 'X-CSRF-Token'));
        header('Access-Control-Max-Age: 86400');
    }

    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(204);
        exit(0);
    }

    return true;
}