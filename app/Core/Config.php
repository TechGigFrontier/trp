<?php

declare(strict_types=1);

namespace App\Core;

final class Config
{
    /** @var array<string, mixed> */
    private static array $env = [];

    /** @var array<string, mixed> */
    private static array $app = [];

    public static function load(string $basePath): void
    {
        $envFile = $basePath . DIRECTORY_SEPARATOR . '.env.php';
        if (!is_file($envFile)) {
            throw new \RuntimeException('.env.php missing. Copy .env.example.php to .env.php');
        }

        self::$env = require $envFile;
        $appFile = $basePath . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'app.php';
        self::$app = is_file($appFile) ? require $appFile : [];
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $segments = explode('.', $key);
        $value = self::$env;

        foreach ($segments as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                // Fall back to app.php for non-env keys like timezone
                $value = self::$app;
                foreach ($segments as $seg) {
                    if (!is_array($value) || !array_key_exists($seg, $value)) {
                        return $default;
                    }
                    $value = $value[$seg];
                }
                return $value;
            }
            $value = $value[$segment];
        }

        return $value;
    }

    public static function env(string $key, mixed $default = null): mixed
    {
        return self::get($key, $default);
    }

    /** @return array<string, mixed> */
    public static function all(): array
    {
        return self::$env;
    }
}
