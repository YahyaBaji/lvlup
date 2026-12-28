<?php
// backend/src/controllers/HealthController.php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\HealthModel;

class HealthController
{
    public function handle(): array
    {
        $model = new HealthModel();
        $result = $model->check();
        return [
            'status' => ($result['status'] ?? '') === 'ok' ? 200 : 503,
            'body' => $result,
        ];
    }
}