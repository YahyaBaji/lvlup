<?php
// backend/src/controllers/NotificationController.php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\NotificationModel;

class NotificationController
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

        $notificationModel = new NotificationModel();
        $notifications = $notificationModel->listForUser((int) $userId);
        $unreadCount = $notificationModel->countUnread((int) $userId);

        return [
            'body' => [
                'notifications' => $notifications,
                'unread_count' => $unreadCount,
            ],
        ];
    }

    public function markRead(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $userId = $_SESSION['user_id'] ?? null;

        if (!$userId) {
            return ['status' => 401, 'body' => ['error' => 'Not authenticated']];
        }

        $routeParams = $_GET['_route_params'] ?? [];
        $notificationId = $routeParams['id'] ?? null;

        if (!$notificationId) {
            return ['status' => 400, 'body' => ['error' => 'Notification ID is required']];
        }

        $notificationModel = new NotificationModel();
        $notificationModel->markRead((int) $notificationId, (int) $userId);

        return ['body' => ['message' => 'Notification marked as read']];
    }

    public function markAllRead(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $userId = $_SESSION['user_id'] ?? null;

        if (!$userId) {
            return ['status' => 401, 'body' => ['error' => 'Not authenticated']];
        }

        $notificationModel = new NotificationModel();
        $notificationModel->markAllRead((int) $userId);

        return ['body' => ['message' => 'All notifications marked as read']];
    }
}