<?php
// backend/src/controllers/BlockController.php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\BlockModel;
use App\Models\UserModel;
use App\Models\PlayRequestModel;
use App\Models\AnalyticsModel;

class BlockController
{
    public function create(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $userId = $_SESSION['user_id'] ?? null;

        if (!$userId) {
            return ['status' => 401, 'body' => ['error' => 'Not authenticated']];
        }

        $input = $this->getJsonInput();
        $blockedId = $input['blocked_id'] ?? null;

        if (!$blockedId) {
            return ['status' => 400, 'body' => ['error' => 'User ID is required']];
        }

        $blockedId = (int) $blockedId;

        if ($blockedId === (int) $userId) {
            return ['status' => 400, 'body' => ['error' => 'Cannot block yourself']];
        }

        $userModel = new UserModel();
        $target = $userModel->findById($blockedId);
        if (!$target) {
            return ['status' => 404, 'body' => ['error' => 'User not found']];
        }

        $blockModel = new BlockModel();
        $blockModel->create((int) $userId, $blockedId);

        // Cancel any pending requests between them
        $requestModel = new PlayRequestModel();
        // Cancel outgoing from blocker to blocked
        $stmt = \getDatabase()->prepare("
            UPDATE play_requests SET status = 'cancelled'
            WHERE from_user_id = :u1 AND to_user_id = :u2 AND status = 'pending'
        ");
        $stmt->execute([':u1' => $userId, ':u2' => $blockedId]);

        // Cancel outgoing from blocked to blocker
        $stmt->execute([':u1' => $blockedId, ':u2' => $userId]);

        // Analytics
        $analytics = new AnalyticsModel();
        $viewer = $_SESSION['user'] ?? null;
        $analytics->record((int) $userId, 'block_created', null, null, $viewer['age_pool'] ?? '18_plus');

        return ['body' => ['message' => 'User blocked']];
    }

    public function list(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $userId = $_SESSION['user_id'] ?? null;

        if (!$userId) {
            return ['status' => 401, 'body' => ['error' => 'Not authenticated']];
        }

        $blockModel = new BlockModel();
        $blocks = $blockModel->listForUser((int) $userId);

        return ['body' => ['blocks' => $blocks]];
    }

    public function remove(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $userId = $_SESSION['user_id'] ?? null;

        if (!$userId) {
            return ['status' => 401, 'body' => ['error' => 'Not authenticated']];
        }

        $routeParams = $_GET['_route_params'] ?? [];
        $blockId = $routeParams['id'] ?? null;

        if (!$blockId) {
            return ['status' => 400, 'body' => ['error' => 'Block ID is required']];
        }

        $blockModel = new BlockModel();

        // Get the block to verify ownership and get blocked_id
        $db = \getDatabase();
        $stmt = $db->prepare('SELECT blocked_id FROM blocks WHERE id = :id AND blocker_id = :blocker_id');
        $stmt->execute([':id' => $blockId, ':blocker_id' => $userId]);
        $block = $stmt->fetch();

        if (!$block) {
            return ['status' => 404, 'body' => ['error' => 'Block not found']];
        }

        $blockModel->remove((int) $userId, (int) $block['blocked_id']);

        return ['body' => ['message' => 'Block removed']];
    }

    private function getJsonInput(): array
    {
        $json = file_get_contents('php://input');
        $data = json_decode($json, true);
        return is_array($data) ? $data : [];
    }
}