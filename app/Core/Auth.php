<?php

declare(strict_types=1);

namespace App\Core;

final class Auth
{
    private const SESSION_USER = 'auth_user_id';
    private const SESSION_TENANT = 'auth_tenant_id';

    /** @var array<string, mixed>|null */
    private static ?array $user = null;

    /** @var list<string> */
    private static array $permissions = [];

    /** @var list<string> */
    private static array $roles = [];

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $name = (string) Config::get('session.name', 'trp_session');
        $lifetime = (int) Config::get('session.lifetime', 7200);

        session_name($name);
        session_set_cookie_params([
            'lifetime' => $lifetime,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        ]);
        session_start();
    }

    public static function attempt(string $email, string $password): bool
    {
        $user = Database::fetch(
            'SELECT * FROM users WHERE tenant_id = ? AND email = ? AND is_active = 1 LIMIT 1',
            [Tenant::id(), strtolower(trim($email))]
        );

        if ($user === null || !password_verify($password, (string) $user['password_hash'])) {
            return false;
        }

        self::loginUser($user);
        return true;
    }

    /** @param array<string, mixed> $user */
    public static function loginUser(array $user): void
    {
        self::startSession();
        session_regenerate_id(true);
        $_SESSION[self::SESSION_USER] = (int) $user['id'];
        $_SESSION[self::SESSION_TENANT] = (int) $user['tenant_id'];
        self::$user = $user;
        self::loadRolesAndPermissions((int) $user['id']);
        Database::query('UPDATE users SET last_login_at = NOW() WHERE id = ?', [(int) $user['id']]);
    }

    public static function logout(): void
    {
        self::startSession();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', (bool) $params['secure'], (bool) $params['httponly']);
        }
        session_destroy();
        self::$user = null;
        self::$permissions = [];
        self::$roles = [];
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    /** @return array<string, mixed>|null */
    public static function user(): ?array
    {
        if (self::$user !== null) {
            return self::$user;
        }

        self::startSession();
        $userId = $_SESSION[self::SESSION_USER] ?? null;
        $tenantId = $_SESSION[self::SESSION_TENANT] ?? null;

        if (!$userId || !$tenantId || (int) $tenantId !== Tenant::id()) {
            return null;
        }

        $user = Database::fetch(
            'SELECT * FROM users WHERE id = ? AND tenant_id = ? AND is_active = 1 LIMIT 1',
            [(int) $userId, Tenant::id()]
        );

        if ($user === null) {
            return null;
        }

        self::$user = $user;
        self::loadRolesAndPermissions((int) $user['id']);
        return self::$user;
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user ? (int) $user['id'] : null;
    }

    /** @return list<string> */
    public static function roles(): array
    {
        self::user();
        return self::$roles;
    }

    /** @return list<string> */
    public static function permissions(): array
    {
        self::user();
        return self::$permissions;
    }

    public static function hasRole(string $role): bool
    {
        return in_array($role, self::roles(), true);
    }

    public static function can(string $permission): bool
    {
        if (in_array('super_admin', self::roles(), true)) {
            return true;
        }
        return in_array($permission, self::permissions(), true) || in_array('*', self::permissions(), true);
    }

    /**
     * Resolve user from Bearer API token (mobile-ready).
     */
    public static function attemptApiToken(string $token): bool
    {
        $hash = hash('sha256', $token);
        $row = Database::fetch(
            'SELECT t.id AS token_id, u.id, u.tenant_id, u.email, u.name, u.password_hash, u.is_active, u.last_login_at
             FROM api_tokens t
             INNER JOIN users u ON u.id = t.user_id
             WHERE t.token_hash = ? AND t.tenant_id = ? AND u.is_active = 1
               AND (t.expires_at IS NULL OR t.expires_at > NOW())
             LIMIT 1',
            [$hash, Tenant::id()]
        );

        if ($row === null) {
            return false;
        }

        Database::query('UPDATE api_tokens SET last_used_at = NOW() WHERE id = ?', [(int) $row['token_id']]);

        $user = [
            'id' => (int) $row['id'],
            'tenant_id' => (int) $row['tenant_id'],
            'email' => $row['email'],
            'name' => $row['name'],
            'password_hash' => $row['password_hash'],
            'is_active' => $row['is_active'],
            'last_login_at' => $row['last_login_at'] ?? null,
        ];

        self::$user = $user;
        self::loadRolesAndPermissions((int) $user['id']);
        return true;
    }

    public static function issueApiToken(int $userId, ?string $name = 'mobile', ?\DateTimeInterface $expires = null): string
    {
        $plain = bin2hex(random_bytes(32));
        Database::query(
            'INSERT INTO api_tokens (tenant_id, user_id, name, token_hash, expires_at, created_at)
             VALUES (?, ?, ?, ?, ?, NOW())',
            [
                Tenant::id(),
                $userId,
                $name,
                hash('sha256', $plain),
                $expires?->format('Y-m-d H:i:s'),
            ]
        );
        return $plain;
    }

    private static function loadRolesAndPermissions(int $userId): void
    {
        $roleRows = Database::fetchAll(
            'SELECT r.slug FROM roles r
             INNER JOIN user_roles ur ON ur.role_id = r.id
             WHERE ur.user_id = ? AND r.tenant_id = ?',
            [$userId, Tenant::id()]
        );
        self::$roles = array_values(array_map(static fn(array $r): string => (string) $r['slug'], $roleRows));

        $permRows = Database::fetchAll(
            'SELECT DISTINCT p.slug FROM permissions p
             INNER JOIN role_permissions rp ON rp.permission_id = p.id
             INNER JOIN user_roles ur ON ur.role_id = rp.role_id
             WHERE ur.user_id = ?',
            [$userId]
        );
        self::$permissions = array_values(array_map(static fn(array $p): string => (string) $p['slug'], $permRows));
    }
}
