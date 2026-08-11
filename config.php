<?php

declare(strict_types=1);

/**
 * Configuración central. Railway inyecta estas variables en tiempo de ejecución;
 * ninguna contraseña se guarda en el repositorio.
 */

function env(string $key, ?string $default = null): ?string
{
    $value = getenv($key);
    return $value === false || $value === '' ? $default : $value;
}

date_default_timezone_set(env('APP_TIMEZONE', 'America/Mexico_City') ?? 'America/Mexico_City');

function databaseConfig(): array
{
    $url = env('MYSQL_URL') ?? env('DATABASE_URL');
    if ($url) {
        $parts = parse_url($url);
        if (is_array($parts) && isset($parts['host'])) {
            return [
                'host' => (string) $parts['host'],
                'port' => (int) ($parts['port'] ?? 3306),
                'database' => ltrim((string) ($parts['path'] ?? ''), '/'),
                'username' => rawurldecode((string) ($parts['user'] ?? 'root')),
                'password' => rawurldecode((string) ($parts['pass'] ?? '')),
            ];
        }
    }

    return [
        'host' => env('MYSQLHOST', env('DB_HOST', '127.0.0.1')),
        'port' => (int) (env('MYSQLPORT', env('DB_PORT', '3306')) ?? '3306'),
        'database' => env('MYSQLDATABASE', env('DB_NAME', 'railway')),
        'username' => env('MYSQLUSER', env('DB_USER', 'root')),
        'password' => env('MYSQLPASSWORD', env('DB_PASSWORD', '')),
    ];
}

function db(): PDO
{
    static $connection = null;
    if ($connection instanceof PDO) {
        return $connection;
    }

    $config = databaseConfig();
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $config['host'],
        $config['port'],
        $config['database']
    );

    $connection = new PDO($dsn, $config['username'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 8,
    ]);

    return $connection;
}

function isHttpsRequest(): bool
{
    $forwarded = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
    return $forwarded === 'https' || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
}

function startAppSession(string $name = 'galaxy_session'): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_name($name);
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => isHttpsRequest(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function h(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function publicCsrfToken(): string
{
    if (empty($_SESSION['public_csrf'])) {
        $_SESSION['public_csrf'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['public_csrf'];
}

function validPublicCsrf(string $token): bool
{
    $known = (string) ($_SESSION['public_csrf'] ?? '');
    return $known !== '' && hash_equals($known, $token);
}
