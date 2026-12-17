<?php
declare(strict_types=1);

/**
 * Local PDO bootstrap for the storefront.
 * M7 should review and align this with the final shared security/PDO component.
 */
function db_connection(): PDO
{
    static $connection = null;
    if ($connection instanceof PDO) {
        return $connection;
    }

    $localPath = __DIR__ . '/local.php';
    $local = is_file($localPath) ? require $localPath : [];
    if (!is_array($local)) {
        $local = [];
    }

    $env = static function (string $key, ?string $default = null): ?string {
        $value = getenv($key);
        return $value === false ? $default : $value;
    };

    $host = (string) ($local['host'] ?? $env('DB_HOST', '127.0.0.1'));
    $port = (int) ($local['port'] ?? $env('DB_PORT', '3306'));
    $name = (string) ($local['database'] ?? $env('DB_NAME', 'jejaksarawak'));
    $user = (string) ($local['username'] ?? $env('DB_USER', 'root'));
    $pass = (string) ($local['password'] ?? $env('DB_PASSWORD', ''));
    $charset = (string) ($local['charset'] ?? $env('DB_CHARSET', 'utf8mb4'));
    $environment = strtolower((string) ($local['environment'] ?? $env('APP_ENV', 'local')));

    if (!preg_match('/^[a-z0-9_]+$/i', $charset)) {
        $charset = 'utf8mb4';
    }
    if ($environment === 'production' && ($user === '' || $pass === '')) {
        throw new RuntimeException('Production database credentials must be configured using environment variables.');
    }

    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $name, $charset);

    try {
        $connection = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ]);
    } catch (PDOException $exception) {
        throw new RuntimeException(
            'Unable to connect to MariaDB. Check config/local.php or the DB_* environment variables.',
            0,
            $exception
        );
    }

    return $connection;
}
