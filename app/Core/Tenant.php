<?php

declare(strict_types=1);

namespace App\Core;

final class Tenant
{
    /** @var array<string, mixed>|null */
    private static ?array $current = null;

    /** @var array<string, mixed> */
    private static array $settings = [];

    public static function resolve(Request $request): void
    {
        $host = $request->host();
        // Strip port for local XAMPP (localhost:80)
        $hostNoPort = explode(':', $host)[0];

        $tenant = Database::fetch(
            'SELECT * FROM tenants WHERE (domain = ? OR domain = ? OR subdomain = ?) AND is_active = 1 LIMIT 1',
            [$host, $hostNoPort, $hostNoPort]
        );

        if ($tenant === null) {
            $slug = (string) Config::get('default_tenant_slug', 'vimascope');
            $tenant = Database::fetch(
                'SELECT * FROM tenants WHERE slug = ? AND is_active = 1 LIMIT 1',
                [$slug]
            );
        }

        if ($tenant === null) {
            throw new \RuntimeException('No active tenant found for host: ' . $host);
        }

        self::$current = $tenant;
        self::loadSettings((int) $tenant['id']);
    }

    private static function loadSettings(int $tenantId): void
    {
        $rows = Database::fetchAll(
            'SELECT setting_key, setting_value FROM tenant_settings WHERE tenant_id = ?',
            [$tenantId]
        );
        self::$settings = [];
        foreach ($rows as $row) {
            self::$settings[(string) $row['setting_key']] = $row['setting_value'];
        }
    }

    /** @return array<string, mixed> */
    public static function current(): array
    {
        if (self::$current === null) {
            throw new \RuntimeException('Tenant not resolved');
        }
        return self::$current;
    }

    public static function id(): int
    {
        return (int) self::current()['id'];
    }

    public static function setting(string $key, mixed $default = null): mixed
    {
        return self::$settings[$key] ?? $default;
    }

    /** @return array<string, mixed> */
    public static function settings(): array
    {
        return self::$settings;
    }

    public static function name(): string
    {
        return (string) (self::setting('app_name') ?? self::current()['name'] ?? Config::get('app_name', 'Ops ERP'));
    }

    public static function primaryColor(): string
    {
        return (string) self::setting('primary_color', '#1f4b7a');
    }
}
