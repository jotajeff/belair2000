<?php

declare(strict_types=1);

const ENV_FILE = __DIR__ . '/../.env';

/**
 * Carrega variáveis do .env (formato KEY=VALUE, sem aspas e sem comentários #).
 */
function load_env(string $file): array
{
    if (!is_readable($file)) {
        return [];
    }

    $vars = [];

    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);

        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }

        [$key, $value] = array_pad(explode('=', $line, 2), 2, '');
        $vars[trim($key)] = trim($value);
    }

    return $vars;
}

/**
 * Retorna a conexão PDO com o MySQL (singleton).
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $env = load_env(ENV_FILE);

    foreach (['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS'] as $key) {
        if (empty($env[$key])) {
            throw new RuntimeException("Variável '$key' não encontrada em " . ENV_FILE);
        }
    }

    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $env['DB_HOST'], $env['DB_NAME']);

    $pdo = new PDO($dsn, $env['DB_USER'], $env['DB_PASS'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    return $pdo;
}