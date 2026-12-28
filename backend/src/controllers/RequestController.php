<?php
// backend/src/controllers/RequestController.php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\PlayRequestModel;
use App\Models\BlockModel;
use App\Models\UserModel;
use App\Models\ProfileModel;
use App\Models\NotificationModel;
use App\Models\AnalyticsModel;

class RequestController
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
        $toUserId = $input['to_user_id'] ?? null;
        $message = $input['message'] ?? null;

        if (!$toUserId || !is_numeric($toUserId)) {
            return ['status' => 400, 'body' => ['error' => 'Target user ID is required']];
        }
        if ($message !== null && !is_string($message)) {
            return ['status' => 400, 'body' => ['error' => 'Message must be text']];
        }
        if (is_string($message) && mb_strlen($message) > 500) {
            return ['status' => 400, 'body' => ['error' => 'Message is too long']];
        }

        $toUserId = (int) $toUserId;

        if ($toUserId === (int) $userId) {
            return ['status' => 400, 'body' => ['error' => 'Cannot send request to yourself']];
        }

        // Check target exists and is active
        $userModel = new UserModel();
        $target = $userModel->findById($toUserId);
        if (!$target || $target['status'] !== 'active') {
            return ['status' => 404, 'body' => ['error' => 'User not found or unavailable']];
        }

        // Age pool check
        $viewer = $_SESSION['user'] ?? null;
        if ($viewer && $viewer['age_pool'] !== $target['age_pool']) {
            return ['status' => 403, 'body' => ['error' => 'Cannot send request to user in different age pool']];
        }

        $blockModel = new BlockModel();
        if ($blockModel->isBlocked((int) $userId, $toUserId)) {
            return ['status' => 403, 'body' => ['error' => 'Cannot send request to this user']];
        }

        $requestModel = new PlayRequestModel();

        // Check duplicate pending request
        if ($requestModel->hasPendingBetween((int) $userId, $toUserId)) {
            return ['status' => 409, 'body' => ['error' => 'Request already pending']];
        }

        // Check limits
        $pendingCount = $requestModel->countPendingOutgoing((int) $userId);
        if ($pendingCount >= 10) {
            return ['status' => 429, 'body' => ['error' => 'Maximum 10 pending outgoing requests']];
        }

        $todayCount = $requestModel->countToday((int) $userId);
        if ($todayCount >= 30) {
            return ['status' => 429, 'body' => ['error' => 'Maximum 30 requests per day']];
        }

        $requestId = $requestModel->create((int) $userId, $toUserId, $message);

        // Create notification for recipient
        $notificationModel = new NotificationModel();
        $notificationModel->create(
            $toUserId,
            'request_received',
            'New play request',
            'Someone wants to play with you.',
            $requestId
        );

        // Analytics
        $analytics = new AnalyticsModel();
        $analytics->record((int) $userId, 'request_sent', null, null, $viewer['age_pool'] ?? '18_plus');

        return [
            'status' => 201,
            'body' => [
                'message' => 'Request sent',
                'request_id' => $requestId,
            ],
        ];
    }

    public function incoming(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $userId = $_SESSION['user_id'] ?? null;

        if (!$userId) {
            return ['status' => 401, 'body' => ['error' => 'Not authenticated']];
        }

        $requestModel = new PlayRequestModel();
        // Expire stale requests before listing
        $requestModel->expireOld();
        $requests = $requestModel->getIncoming((int) $userId);

        return ['body' => ['requests' => $requests]];
    }

    public function outgoing(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $userId = $_SESSION['user_id'] ?? null;

        if (!$userId) {
            return ['status' => 401, 'body' => ['error' => 'Not authenticated']];
        }

        $requestModel = new PlayRequestModel();
        $requests = $requestModel->getOutgoing((int) $userId);

        return ['body' => ['requests' => $requests]];
    }

    public function respond(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $userId = $_SESSION['user_id'] ?? null;

        if (!$userId) {
            return ['status' => 401, 'body' => ['error' => 'Not authenticated']];
        }

        $routeParams = $_GET['_route_params'] ?? [];
        $requestId = $routeParams['id'] ?? null;

        if (!$requestId) {
            return ['status' => 400, 'body' => ['error' => 'Request ID is required']];
        }

        $input = $this->getJsonInput();
        $response = $input['response'] ?? ''; // 'accept' or 'decline'

        if (!in_array($response, ['accept', 'decline'], true)) {
            return ['status' => 400, 'body' => ['error' => 'Response must be accept or decline']];
        }

        $requestModel = new PlayRequestModel();
        $request = $requestModel->findById((int) $requestId);

        if (!$request) {
            return ['status' => 404, 'body' => ['error' => 'Request not found']];
        }

        if ((int) $request['to_user_id'] !== (int) $userId) {
            return ['status' => 403, 'body' => ['error' => 'Not authorized to respond to this request']];
        }

        if ($request['status'] !== 'pending') {
            return ['status' => 409, 'body' => ['error' => 'Request already responded']];
        }
        if (strtotime((string) $request['expires_at']) < time()) {
            $requestModel->lazyExpire((int) $requestId);
            return ['status' => 410, 'body' => ['error' => 'Request has expired']];
        }

        $success = $requestModel->respond((int) $requestId, (int) $userId, $response);

        if (!$success) {
            return ['status' => 400, 'body' => ['error' => 'Failed to respond to request']];
        }

        $notificationModel = new NotificationModel();

        if ($response === 'accept') {
            // Notify requester
            $notificationModel->create(
                $request['from_user_id'],
                'request_accepted',
                'Request accepted',
                'Your play request was accepted.',
                (int) $requestId
            );

            // Analytics
            $analytics = new AnalyticsModel();
            $viewer = $_SESSION['user'] ?? null;
            $analytics->record((int) $userId, 'request_accepted', null, null, $viewer['age_pool'] ?? '18_plus');
        } else {
            $notificationModel->create(
                $request['from_user_id'],
                'request_declined',
                'Request declined',
                'Your play request was declined.',
                (int) $requestId
            );
        }

        return ['body' => ['message' => $response === 'accept' ? 'Request accepted' : 'Request declined']];
    }

    public function cancel(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $userId = $_SESSION['user_id'] ?? null;

        if (!$userId) {
            return ['status' => 401, 'body' => ['error' => 'Not authenticated']];
        }

        $routeParams = $_GET['_route_params'] ?? [];
        $requestId = $routeParams['id'] ?? null;

        if (!$requestId) {
            return ['status' => 400, 'body' => ['error' => 'Request ID is required']];
        }

        $requestModel = new PlayRequestModel();
        $request = $requestModel->findById((int) $requestId);

        if (!$request) {
            return ['status' => 404, 'body' => ['error' => 'Request not found']];
        }

        if ((int) $request['from_user_id'] !== (int) $userId) {
            return ['status' => 403, 'body' => ['error' => 'Not authorized to cancel this request']];
        }

        if ($request['status'] !== 'pending') {
            return ['status' => 409, 'body' => ['error' => 'Request is no longer pending']];
        }
        if (strtotime((string) $request['expires_at']) < time()) {
            $requestModel->lazyExpire((int) $requestId);
            return ['status' => 410, 'body' => ['error' => 'Request has expired']];
        }

        $requestModel->cancel((int) $requestId, (int) $userId);

        return ['body' => ['message' => 'Request cancelled']];
    }

    private function getJsonInput(): array
    {
        $json = file_get_contents('php://input');
        $data = json_decode($json, true);
        return is_array($data) ? $data : [];
    }
}