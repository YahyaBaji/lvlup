<?php
// backend/src/controllers/MessageController.php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\MessageModel;
use App\Models\MatchModel;
use App\Models\BlockedTermsModel;
use App\Models\AnalyticsModel;

class MessageController
{
    public function list(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $userId = $_SESSION['user_id'] ?? null;

        if (!$userId) {
            return ['status' => 401, 'body' => ['error' => 'Not authenticated']];
        }

        $routeParams = $_GET['_route_params'] ?? [];
        $matchId = $routeParams['matchId'] ?? null;

        if (!$matchId) {
            return ['status' => 400, 'body' => ['error' => 'Match ID is required']];
        }

        $matchModel = new MatchModel();
        $match = $matchModel->findById((int) $matchId);
        if (!$match || ((int) $match['user1_id'] !== (int) $userId && (int) $match['user2_id'] !== (int) $userId)) {
            return ['status' => 403, 'body' => ['error' => 'Not a member of this match']];
        }

        $blockModel = new \App\Models\BlockModel();
        if ($blockModel->isBlocked((int) $match['user1_id'], (int) $match['user2_id'])) {
            return ['status' => 403, 'body' => ['error' => 'This conversation is unavailable']];
        }

        $messageModel = new MessageModel();
        $messages = $messageModel->listForMatch((int) $matchId, (int) $userId);

        return ['body' => ['messages' => $messages]];
    }

    public function send(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $userId = $_SESSION['user_id'] ?? null;

        if (!$userId) {
            return ['status' => 401, 'body' => ['error' => 'Not authenticated']];
        }

        $routeParams = $_GET['_route_params'] ?? [];
        $matchId = $routeParams['matchId'] ?? null;

        if (!$matchId) {
            return ['status' => 400, 'body' => ['error' => 'Match ID is required']];
        }

        $input = $this->getJsonInput();
        $body = $input['body'] ?? '';

        if (!is_string($body) || trim($body) === '') {
            return ['status' => 400, 'body' => ['error' => 'Message body is required']];
        }
        if (mb_strlen($body) > 2000) {
            return ['status' => 400, 'body' => ['error' => 'Message is too long']];
        }

        // Rate limit: 20 messages per minute
        $messageModel = new MessageModel();
        $count = $messageModel->countByUserPerMinute((int) $userId);
        if ($count >= 20) {
            return ['status' => 429, 'body' => ['error' => 'Message rate limit exceeded']];
        }

        // Verify user is in the match
        $matchModel = new MatchModel();
        $match = $matchModel->findById((int) $matchId);
        if (!$match || ((int) $match['user1_id'] !== (int) $userId && (int) $match['user2_id'] !== (int) $userId)) {
            return ['status' => 403, 'body' => ['error' => 'Not a member of this match']];
        }

        $blockModel = new \App\Models\BlockModel();
        if ($blockModel->isBlocked((int) $match['user1_id'], (int) $match['user2_id'])) {
            return ['status' => 403, 'body' => ['error' => 'This conversation is unavailable']];
        }

        // Contact detail filtering
        $contactPattern = '/\b\d{3}[-.]\d{3}[-.]\d{4}\b|[\w.-]+@[\w.-]+\.\w+|https?:\/\/[\w.\/?=&%-]+|(?<![\w])@[\w]{2,}/i';
        if (preg_match($contactPattern, $body)) {
            return [
                'status' => 400,
                'body' => [
                    'error' => 'Message contains contact details or links which are not allowed',
                    'filter_reason' => 'contact_details',
                ],
            ];
        }

        // Blocked terms filtering
        $blockedTermsModel = new BlockedTermsModel();
        $viewer = $_SESSION['user'] ?? null;
        $langCode = $viewer['interface_language'] ?? 'en';
        $filterResult = $blockedTermsModel->checkText($body, $langCode);

        if ($filterResult['blocked']) {
            return [
                'status' => 400,
                'body' => [
                    'error' => 'Message contains blocked content',
                    'filter_reason' => 'blocked_term',
                ],
            ];
        }

        $messageId = $messageModel->create((int) $matchId, (int) $userId, $body);

        // Analytics
        $analytics = new AnalyticsModel();
        $analytics->record((int) $userId, 'message_sent', null, null, $viewer['age_pool'] ?? '18_plus');

        return [
            'status' => 201,
            'body' => [
                'message_id' => $messageId,
                'message' => 'Message sent',
            ],
        ];
    }

    private function getJsonInput(): array
    {
        $json = file_get_contents('php://input');
        $data = json_decode($json, true);
        return is_array($data) ? $data : [];
    }
}