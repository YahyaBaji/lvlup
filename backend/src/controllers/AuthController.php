<?php
// backend/src/controllers/AuthController.php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\UserModel;
use App\Models\SessionModel;
use App\Models\AnalyticsModel;
use App\Mailer;

class AuthController
{
    public function register(): array
    {
        $input = $this->getJsonInput();

        $email = $input['email'] ?? '';
        $password = $input['password'] ?? '';
        $birthDate = $input['birth_date'] ?? '';
        $interfaceLanguage = $input['interface_language'] ?? 'en';

        // Validation
        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['status' => 400, 'body' => ['error' => 'Valid email is required']];
        }
        if (!is_string($password) || strlen($password) < 8) {
            return ['status' => 400, 'body' => ['error' => 'Password must be at least 8 characters']];
        }
        if (!is_string($birthDate) || $birthDate === '') {
            return ['status' => 400, 'body' => ['error' => 'Birth date is required']];
        }
        if (!in_array($interfaceLanguage, ['en', 'fr', 'ar'], true)) {
            return ['status' => 400, 'body' => ['error' => 'Invalid interface language']];
        }

        $birth = \DateTimeImmutable::createFromFormat('!Y-m-d', $birthDate);
        $today = new \DateTimeImmutable('today');
        if (!$birth || $birth->format('Y-m-d') !== $birthDate || $birth > $today) {
            return ['status' => 400, 'body' => ['error' => 'Valid birth date is required']];
        }

        $userModel = new UserModel();
        if ($userModel->findByEmail($email)) {
            return ['status' => 409, 'body' => ['error' => 'Email already registered']];
        }

        // Calculate age pool
        $age = $today->diff($birth)->y;

        // Minimum age: 13 (from DECISIONS.md; pending legal confirmation)
        if ($age < 13) {
            return ['status' => 403, 'body' => ['error' => 'You must be at least 13 years old to register']];
        }

        $agePool = $age < 18 ? 'under_18' : '18_plus';

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', time() + 86400); // 24 hours

        $userId = $userModel->create([
            'email' => $email,
            'password_hash' => $passwordHash,
            'birth_date' => $birthDate,
            'age_pool' => $agePool,
            'interface_language' => $interfaceLanguage,
            'verification_token' => $token,
            'verification_expires' => $expires,
        ]);

        // Send verification email
        $this->sendVerificationEmail($email, $token);

        // Analytics
        $analytics = new AnalyticsModel();
        $analytics->record($userId, 'sign_up', null, null, $agePool);

        return [
            'status' => 201,
            'body' => [
                'message' => 'Registration successful. Please verify your email.',
                'user_id' => $userId,
                'age_pool' => $agePool,
                'email_verified' => false,
            ],
        ];
    }

    public function login(): array
    {
        $input = $this->getJsonInput();

        $email = $input['email'] ?? '';
        $password = $input['password'] ?? '';

        if (!$email || !$password) {
            return ['status' => 400, 'body' => ['error' => 'Email and password are required']];
        }

        $userModel = new UserModel();
        $user = $userModel->findByEmail($email);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return ['status' => 401, 'body' => ['error' => 'Invalid email or password']];
        }

        // Successful login clears the per-email failed login counter for this IP
        $clientIp = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        if (in_array($clientIp, ['127.0.0.1', '::1'], true) && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $fwdIp = trim(explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
            if (filter_var($fwdIp, FILTER_VALIDATE_IP)) {
                $clientIp = $fwdIp;
            }
        }
        (new \App\Models\RateLimitModel())->clear('login:' . $clientIp . ':' . strtolower(trim((string) $email)));

        if ($user['status'] !== 'active') {
            $status = $user['status'] === 'suspended' ? 'Account suspended' : 'Account banned';
            return ['status' => 403, 'body' => ['error' => $status]];
        }

        // Keep age_pool in sync as the user ages (birth_date is not editable)
        $agePool = $user['age_pool'];
        $birth = isset($user['birth_date']) ? \DateTimeImmutable::createFromFormat('!Y-m-d', (string) $user['birth_date']) : false;
        if ($birth) {
            $agePool = (new \DateTimeImmutable('today'))->diff($birth)->y < 18 ? 'under_18' : '18_plus';
            if ($agePool !== $user['age_pool']) {
                $db = \getDatabase();
                $stmt = $db->prepare('UPDATE users SET age_pool = :age_pool WHERE id = :id');
                $stmt->execute([':age_pool' => $agePool, ':id' => $user['id']]);
                $user['age_pool'] = $agePool;
            }
        }

        // Create session (30 days so returning users stay logged in)
        $sessionToken = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', time() + (function_exists('appSessionLifetime') ? appSessionLifetime() : (30 * 86400)));

        if (function_exists('appEnsureSessionStarted')) {
            appEnsureSessionStarted();
        } elseif (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        session_regenerate_id(true);

        $sessionModel = new SessionModel();
        $sessionModel->create($user['id'], $sessionToken, $expiresAt);

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['session_token'] = $sessionToken;
        $_SESSION['user'] = [
            'id' => $user['id'],
            'email' => $user['email'],
            'role' => $user['role'],
            'status' => $user['status'],
            'age_pool' => $user['age_pool'],
            'interface_language' => $user['interface_language'],
            'email_verified' => (bool) $user['email_verified'],
            'onboarding_completed' => (bool) $user['onboarding_completed'],
        ];
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        // Persist long-lived cookies so login survives browser restarts
        if (function_exists('appPersistAuthCookies')) {
            appPersistAuthCookies($sessionToken);
        }

        // Analytics
        $analytics = new AnalyticsModel();
        $analytics->record($user['id'], 'login', null, null, $user['age_pool']);

        return [
            'status' => 200,
            'body' => [
                'message' => 'Logged in',
                'user' => [
                    'id' => $user['id'],
                    'email' => $user['email'],
                    'role' => $user['role'],
                    'age_pool' => $user['age_pool'],
                    'email_verified' => (bool) $user['email_verified'],
                    'onboarding_completed' => (bool) $user['onboarding_completed'],
                ],
                'csrf_token' => $_SESSION['csrf_token'],
            ],
        ];
    }

    public function logout(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $sessionToken = $_SESSION['session_token'] ?? null;
        $cookieToken = $_COOKIE['lvlup_auth_token'] ?? null;
        $sessionModel = new SessionModel();

        foreach ([$sessionToken, $cookieToken] as $token) {
            if (is_string($token) && $token !== '') {
                $sessionModel->revokeToken($token);
            }
        }

        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        if (function_exists('appClearAuthCookies')) {
            appClearAuthCookies();
        } else {
            setcookie('lvlup_auth_token', '', time() - 42000, '/');
        }
        session_destroy();

        return ['body' => ['message' => 'Logged out']];
    }

    public function verifyEmail(): array
    {
        $input = $this->getJsonInput();
        $token = $input['token'] ?? '';

        if (!$token) {
            return ['status' => 400, 'body' => ['error' => 'Verification token is required']];
        }

        if (!is_string($token)) {
            return ['status' => 400, 'body' => ['error' => 'Verification token is required']];
        }

        $userModel = new UserModel();
        // Resolve the user before verifyEmail() clears the token
        $email = $this->getEmailFromToken($token);
        $user = $email ? $userModel->findByEmail($email) : null;

        $success = $userModel->verifyEmail($token);

        if (!$success) {
            return ['status' => 400, 'body' => ['error' => 'Invalid or expired verification token']];
        }

        // Analytics
        if ($user) {
            $analytics = new AnalyticsModel();
            $analytics->record($user['id'], 'email_verified', null, null, $user['age_pool']);
        }

        return ['body' => ['message' => 'Email verified successfully']];
    }

    public function resendVerification(): array
    {
        $input = $this->getJsonInput();
        $email = $input['email'] ?? '';

        if (!is_string($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['status' => 400, 'body' => ['error' => 'Valid email is required']];
        }

        $userModel = new UserModel();
        $user = $userModel->findByEmail($email);

        // Always return success to prevent email enumeration
        if (!$user || $user['status'] !== 'active' || (int) $user['email_verified'] === 1) {
            return ['body' => ['message' => 'If this account needs verification, a new email has been sent']];
        }

        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', time() + 86400);
        $userModel->setVerificationToken((int) $user['id'], $token, $expires);
        $this->sendVerificationEmail($email, $token);

        return ['body' => ['message' => 'If this account needs verification, a new email has been sent']];
    }

    public function forgotPassword(): array
    {
        $input = $this->getJsonInput();
        $email = $input['email'] ?? '';

        if (!$email) {
            return ['status' => 400, 'body' => ['error' => 'Email is required']];
        }

        $userModel = new UserModel();
        $user = $userModel->findByEmail($email);

        // Always return success to prevent email enumeration
        if (!$user) {
            return ['body' => ['message' => 'If this email exists, a reset link has been sent']];
        }

        if ($user['status'] !== 'active') {
            return ['body' => ['message' => 'If this email exists, a reset link has been sent']];
        }

        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', time() + 3600); // 1 hour

        $userModel->setPasswordResetToken($user['id'], $token, $expires);
        $result = $this->sendPasswordResetEmail($email, $token);

        $body = ['message' => 'If this email exists, a reset link has been sent'];

        // Local-only convenience: when SMTP is not configured and the request comes from a
        // local browser (never through the public tunnel), hand back the reset link directly
        // so local password resets always work even before SMTP credentials are added.
        if (!$result['sent'] && $this->isLocalBrowserRequest()) {
            $body['smtp_configured'] = false;
            $body['dev_reset_url'] = $this->resolveAppBaseUrl() . '/reset-password?token=' . urlencode($token);
        }

        return ['body' => $body];
    }

    public function resetPassword(): array
    {
        $input = $this->getJsonInput();
        $token = $input['token'] ?? '';
        $password = $input['password'] ?? '';

        if (!is_string($token) || !is_string($password) || !$token || strlen($password) < 8) {
            return ['status' => 400, 'body' => ['error' => 'Valid token and password (min 8 chars) are required']];
        }

        $userModel = new UserModel();
        $user = $userModel->findByResetToken($token);

        if (!$user) {
            return ['status' => 400, 'body' => ['error' => 'Invalid or expired reset token']];
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $userModel->resetPassword($user['id'], $passwordHash);

        // Invalidate all existing sessions after a password reset
        $sessionModel = new SessionModel();
        $sessionModel->revoke((int) $user['id']);

        return ['body' => ['message' => 'Password reset successful']];
    }

    private function getJsonInput(): array
    {
        $json = file_get_contents('php://input');
        $data = json_decode($json, true);
        return is_array($data) ? $data : [];
    }

    private function sendVerificationEmail(string $email, string $token): array
    {
        $appUrl = $this->resolveAppBaseUrl();
        $verifyUrl = $appUrl . '/verify-email?token=' . urlencode($token);
        $subject = 'Verify your LvlUp account';
        $body = "Welcome to LvlUp!\n\nVerify your email address by opening this link:\n$verifyUrl\n\nThis link expires in 24 hours. You can also sign in and start matching right away.";
        $html = $this->buildEmailHtml('Verify your email', 'Welcome to LvlUp! Confirm your email address to verify your account.', $verifyUrl, 'Verify Email', 'You can also sign in and start matching right away. This link expires in 24 hours.');
        return Mailer::send($email, $subject, $body, $html);
    }

    private function sendPasswordResetEmail(string $email, string $token): array
    {
        $appUrl = $this->resolveAppBaseUrl();
        $resetUrl = $appUrl . '/reset-password?token=' . urlencode($token);
        $subject = 'Reset your LvlUp password';
        $body = "You requested a password reset for your LvlUp account.\n\nReset your password by opening this link:\n$resetUrl\n\nThis link expires in 1 hour. If you didn't request this, you can safely ignore this email.";
        $html = $this->buildEmailHtml('Reset your password', 'We received a request to reset your LvlUp account password. Click the button below to choose a new password.', $resetUrl, 'Reset Password', 'This link expires in 1 hour. If you didn\'t request a reset, you can safely ignore this email.');
        return Mailer::send($email, $subject, $body, $html);
    }

    private function buildEmailHtml(string $heading, string $intro, string $url, string $buttonLabel, string $footnote): string
    {
        $safeUrl = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
        $safeHeading = htmlspecialchars($heading, ENT_QUOTES, 'UTF-8');
        $safeIntro = htmlspecialchars($intro, ENT_QUOTES, 'UTF-8');
        $safeLabel = htmlspecialchars($buttonLabel, ENT_QUOTES, 'UTF-8');
        $safeFoot = htmlspecialchars($footnote, ENT_QUOTES, 'UTF-8');

        return '<!DOCTYPE html><html><body style="margin:0;padding:24px;background:#111827;font-family:Arial,sans-serif;color:#f9fafb;">'
            . '<div style="max-width:480px;margin:0 auto;background:#1f2937;border:1px solid #374151;border-radius:16px;padding:32px;">'
            . '<h1 style="color:#a78bfa;margin:0 0 12px;font-size:24px;">LvlUp</h1>'
            . '<h2 style="margin:0 0 12px;font-size:20px;color:#ffffff;">' . $safeHeading . '</h2>'
            . '<p style="color:#d1d5db;font-size:14px;line-height:1.6;margin:0 0 24px;">' . $safeIntro . '</p>'
            . '<a href="' . $safeUrl . '" style="display:inline-block;background:#7c3aed;color:#ffffff;text-decoration:none;font-weight:bold;padding:12px 24px;border-radius:10px;font-size:15px;">' . $safeLabel . '</a>'
            . '<p style="color:#9ca3af;font-size:12px;margin:24px 0 8px;word-break:break-all;">' . $safeUrl . '</p>'
            . '<p style="color:#9ca3af;font-size:12px;margin:0;line-height:1.5;">' . $safeFoot . '</p>'
            . '</div></body></html>';
    }

    private function resolveAppBaseUrl(): string
    {
        $origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
        if ($origin === '' && !empty($_SERVER['HTTP_REFERER'])) {
            $parts = parse_url((string) $_SERVER['HTTP_REFERER']);
            if (!empty($parts['scheme']) && !empty($parts['host'])) {
                $origin = $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
            }
        }
        if ($origin !== '') {
            $host = (string) parse_url($origin, PHP_URL_HOST);
            $scheme = (string) parse_url($origin, PHP_URL_SCHEME);
            $port = parse_url($origin, PHP_URL_PORT);
            $appHost = (string) parse_url((string) ($_ENV['APP_URL'] ?? ''), PHP_URL_HOST);
            $allowedHost = in_array($host, ['localhost', '127.0.0.1'], true)
                || str_ends_with($host, '.trycloudflare.com')
                || ($appHost !== '' && $host === $appHost);
            if ($allowedHost && in_array($scheme, ['http', 'https'], true)) {
                return $scheme . '://' . $host . ($port !== null && $port !== false ? ':' . $port : '');
            }
        }
        return rtrim((string) ($_ENV['APP_URL'] ?? $_SERVER['APP_URL'] ?? 'http://localhost:5173'), '/');
    }

    private function isLocalBrowserRequest(): bool
    {
        // Cloudflare tunnel always sets CF-Connecting-IP / CF-RAY and forwards the public Host.
        if (!empty($_SERVER['HTTP_CF_CONNECTING_IP']) || !empty($_SERVER['HTTP_CF_RAY'])) {
            return false;
        }
        $hostHeader = (string) ($_SERVER['HTTP_X_FORWARDED_HOST'] ?? '');
        if ($hostHeader === '') {
            $originHost = parse_url((string) ($_SERVER['HTTP_ORIGIN'] ?? ''), PHP_URL_HOST);
            $hostHeader = $originHost ? (string) $originHost : (string) ($_SERVER['HTTP_HOST'] ?? '');
        }
        $hostOnly = strtolower(trim(explode(',', $hostHeader)[0]));
        return in_array($hostOnly, ['localhost', '127.0.0.1'], true);
    }

    private function getEmailFromToken(string $token): ?string
    {
        // Helper for analytics — find user by verification token
        $db = \getDatabase();
        $stmt = $db->prepare('SELECT email FROM users WHERE email_verification_token = :token');
        $stmt->execute([':token' => $token]);
        $row = $stmt->fetch();
        return $row ? $row['email'] : null;
    }
}