<?php
// backend/src/controllers/ReportController.php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\ReportModel;
use App\Models\UserModel;
use App\Models\AnalyticsModel;

class ReportController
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
        $reportedId = $input['reported_id'] ?? null;
        $reason = $input['reason'] ?? '';
        $description = $input['description'] ?? null;
        $chatMessageId = $input['chat_message_id'] ?? null;

        $fixedReasons = ['harassment', 'hate_speech', 'cheating', 'inappropriate_content', 'scam', 'other'];

        if (!$reportedId || !is_numeric($reportedId) || !in_array($reason, $fixedReasons, true)) {
            return ['status' => 400, 'body' => ['error' => 'Valid user ID and reason are required']];
        }
        if ($description !== null && (!is_string($description) || mb_strlen($description) > 1000)) {
            return ['status' => 400, 'body' => ['error' => 'Invalid description']];
        }
        if ($chatMessageId !== null && !is_numeric($chatMessageId)) {
            return ['status' => 400, 'body' => ['error' => 'Invalid chat message ID']];
        }
        $chatMessageId = $chatMessageId !== null ? (int) $chatMessageId : null;

        $reportedId = (int) $reportedId;

        if ($reportedId === (int) $userId) {
            return ['status' => 400, 'body' => ['error' => 'Cannot report yourself']];
        }

        $userModel = new UserModel();
        $target = $userModel->findById($reportedId);
        if (!$target) {
            return ['status' => 404, 'body' => ['error' => 'User not found']];
        }

        $reportModel = new ReportModel();
        $reportId = $reportModel->create((int) $userId, $reportedId, $reason, $description, $chatMessageId);

        // Check if this triggers a flag (3+ reports from different users in 7 days)
        $reportCount = $reportModel->countReportsByTargetInWindow($reportedId, 7);

        // Analytics
        $analytics = new AnalyticsModel();
        $viewer = $_SESSION['user'] ?? null;
        $analytics->record((int) $userId, 'report_submitted', null, null, $viewer['age_pool'] ?? '18_plus');

        return [
            'status' => 201,
            'body' => [
                'message' => 'Report submitted',
                'report_id' => $reportId,
                'flagged' => $reportCount >= 3,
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