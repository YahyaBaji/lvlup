<?php
// backend/src/controllers/AnalyticsController.php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\AnalyticsModel;

class AnalyticsController
{
    public function record(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $userId = $_SESSION['user_id'] ?? null;

        if (!$userId) {
            return ['status' => 401, 'body' => ['error' => 'Not authenticated']];
        }

        $input = $this->getJsonInput();
        $eventName = $input['event_name'] ?? '';
        $game = $input['game'] ?? null;
        $language = $input['language'] ?? null;

        // Client-side analytics may only record UI events, not server-side funnel events
        $allowedEvents = ['page_view', 'feed_viewed', 'filter_applied', 'profile_viewed', 'quiz_completed', 'onboarding_step_viewed'];
        if (!is_string($eventName) || !in_array($eventName, $allowedEvents, true)) {
            return ['status' => 400, 'body' => ['error' => 'Invalid event name']];
        }
        if ($game !== null && (!is_string($game) || strlen($game) > 50)) {
            return ['status' => 400, 'body' => ['error' => 'Invalid game']];
        }
        if ($language !== null && (!is_string($language) || strlen($language) > 2)) {
            return ['status' => 400, 'body' => ['error' => 'Invalid language']];
        }

        $user = $_SESSION['user'] ?? null;
        $agePool = $user['age_pool'] ?? '18_plus';

        $analyticsModel = new AnalyticsModel();
        $analyticsModel->record((int) $userId, $eventName, $game, $language, $agePool);

        return ['body' => ['message' => 'Event recorded']];
    }

    private function getJsonInput(): array
    {
        $json = file_get_contents('php://input');
        $data = json_decode($json, true);
        return is_array($data) ? $data : [];
    }
}