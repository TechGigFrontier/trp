<?php /** @var string $content */ /** @var string $title */ /** @var string $tenantName */ /** @var string $primaryColor */ ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Sign in') ?> · <?= e($tenantName ?? 'Ops ERP') ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <style>:root { --brand: <?= e($primaryColor ?? '#1f4b7a') ?>; }</style>
</head>
<body class="guest">
<main class="guest-shell">
    <?= $content ?>
</main>
</body>
</html>
