<?php
/** @var array<string, mixed>|null $user */
/** @var list<string> $roles */
/** @var list<string> $permissions */
?>
<section class="panel">
    <h1>Dashboard</h1>
    <p class="muted">Phase 0 skeleton is running. Modules will appear here as they are built.</p>

    <div class="stats">
        <div>
            <h2>Signed in as</h2>
            <p><?= e($user['name'] ?? '') ?> &lt;<?= e($user['email'] ?? '') ?>&gt;</p>
        </div>
        <div>
            <h2>Roles</h2>
            <p><?= e(implode(', ', $roles) ?: '—') ?></p>
        </div>
        <div>
            <h2>Permissions</h2>
            <p class="small"><?= e(implode(', ', $permissions) ?: '—') ?></p>
        </div>
    </div>
</section>
