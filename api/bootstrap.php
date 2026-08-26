<?php
declare(strict_types=1);

function loadEnv(string $path): array
{
    if (!is_readable($path)) return [];
    $values = [];
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || substr($line, 0, 1) === '#' || strpos($line, '=') === false) continue;
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        if ($key !== '') $values[$key] = trim($value);
    }
    return $values;
}

const ENV_FILE = __DIR__ . '/../.env';
/** @var array<string, string> */
$env = loadEnv(ENV_FILE);

function database(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    global $env;
    foreach (['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS'] as $key) {
        if (!array_key_exists($key, $env) || ($key !== 'DB_PASS' && $env[$key] === '')) {
            throw new RuntimeException("Variável {$key} não encontrada em " . ENV_FILE . '.');
        }
    }

    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $env['DB_HOST'], $env['DB_NAME']);
    $pdo = new PDO($dsn, $env['DB_USER'], $env['DB_PASS'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}

function jsonResponse(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

register_shutdown_function(static function (): void {
    $error = error_get_last();
    if (!$error || !in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) return;
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
    }
    error_log($error['message'] . ' in ' . $error['file'] . ':' . $error['line']);
    echo json_encode(['error' => 'Erro interno na API de produtos.'], JSON_UNESCAPED_UNICODE);
});

set_exception_handler(static function (Throwable $exception): void {
    error_log($exception->getMessage());
    jsonResponse(['error' => 'Não foi possível consultar os produtos agora.'], 500);
});
