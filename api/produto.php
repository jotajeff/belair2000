<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) jsonResponse(['error' => 'Produto não encontrado.'], 404);

$statement = database()->prepare(
    'SELECT id, sessao, numero_belair, numero_oem, montadora, descricao, aplicacao, img
     FROM bl_tbProduto WHERE id = :id AND ativo = 1 LIMIT 1'
);
$statement->execute(['id' => $id]);
$product = $statement->fetch();
if (!$product) jsonResponse(['error' => 'Produto não encontrado.'], 404);
jsonResponse(['item' => $product]);
