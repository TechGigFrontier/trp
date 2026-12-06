<?php
/** @var string $tenantName */
/** @var string|null $error */
/** @var string $email */
/** @var string $csrf */
?>
<section class="login-card">
    <p class="eyebrow">White-label ops ERP</p>
    <h1><?= e($tenantName) ?></h1>
    <p class="muted">Sign in to your workspace</p>

    <?php if (!empty($error)): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('/login')) ?>" class="stack">
        <?= $csrf ?>
        <label>
            <span>Email</span>
            <input type="email" name="email" value="<?= e($email) ?>" required autocomplete="username" autofocus>
        </label>
        <label>
            <span>Password</span>
            <input type="password" name="password" required autocomplete="current-password" minlength="6">
        </label>
        <button type="submit" class="btn btn-primary">Sign in</button>
    </form>
</section>
