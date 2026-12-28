<?php
// backend/src/controllers/AdminController.php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\ReportModel;
use App\Models\UserModel;
use App\Models\ModerationModel;
use App\Models\BlockedTermsModel;

class AdminController
{
    public function reportsQueue(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $user = $_SESSION['user'] ?? null;

        if (!$user || $user['role'] !== 'admin') {
            return ['status' => 403, 'body' => ['error' => 'Admin access required']];
        }

        $reportModel = new ReportModel();
        $reports = $reportModel->listPending();

        return ['body' => ['reports' => $reports]];
    }

    public function userLookup(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $user = $_SESSION['user'] ?? null;

        if (!$user || $user['role'] !== 'admin') {
            return ['status' => 403, 'body' => ['error' => 'Admin access required']];
        }

        $routeParams = $_GET['_route_params'] ?? [];
        $targetId = $routeParams['id'] ?? null;

        if (!$targetId) {
            return ['status' => 400, 'body' => ['error' => 'User ID is required']];
        }

        $userModel = new UserModel();
        $target = $userModel->findById((int) $targetId);

        if (!$target) {
            return ['status' => 404, 'body' => ['error' => 'User not found']];
        }

        return [
            'body' => [
                'id' => $target['id'],
                'email' => $target['email'],
                'role' => $target['role'],
                'status' => $target['status'],
                'age_pool' => $target['age_pool'],
                'email_verified' => (bool) $target['email_verified'],
                'onboarding_completed' => (bool) $target['onboarding_completed'],
                'created_at' => $target['created_at'],
            ],
        ];
    }

    public function suspend(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $user = $_SESSION['user'] ?? null;

        if (!$user || $user['role'] !== 'admin') {
            return ['status' => 403, 'body' => ['error' => 'Admin access required']];
        }

        $routeParams = $_GET['_route_params'] ?? [];
        $targetId = $routeParams['id'] ?? null;

        $input = $this->getJsonInput();
        $reason = $input['reason'] ?? '';

        if (!$targetId || !$reason) {
            return ['status' => 400, 'body' => ['error' => 'User ID and reason are required']];
        }

        if (!is_string($reason) || trim($reason) === '') {
            return ['status' => 400, 'body' => ['error' => 'User ID and reason are required']];
        }
        if ((int) $targetId === (int) $user['id']) {
            return ['status' => 400, 'body' => ['error' => 'Cannot moderate your own account']];
        }

        $userModel = new UserModel();
        // UserModel::suspend() records the moderation action and revokes sessions
        $success = $userModel->suspend((int) $targetId, trim($reason), (int) $user['id']);

        if (!$success) {
            return ['status' => 400, 'body' => ['error' => 'Failed to suspend user']];
        }

        return ['body' => ['message' => 'User suspended']];
    }

    public function ban(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $user = $_SESSION['user'] ?? null;

        if (!$user || $user['role'] !== 'admin') {
            return ['status' => 403, 'body' => ['error' => 'Admin access required']];
        }

        $routeParams = $_GET['_route_params'] ?? [];
        $targetId = $routeParams['id'] ?? null;

        $input = $this->getJsonInput();
        $reason = $input['reason'] ?? '';

        if (!$targetId || !$reason) {
            return ['status' => 400, 'body' => ['error' => 'User ID and reason are required']];
        }

        if (!is_string($reason) || trim($reason) === '') {
            return ['status' => 400, 'body' => ['error' => 'User ID and reason are required']];
        }
        if ((int) $targetId === (int) $user['id']) {
            return ['status' => 400, 'body' => ['error' => 'Cannot moderate your own account']];
        }

        $userModel = new UserModel();
        // UserModel::ban() records the moderation action and revokes sessions
        $success = $userModel->ban((int) $targetId, trim($reason), (int) $user['id']);

        if (!$success) {
            return ['status' => 400, 'body' => ['error' => 'Failed to ban user']];
        }

        return ['body' => ['message' => 'User banned']];
    }

    public function auditLog(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $user = $_SESSION['user'] ?? null;

        if (!$user || $user['role'] !== 'admin') {
            return ['status' => 403, 'body' => ['error' => 'Admin access required']];
        }

        $moderationModel = new ModerationModel();
        $log = $moderationModel->listAuditLog();

        return ['body' => ['audit_log' => $log]];
    }

    public function blockedTerms(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $user = $_SESSION['user'] ?? null;

        if (!$user || $user['role'] !== 'admin') {
            return ['status' => 403, 'body' => ['error' => 'Admin access required']];
        }

        $blockedTermsModel = new BlockedTermsModel();
        $terms = $blockedTermsModel->listAll();

        return ['body' => ['blocked_terms' => $terms]];
    }

    public function addBlockedTerm(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $user = $_SESSION['user'] ?? null;

        if (!$user || $user['role'] !== 'admin') {
            return ['status' => 403, 'body' => ['error' => 'Admin access required']];
        }

        $input = $this->getJsonInput();
        $term = $input['term'] ?? '';
        $languageCode = $input['language_code'] ?? '*';

        if (!is_string($term) || trim($term) === '') {
            return ['status' => 400, 'body' => ['error' => 'Term is required']];
        }
        $term = trim($term);
        if (mb_strlen($term) > 100) {
            return ['status' => 400, 'body' => ['error' => 'Term is too long']];
        }
        if (!is_string($languageCode) || ($languageCode !== '*' && !preg_match('/^[a-z]{2}$/', $languageCode))) {
            return ['status' => 400, 'body' => ['error' => 'Invalid language code']];
        }

        $blockedTermsModel = new BlockedTermsModel();
        if ($blockedTermsModel->exists($term, $languageCode)) {
            return ['status' => 409, 'body' => ['error' => 'Blocked term already exists']];
        }
        try {
            $blockedTermsModel->add($term, $languageCode);
        } catch (\PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                return ['status' => 409, 'body' => ['error' => 'Blocked term already exists']];
            }
            throw $e;
        }

        return ['body' => ['message' => 'Blocked term added']];
    }

    private function getJsonInput(): array
    {
        $json = file_get_contents('php://input');
        $data = json_decode($json, true);
        return is_array($data) ? $data : [];
    }
}