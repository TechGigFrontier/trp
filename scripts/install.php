<?php

declare(strict_types=1);

/**
 * Create database (if needed), import schema + seed, set Super Admin password.
 *
 * Usage (from project root):
 *   php scripts/install.php
 *   php scripts/install.php --password="YourSecurePass"
 */

$base = dirname(__DIR__);
require $base . '/vendor/autoload.php';
require $base . '/app/helpers.php';

use App\Core\Config;
use App\Core\Database;

Config::load($base);

$opts = getopt('', ['password::']);
$adminPassword = $opts['password'] ?? 'Admin@12345';

$db = Config::get('db');
$host = $db['host'];
$port = (int) $db['port'];
$name = $db['name'];
$user = $db['user'];
$pass = $db['pass'];
$charset = $db['charset'] ?? 'utf8mb4';

echo "Connecting to MySQL at {$host}:{$port} ...\n";

$pdo = new PDO(
    sprintf('mysql:host=%s;port=%d;charset=%s', $host, $port, $charset),
    $user,
    $pass,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$pdo->exec(
    sprintf(
        'CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
        str_replace('`', '``', $name)
    )
);
$pdo->exec('USE `' . str_replace('`', '``', $name) . '`');

foreach (['001_schema.sql', '002_seed.sql'] as $file) {
    $path = $base . DIRECTORY_SEPARATOR . 'sql' . DIRECTORY_SEPARATOR . $file;
    echo "Importing {$file} ...\n";
    $sql = file_get_contents($path);
    if ($sql === false) {
        throw new RuntimeException('Cannot read ' . $path);
    }
    $pdo->exec($sql);
}

$hash = password_hash($adminPassword, PASSWORD_BCRYPT);
$stmt = $pdo->prepare(
    'UPDATE users SET password_hash = ? WHERE tenant_id = 1 AND email = ?'
);
$stmt->execute([$hash, 'admin@vimascope.local']);

// Ensure Super Admin role assignment
$pdo->exec(
    "INSERT IGNORE INTO user_roles (user_id, role_id)
     SELECT u.id, r.id FROM users u
     JOIN roles r ON r.tenant_id = u.tenant_id AND r.slug = 'super_admin'
     WHERE u.email = 'admin@vimascope.local' AND u.tenant_id = 1"
);

echo "Done.\n";
echo "Login: admin@vimascope.local / {$adminPassword}\n";
echo "URL:   " . Config::get('app_url') . "/login\n";

// Smoke-check PDO via app wrapper
Database::fetch('SELECT COUNT(*) AS c FROM tenants');
echo "App DB connection OK.\n";
