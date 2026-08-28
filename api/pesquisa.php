<?php

declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

$query = trim((string) ($_GET['q'] ?? ''));
$queryLength = function_exists('mb_strlen') ? mb_strlen($query) : strlen($query);
if ($queryLength > 100) $query = function_exists('mb_substr') ? mb_substr($query, 0, 100) : substr($query, 0, 100);
$sessao = filter_input(INPUT_GET, 'sessao', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($query === '') {
    jsonResponse(['sessoes' => [], 'produtos' => []]);
}

$like = '%' . $query . '%';

$produtoWhere = 'p.ativo = 1 AND (p.descricao LIKE :descricao OR p.aplicacao LIKE :aplicacao)';
$produtoParams = ['descricao' => $like, 'aplicacao' => $like];

if ($sessao) {
    $produtoWhere .= ' AND p.sessao = :sessao';
    $produtoParams['sessao'] = $sessao;
    $produtos = database()->prepare(
        'SELECT p.id, p.numero_belair, p.numero_oem, p.montadora, p.descricao, p.aplicacao,
                p.sessao, s.sessao AS sessao_nome
         FROM bl_tbProduto p
         LEFT JOIN bl_tbSessao s ON s.id = p.sessao AND s.ativo = 1
         WHERE ' . $produtoWhere . '
         ORDER BY p.descricao ASC, p.numero_belair ASC
         LIMIT 50'
    );
    $produtos->execute($produtoParams);
    jsonResponse(['sessoes' => [], 'produtos' => $produtos->fetchAll()]);
}

$sessoes = database()->prepare(
    'SELECT id, sessao, cor_hex
     FROM bl_tbSessao
     WHERE ativo = 1 AND sessao LIKE :q
     ORDER BY sessao ASC'
);
$sessoes->execute(['q' => $like]);

$produtos = database()->prepare(
    'SELECT p.id, p.numero_belair, p.numero_oem, p.montadora, p.descricao, p.aplicacao,
            p.sessao, s.sessao AS sessao_nome
     FROM bl_tbProduto p
     LEFT JOIN bl_tbSessao s ON s.id = p.sessao AND s.ativo = 1
     WHERE ' . $produtoWhere . '
     ORDER BY p.descricao ASC, p.numero_belair ASC
     LIMIT 50'
);
$produtos->execute($produtoParams);

jsonResponse([
    'sessoes' => $sessoes->fetchAll(),
    'produtos' => $produtos->fetchAll(),
]);
