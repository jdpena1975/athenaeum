<?php

declare(strict_types=1);

function db_app_root(): string
{
    if (defined('APP_ROOT')) {
        return APP_ROOT;
    }
    return dirname(__DIR__);
}

function db_config_path(): string
{
    return db_app_root() . '/data/db.config.php';
}

function db_install_lock_path(): string
{
    return db_app_root() . '/data/install.lock';
}

function db_default_sqlite_path(): string
{
    return db_app_root() . '/data/database.sqlite';
}

function db_config_exists(): bool
{
    return is_file(db_config_path());
}

function db_validate_config(array $config): array
{
    $driver = strtolower(trim((string)($config['driver'] ?? 'sqlite')));
    if (!in_array($driver, ['sqlite', 'mysql', 'pgsql'], true)) {
        $driver = 'sqlite';
    }

    $normalized = ['driver' => $driver];

    if ($driver === 'sqlite') {
        $path = trim((string)($config['path'] ?? db_default_sqlite_path()));
        if ($path === '') {
            $path = db_default_sqlite_path();
        }
        $normalized['path'] = $path;
        return $normalized;
    }

    $normalized['host'] = trim((string)($config['host'] ?? '127.0.0.1'));
    $normalized['port'] = (int)($config['port'] ?? ($driver === 'pgsql' ? 5432 : 3306));
    $normalized['database'] = trim((string)($config['database'] ?? ''));
    $normalized['username'] = (string)($config['username'] ?? '');
    $normalized['password'] = (string)($config['password'] ?? '');
    $normalized['charset'] = trim((string)($config['charset'] ?? 'utf8mb4'));

    return $normalized;
}

function db_default_config(): array
{
    return [
        'driver' => 'sqlite',
        'path' => db_default_sqlite_path(),
    ];
}

function db_load_config(): array
{
    $path = db_config_path();
    if (!is_file($path)) {
        return db_default_config();
    }

    $raw = require $path;
    if (!is_array($raw)) {
        return db_default_config();
    }

    return db_validate_config($raw);
}

function db_save_config(array $config): void
{
    $normalized = db_validate_config($config);
    $path = db_config_path();
    $dir = dirname($path);

    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Unable to create config directory: ' . $dir);
    }

    $export = var_export($normalized, true);
    $contents = "<?php\n\nreturn " . $export . ";\n";

    if (file_put_contents($path, $contents, LOCK_EX) === false) {
        throw new RuntimeException('Unable to write DB config file.');
    }
}

function db_build_dsn(array $config): string
{
    $cfg = db_validate_config($config);

    if ($cfg['driver'] === 'sqlite') {
        return 'sqlite:' . $cfg['path'];
    }

    if ($cfg['driver'] === 'pgsql') {
        return sprintf('pgsql:host=%s;port=%d;dbname=%s', $cfg['host'], $cfg['port'], $cfg['database']);
    }

    return sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $cfg['host'], $cfg['port'], $cfg['database'], $cfg['charset']);
}

function db_connect_with_config(array $config): PDO
{
    $cfg = db_validate_config($config);

    if ($cfg['driver'] === 'sqlite') {
        $dir = dirname($cfg['path']);
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException('Unable to create SQLite directory: ' . $dir);
        }
        $username = null;
        $password = null;
    } else {
        if ($cfg['database'] === '') {
            throw new InvalidArgumentException('Database name is required for ' . $cfg['driver'] . '.');
        }
        $username = $cfg['username'];
        $password = $cfg['password'];
    }

    $pdo = new PDO(db_build_dsn($cfg), $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    if ($cfg['driver'] === 'sqlite') {
        $pdo->exec('PRAGMA foreign_keys=ON');
    }

    return $pdo;
}
