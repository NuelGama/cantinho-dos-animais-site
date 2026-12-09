<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $localConfig = dirname(__DIR__) . '/config/database.local.php';
    $configFile = is_file($localConfig) ? $localConfig : dirname(__DIR__) . '/config/database.example.php';
    if (!is_file($configFile)) throw new RuntimeException('Arquivo de configuração do MySQL não encontrado.');

    $config = require $configFile;
    foreach (['host', 'database', 'username'] as $key) {
        if (empty($config[$key])) {
            throw new RuntimeException('Configure CANTINHO_DB_HOST, CANTINHO_DB_NAME e CANTINHO_DB_USER ou preencha config/database.local.php.');
        }
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $config['host'],
        $config['port'] ?? '3306',
        $config['database'],
        $config['charset'] ?? 'utf8mb4'
    );

    $pdo = new PDO($dsn, $config['username'], $config['password'] ?? '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci',
    ]);

    return $pdo;
}

function database_ready(): bool
{
    try {
        db()->query('SELECT 1');
        return true;
    } catch (Throwable) {
        return false;
    }
}
