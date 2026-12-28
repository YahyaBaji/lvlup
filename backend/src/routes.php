<?php
// backend/src/routes.php
// Route definitions for the LvlUp JSON REST API.
// Format: [ 'method' => 'GET|POST|PUT|PATCH|DELETE|OPTIONS', 'path' => '/route/{param}', 'controller' => ClassName::class, 'action' => 'methodName', 'middleware' => [MiddlewareClass::class, ...] ]

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\UserController;
use App\Controllers\GameController;
use App\Controllers\ProfileController;
use App\Controllers\OnboardingController;
use App\Controllers\MatchController;
use App\Controllers\RequestController;
use App\Controllers\MessageController;
use App\Controllers\NotificationController;
use App\Controllers\ReportController;
use App\Controllers\BlockController;
use App\Controllers\AdminController;
use App\Controllers\AnalyticsController;
use App\Controllers\HealthController;

use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\RoleMiddleware;
use App\Middleware\RateLimitMiddleware;

$routes = [];

// ============================================================================
// Public routes (no auth)
// ============================================================================

// Health check
$routes[] = [
    'method' => 'GET',
    'path' => '/health',
    'controller' => HealthController::class,
    'action' => 'handle',
];

// Auth
$routes[] = [
    'method' => 'POST',
    'path' => '/auth/register',
    'controller' => AuthController::class,
    'action' => 'register',
    'middleware' => [RateLimitMiddleware::class . ':register'],
];
$routes[] = [
    'method' => 'POST',
    'path' => '/auth/login',
    'controller' => AuthController::class,
    'action' => 'login',
    'middleware' => [RateLimitMiddleware::class . ':login'],
];
$routes[] = [
    'method' => 'POST',
    'path' => '/auth/logout',
    'controller' => AuthController::class,
    'action' => 'logout',
    'middleware' => [AuthMiddleware::class],
];
$routes[] = [
    'method' => 'POST',
    'path' => '/auth/verify-email',
    'controller' => AuthController::class,
    'action' => 'verifyEmail',
];
$routes[] = [
    'method' => 'POST',
    'path' => '/auth/resend-verification',
    'controller' => AuthController::class,
    'action' => 'resendVerification',
    'middleware' => [RateLimitMiddleware::class . ':forgot'],
];
$routes[] = [
    'method' => 'POST',
    'path' => '/auth/forgot-password',
    'controller' => AuthController::class,
    'action' => 'forgotPassword',
    'middleware' => [RateLimitMiddleware::class . ':forgot'],
];
$routes[] = [
    'method' => 'POST',
    'path' => '/auth/reset-password',
    'controller' => AuthController::class,
    'action' => 'resetPassword',
];

// Games (public read)
$routes[] = [
    'method' => 'GET',
    'path' => '/games',
    'controller' => GameController::class,
    'action' => 'list',
];

// ============================================================================
// Authenticated routes
// ============================================================================

$authMiddleware = [AuthMiddleware::class];
$authCsrf = array_merge($authMiddleware, [CsrfMiddleware::class]);

// User / profile
$routes[] = [
    'method' => 'GET',
    'path' => '/me',
    'controller' => UserController::class,
    'action' => 'me',
    'middleware' => $authMiddleware,
];
$routes[] = [
    'method' => 'GET',
    'path' => '/users/{id}',
    'controller' => UserController::class,
    'action' => 'getPublic',
    'middleware' => $authMiddleware,
];
$routes[] = [
    'method' => 'PATCH',
    'path' => '/me',
    'controller' => UserController::class,
    'action' => 'updateMe',
    'middleware' => $authCsrf,
];
$routes[] = [
    'method' => 'DELETE',
    'path' => '/me',
    'controller' => UserController::class,
    'action' => 'deleteMe',
    'middleware' => $authCsrf,
];

// Onboarding
$routes[] = [
    'method' => 'GET',
    'path' => '/onboarding/status',
    'controller' => OnboardingController::class,
    'action' => 'status',
    'middleware' => $authMiddleware,
];
$routes[] = [
    'method' => 'POST',
    'path' => '/onboarding/step',
    'controller' => OnboardingController::class,
    'action' => 'saveStep',
    'middleware' => $authCsrf,
];
$routes[] = [
    'method' => 'GET',
    'path' => '/quiz/questions',
    'controller' => OnboardingController::class,
    'action' => 'quizQuestions',
    'middleware' => $authMiddleware,
];

// Languages
$routes[] = [
    'method' => 'GET',
    'path' => '/languages',
    'controller' => GameController::class,
    'action' => 'listLanguages',
    'middleware' => $authMiddleware,
];

// Match feed
$routes[] = [
    'method' => 'GET',
    'path' => '/matches/feed',
    'controller' => MatchController::class,
    'action' => 'feed',
    'middleware' => $authMiddleware,
];
$routes[] = [
    'method' => 'GET',
    'path' => '/matches/feed/suggestions',
    'controller' => MatchController::class,
    'action' => 'suggestions',
    'middleware' => $authMiddleware,
];
$routes[] = [
    'method' => 'GET',
    'path' => '/matches',
    'controller' => MatchController::class,
    'action' => 'listMyMatches',
    'middleware' => $authMiddleware,
];

// Play requests
$routes[] = [
    'method' => 'POST',
    'path' => '/requests',
    'controller' => RequestController::class,
    'action' => 'create',
    'middleware' => $authCsrf,
];
$routes[] = [
    'method' => 'GET',
    'path' => '/requests/incoming',
    'controller' => RequestController::class,
    'action' => 'incoming',
    'middleware' => $authMiddleware,
];
$routes[] = [
    'method' => 'GET',
    'path' => '/requests/outgoing',
    'controller' => RequestController::class,
    'action' => 'outgoing',
    'middleware' => $authMiddleware,
];
$routes[] = [
    'method' => 'PATCH',
    'path' => '/requests/{id}/respond',
    'controller' => RequestController::class,
    'action' => 'respond',
    'middleware' => $authCsrf,
];
$routes[] = [
    'method' => 'DELETE',
    'path' => '/requests/{id}',
    'controller' => RequestController::class,
    'action' => 'cancel',
    'middleware' => $authCsrf,
];

// Messages / chat
$routes[] = [
    'method' => 'GET',
    'path' => '/matches/{matchId}/messages',
    'controller' => MessageController::class,
    'action' => 'list',
    'middleware' => $authMiddleware,
];
$routes[] = [
    'method' => 'POST',
    'path' => '/matches/{matchId}/messages',
    'controller' => MessageController::class,
    'action' => 'send',
    'middleware' => $authCsrf,
];

// Notifications
$routes[] = [
    'method' => 'GET',
    'path' => '/notifications',
    'controller' => NotificationController::class,
    'action' => 'list',
    'middleware' => $authMiddleware,
];
$routes[] = [
    'method' => 'PATCH',
    'path' => '/notifications/{id}/read',
    'controller' => NotificationController::class,
    'action' => 'markRead',
    'middleware' => $authCsrf,
];
$routes[] = [
    'method' => 'PATCH',
    'path' => '/notifications/read-all',
    'controller' => NotificationController::class,
    'action' => 'markAllRead',
    'middleware' => $authCsrf,
];

// Reports
$routes[] = [
    'method' => 'POST',
    'path' => '/reports',
    'controller' => ReportController::class,
    'action' => 'create',
    'middleware' => $authCsrf,
];

// Blocks
$routes[] = [
    'method' => 'POST',
    'path' => '/blocks',
    'controller' => BlockController::class,
    'action' => 'create',
    'middleware' => $authCsrf,
];
$routes[] = [
    'method' => 'GET',
    'path' => '/blocks',
    'controller' => BlockController::class,
    'action' => 'list',
    'middleware' => $authMiddleware,
];
$routes[] = [
    'method' => 'DELETE',
    'path' => '/blocks/{id}',
    'controller' => BlockController::class,
    'action' => 'remove',
    'middleware' => $authCsrf,
];

// Settings
$routes[] = [
    'method' => 'GET',
    'path' => '/settings',
    'controller' => UserController::class,
    'action' => 'settings',
    'middleware' => $authMiddleware,
];
$routes[] = [
    'method' => 'PATCH',
    'path' => '/settings',
    'controller' => UserController::class,
    'action' => 'updateSettings',
    'middleware' => $authCsrf,
];

// Discord
$routes[] = [
    'method' => 'PATCH',
    'path' => '/me/discord',
    'controller' => UserController::class,
    'action' => 'updateDiscord',
    'middleware' => $authCsrf,
];

// ============================================================================
// Admin routes (role: admin)
// ============================================================================

$adminMiddleware = array_merge($authMiddleware, [RoleMiddleware::class . ':admin']);
$adminCsrf = array_merge($adminMiddleware, [CsrfMiddleware::class]);

$routes[] = [
    'method' => 'GET',
    'path' => '/admin/reports',
    'controller' => AdminController::class,
    'action' => 'reportsQueue',
    'middleware' => $adminMiddleware,
];
$routes[] = [
    'method' => 'GET',
    'path' => '/admin/users/{id}',
    'controller' => AdminController::class,
    'action' => 'userLookup',
    'middleware' => $adminMiddleware,
];
$routes[] = [
    'method' => 'POST',
    'path' => '/admin/users/{id}/suspend',
    'controller' => AdminController::class,
    'action' => 'suspend',
    'middleware' => $adminCsrf,
];
$routes[] = [
    'method' => 'POST',
    'path' => '/admin/users/{id}/ban',
    'controller' => AdminController::class,
    'action' => 'ban',
    'middleware' => $adminCsrf,
];
$routes[] = [
    'method' => 'GET',
    'path' => '/admin/audit-log',
    'controller' => AdminController::class,
    'action' => 'auditLog',
    'middleware' => $adminMiddleware,
];
$routes[] = [
    'method' => 'GET',
    'path' => '/admin/blocked-terms',
    'controller' => AdminController::class,
    'action' => 'blockedTerms',
    'middleware' => $adminMiddleware,
];
$routes[] = [
    'method' => 'POST',
    'path' => '/admin/blocked-terms',
    'controller' => AdminController::class,
    'action' => 'addBlockedTerm',
    'middleware' => $adminCsrf,
];

// ============================================================================
// Analytics (server-side only)
// ============================================================================

$routes[] = [
    'method' => 'POST',
    'path' => '/analytics/events',
    'controller' => AnalyticsController::class,
    'action' => 'record',
    'middleware' => $authMiddleware,
];