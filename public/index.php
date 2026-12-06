<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/vendor/autoload.php';
require BASE_PATH . '/app/helpers.php';

$app = new App\Core\App(BASE_PATH);
$router = $app->router();
require BASE_PATH . '/app/routes.php';
$app->run();
