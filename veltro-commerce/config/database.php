<?php

declare(strict_types=1);

require_once __DIR__ . '/env.php';

$driver  = strtolower(env('DB_DRIVER', 'mysql'));
$host    = env('DB_HOST', '127.0.0.1');
$port    = env('DB_PORT', '3306');
$banco   = env('DB_NAME', 'veltro_commerce');
$usuario = env('DB_USER', 'root');
$senha   = env('DB_PASS', '');
$charset = env('DB_CHARSET', 'utf8mb4');

try {
    if ($driver === 'sqlite') {
        $sqliteRel = env('DB_SQLITE_PATH', 'database/veltro_demo.sqlite');
        $sqlitePath = str_starts_with($sqliteRel, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/', $sqliteRel)
            ? $sqliteRel
            : dirname(__DIR__) . '/' . ltrim($sqliteRel, '/\\');

        $novoBanco = !is_file($sqlitePath) || filesize($sqlitePath) === 0;
        $dir = dirname($sqlitePath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $pdo = new PDO(
            'sqlite:' . $sqlitePath,
            null,
            null,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
        $pdo->exec('PRAGMA foreign_keys = ON;');

        if ($novoBanco) {
            $seedFile = dirname(__DIR__) . '/database/demo_sqlite.sql';
            if (is_file($seedFile)) {
                $sql = file_get_contents($seedFile);
                if ($sql !== false) {
                    $pdo->exec($sql);
                }
            }
        }
    } else {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $host,
            $port,
            $banco,
            $charset
        );

        $pdo = new PDO(
            $dsn,
            $usuario,
            $senha,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    }
} catch (Throwable $erro) {
    error_log('Database connection error: ' . $erro->getMessage());
    if (!empty($veltroPermitirSemBanco)) {
        $pdo = null;
        return;
    }
    http_response_code(500);
    exit('Erro ao conectar ao banco de dados. Verifique suas configurações em .env.');
}
