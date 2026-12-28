<?php
// backend/bootstrap.php
// Minimal PSR-4 autoloader for the App\ namespace (no Composer dependency).

declare(strict_types=1);

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/src/';

    if (str_starts_with($class, $prefix)) {
        $relativeClass = substr($class, strlen($prefix));
        $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

        if (is_file($file)) {
            require $file;
        }
    }
});

// Persistent login session configuration (30 days).
// Users stay logged in across browser restarts; session tokens are also stored in the DB
// and restored from a long-lived HttpOnly cookie if PHP's session file has expired.

function appSessionLifetime(): int
{
    return 30 * 86400; // 30 days
}

function appIsHttps(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

function appSessionCookieParams(): array
{
    return [
        'lifetime' => appSessionLifetime(),
        'path' => '/',
        'domain' => '',
        'secure' => appIsHttps(),
        'httponly' => true,
        'samesite' => 'Lax',
    ];
}

function appEnsureSessionStarted(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    @ini_set('session.cookie_lifetime', (string) appSessionLifetime());
    @ini_set('session.gc_maxlifetime', (string) appSessionLifetime());
    session_set_cookie_params(appSessionCookieParams());
    session_start();
}

// Apply lifetime/cookie settings immediately so even early session_start() calls
// (middleware, other controllers) get persistent cookies and a 30-day GC window.
if (session_status() === PHP_SESSION_NONE) {
    @ini_set('session.cookie_lifetime', (string) appSessionLifetime());
    @ini_set('session.gc_maxlifetime', (string) appSessionLifetime());
    session_set_cookie_params(appSessionCookieParams());
}

function appSetcookieOptions(int $expires): array
{
    return [
        'expires' => $expires,
        'path' => '/',
        'domain' => '',
        'secure' => appIsHttps(),
        'httponly' => true,
        'samesite' => 'Lax',
    ];
}

function appPersistAuthCookies(string $sessionToken): void
{
    $params = appSetcookieOptions(time() + appSessionLifetime());
    // Keep PHP session cookie long-lived and set our DB-token cookie
    setcookie(session_name(), session_id(), $params);
    setcookie('lvlup_auth_token', $sessionToken, $params);
}

function appClearAuthCookies(): void
{
    $params = appSetcookieOptions(time() - 86400);
    setcookie(session_name(), '', $params);
    setcookie('lvlup_auth_token', '', $params);
}

function appHydrateSessionFromRow(array $sessionRow): bool
{
    $userModel = new \App\Models\UserModel();
    $user = $userModel->findById((int) $sessionRow['user_id']);
    if (!$user || ($user['status'] ?? '') !== 'active') {
        return false;
    }

    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['session_token'] = $sessionRow['token'];
    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'email' => $user['email'],
        'role' => $user['role'],
        'status' => $user['status'],
        'age_pool' => $user['age_pool'],
        'interface_language' => $user['interface_language'],
        'email_verified' => (bool) $user['email_verified'],
        'onboarding_completed' => (bool) $user['onboarding_completed'],
    ];
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return true;
}

function appRestoreSessionFromCookie(): void
{
    try {
        // Skip guest requests that carry neither a session cookie nor an auth cookie
        // (avoids creating session files and sending Set-Cookie on public/health endpoints).
        $sessionCookieName = session_name();
        $hasSessionCookie = !empty($_COOKIE[$sessionCookieName]);
        $hasAuthCookie = !empty($_COOKIE['lvlup_auth_token']);
        if (!$hasSessionCookie && !$hasAuthCookie && session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        appEnsureSessionStarted();
        $sessionModel = new \App\Models\SessionModel();

        // 1. Existing PHP session is still valid in the DB
        $currentToken = $_SESSION['session_token'] ?? '';
        $currentUserId = (int) ($_SESSION['user_id'] ?? 0);
        if (!empty($_SESSION['user']) && $currentUserId > 0 && is_string($currentToken) && $currentToken !== '') {
            $row = $sessionModel->findValidByToken($currentToken);
            if ($row && (int) $row['user_id'] === $currentUserId) {
                appPersistAuthCookies($currentToken);
                return;
            }
        }

        // 2. Restore from persistent auth cookie (new browser session or expired PHP session file)
        $cookieToken = $_COOKIE['lvlup_auth_token'] ?? '';
        if (is_string($cookieToken) && strlen($cookieToken) === 64 && ctype_xdigit($cookieToken)) {
            $row = $sessionModel->findValidByToken($cookieToken);
            if ($row && appHydrateSessionFromRow($row)) {
                session_regenerate_id(true);
                appPersistAuthCookies($cookieToken);
                return;
            }
        }

        // 3. A cookie token was presented but is invalid/revoked — clear stale session user data
        if (!empty($cookieToken)) {
            unset($_SESSION['user'], $_SESSION['user_id'], $_SESSION['session_token']);
            appClearAuthCookies();
        }
    } catch (\Throwable $e) {
        error_log('Session restore error: ' . $e->getMessage());
    }
}