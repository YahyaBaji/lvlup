<?php
// backend/setup-db.php
// Run migrations and seed data on an empty database.
// Usage: php setup-db.php [--reset]

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/config/database.php';

$reset = isset($argv) && in_array('--reset', $argv, true);
$failures = 0;

$db = \getDatabase();

if ($reset) {
    // Drop all tables in dependency order
    $tables = [
        'analytics_events', 'moderation_actions', 'blocked_terms', 'blocks', 'reports',
        'notifications', 'messages', 'matches', 'play_requests', 'availability',
        'quiz_answers', 'quiz_options', 'quiz_questions', 'user_games', 'user_languages',
        'profiles', 'users', 'rank_bands', 'games', 'languages', 'rate_limits', 'sessions',
    ];

    $db->exec('SET FOREIGN_KEY_CHECKS = 0');
    foreach ($tables as $table) {
        $db->exec("DROP TABLE IF EXISTS $table");
    }
    $db->exec('SET FOREIGN_KEY_CHECKS = 1');

    echo "All tables dropped.\n";
}

// Read and execute migration files
$migrationDir = __DIR__ . '/migrations';
$files = scandir($migrationDir);
sort($files);

foreach ($files as $file) {
    if (!str_ends_with($file, '.sql')) {
        continue;
    }

    $path = $migrationDir . '/' . $file;
    $sql = file_get_contents($path);

    // Split on semicolons (naive but works for our schema)
    $statements = array_map('trim', explode(';', $sql));
    foreach ($statements as $statement) {
        if ($statement === '') {
            continue;
        }
        try {
            $db->exec($statement);
        } catch (\Throwable $e) {
            $failures++;
            echo "ERROR in $file: " . $e->getMessage() . "\n";
        }
    }

    echo "Applied migration: $file\n";
}

// Seed data
$seedDir = __DIR__ . '/seeds';
$seedFiles = scandir($seedDir);
sort($seedFiles);

foreach ($seedFiles as $file) {
    if (!str_ends_with($file, '.sql')) {
        continue;
    }

    $path = $seedDir . '/' . $file;
    $sql = file_get_contents($path);

    $statements = array_map('trim', explode(';', $sql));
    foreach ($statements as $statement) {
        if ($statement === '') {
            continue;
        }
        try {
            $db->exec($statement);
        } catch (\Throwable $e) {
            $failures++;
            echo "ERROR in $file: " . $e->getMessage() . "\n";
        }
    }

    echo "Applied seed: $file\n";
}

if ($failures > 0) {
    echo "Database setup completed with $failures error(s).\n";
    exit(1);
}

echo "Database setup complete.\n";