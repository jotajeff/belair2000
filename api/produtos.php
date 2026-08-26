<?php

declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

$query = trim((string) ($_GET['q'] ?? ''));
$sessao = filter_input(INPUT_GET, 'sessao', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$queryLength = function_exists('mb_strlen') ? mb_strlen($query) : strlen($query);
if ($queryLength > 100) $query = function_exists('mb_substr') ? mb_substr($query, 0, 100) : substr($query, 0, 100);

if ($sessao) {
    $statement = database()->prepare(
        'SELECT id, numero_belair, numero_oem, montadora, descricao, aplicacao
         FROM bl_tbProduto
         WHERE ativo = 1 AND sessao = :sessao
         ORDER BY  numero_belair ASC'
    );
    $statement->execute(['sessao' => $sessao]);
    jsonResponse(['items' => $statement->fetchAll()]);
}

if ($query === '') jsonResponse(['items' => []]);

$statement = database()->prepare(
    'SELECT id, numero_belair, numero_oem, montadora, descricao, aplicacao
     FROM bl_tbProduto
     WHERE ativo = 1 AND (descricao LIKE :descricao OR aplicacao LIKE :aplicacao)
     ORDER BY numero_belair ASC LIMIT 5'
);
$like = '%' . $query . '%';
$statement->execute([
    'descricao' => $like,
    'aplicacao' => $like,
]);
jsonResponse(['items' => $statement->fetchAll()]);
