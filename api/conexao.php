<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

try {
    database()->query('SELECT 1');
    jsonResponse([
        'ok' => true,
        'message' => 'Conexão com o banco realizada com sucesso.',
        'database' => $env['DB_NAME'] ?? null,
    ]);
} catch (Throwable $exception) {
    error_log('Teste de conexão: ' . $exception->getMessage());
    jsonResponse([
        'ok' => false,
        'message' => 'Não foi possível conectar ao banco de dados.',
    ], 500);
}
