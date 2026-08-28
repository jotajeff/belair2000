<?php

declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

$uf = strtoupper(trim((string) ($_GET['uf'] ?? '')));

if ($uf !== '' && preg_match('/^[A-Z]{2}$/', $uf) !== 1) {
    jsonResponse(['error' => 'UF inválida. Use o código com duas letras (ex.: SP).'], 400);
}

if ($uf !== '') {
    $statement = database()->prepare(
        'SELECT id, estado, uf, regiao, empresa, representante, email, contatos
         FROM bl_tbRepresentante
         WHERE ativo = 1 AND uf = :uf
         ORDER BY empresa ASC'
    );
    $statement->execute(['uf' => $uf]);
    jsonResponse(['items' => $statement->fetchAll()]);
}

$statement = database()->query(
    'SELECT id, estado, uf, regiao, empresa, representante, email, contatos
     FROM bl_tbRepresentante
     WHERE ativo = 1
     ORDER BY uf, empresa ASC'
);

jsonResponse(['items' => $statement->fetchAll()]);