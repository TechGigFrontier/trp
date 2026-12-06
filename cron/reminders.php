<?php

declare(strict_types=1);

/**
 * Cron stub for overdue task / pass return reminders.
 * Wire in Phase 1+ when Module 1/2 entities exist.
 */

$base = dirname(__DIR__);
require $base . '/vendor/autoload.php';
require $base . '/app/helpers.php';

use App\Core\Config;

Config::load($base);

echo '[' . date('c') . "] reminders stub — nothing to do yet\n";
