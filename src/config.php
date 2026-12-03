<?php
declare(strict_types=1);

function env_value(string $key, ?string $default = null): ?string
{
    $value = getenv($key);
    return $value === false ? $default : $value;
}

function app_config(): array
{
    static $config;
    if ($config !== null) {
        return $config;
    }

    $appKey = env_value('APP_KEY', '');
    if (strlen($appKey) < 32) {
        throw new RuntimeException('APP_KEY must contain at least 32 characters.');
    }

    $config = [
        'environment' => env_value('APP_ENV', 'production'),
        'app_key' => $appKey,
        'dsn' => env_value('DB_DSN', ''),
        'db_user' => env_value('DB_USER', ''),
        'db_password' => env_value('DB_PASSWORD', ''),
        'secure_cookie' => env_value('SESSION_SECURE_COOKIE', '1') === '1',
        'login_max_failures' => max(3, (int) env_value('LOGIN_MAX_FAILURES', '5')),
        'login_lock_minutes' => max(1, (int) env_value('LOGIN_LOCK_MINUTES', '15')),
    ];

    if ($config['dsn'] === '') {
        throw new RuntimeException('DB_DSN is not configured.');
    }
    return $config;
}
