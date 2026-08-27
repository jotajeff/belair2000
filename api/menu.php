<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$statement = database()->query(
    'SELECT id, sessao, cor_hex FROM bl_tbSessao WHERE ativo = 1 ORDER BY sessao ASC'
);

jsonResponse(['items' => $statement->fetchAll()]);
