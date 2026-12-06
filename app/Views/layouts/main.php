<?php
/** @var string $content */
/** @var string $title */
/** @var string $tenantName */
/** @var string $primaryColor */
/** @var array<string, mixed>|null $user */
use App\Core\Csrf;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Dashboard') ?> · <?= e($tenantName ?? 'Ops ERP') ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <style>:root { --brand: <?= e($primaryColor ?? '#1f4b7a') ?>; }</style>
</head>
<body>
<header class="topbar">
    <div class="brand"><?= e($tenantName ?? 'Ops ERP') ?></div>
    <nav class="topnav">
        <a href="<?= e(url('/dashboard')) ?>">Dashboard</a>
    </nav>
    <div class="userbox">
        <span><?= e($user['name'] ?? '') ?></span>
        <form method="post" action="<?= e(url('/logout')) ?>" class="inline">
            <?= Csrf::field() ?>
            <button type="submit" class="btn btn-ghost">Sign out</button>
        </form>
    </div>
</header>
<main class="page">
    <?= $content ?>
</main>
</body>
</html>
