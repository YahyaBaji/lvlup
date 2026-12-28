<?php
// backend/src/models/HealthModel.php

declare(strict_types=1);

namespace App\Models;

use PDO;

class HealthModel
{
    public function check(): array
    {
        try {
            $db = \getDatabase();
            $stmt = $db->query('SELECT 1');
            $stmt->fetch();

            return [
                'status' => 'ok',
                'database' => 'connected',
                'timestamp' => date('c'),
            ];
        } catch (\Throwable $e) {
            return [
                'status' => 'error',
                'database' => 'disconnected',
                'error' => $e->getMessage(),
            ];
        }
    }
}