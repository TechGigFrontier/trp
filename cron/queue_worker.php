<?php

declare(strict_types=1);

/**
 * Cron entry: process pending jobs from the `jobs` table.
 * Blaze: schedule every minute → php /path/to/cron/queue_worker.php
 *
 * Phase 0: stub that claims due jobs and marks unknown types failed.
 */

$base = dirname(__DIR__);
require $base . '/vendor/autoload.php';
require $base . '/app/helpers.php';

use App\Core\Config;
use App\Core\Database;

Config::load($base);

$limit = 20;
$rows = Database::fetchAll(
    "SELECT * FROM jobs
     WHERE completed_at IS NULL AND failed_at IS NULL
       AND available_at <= NOW()
       AND (reserved_at IS NULL OR reserved_at < DATE_SUB(NOW(), INTERVAL 15 MINUTE))
     ORDER BY id ASC
     LIMIT {$limit}"
);

if ($rows === []) {
    echo '[' . date('c') . "] queue empty\n";
    exit(0);
}

foreach ($rows as $job) {
    $id = (int) $job['id'];
    Database::query('UPDATE jobs SET reserved_at = NOW(), attempts = attempts + 1 WHERE id = ?', [$id]);

    try {
        $type = (string) $job['job_type'];
        // Phase 0: no handlers yet
        throw new RuntimeException('No handler registered for job_type: ' . $type);
    } catch (Throwable $e) {
        Database::query(
            'UPDATE jobs SET failed_at = NOW(), last_error = ?, reserved_at = NULL WHERE id = ?',
            [mb_substr($e->getMessage(), 0, 2000), $id]
        );
        echo '[' . date('c') . "] job #{$id} failed: {$e->getMessage()}\n";
    }
}
