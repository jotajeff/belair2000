<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $statement = database()->query(
        'SELECT id, estado, uf, regiao, empresa, representante
           FROM bl_tbRepresentante
          WHERE ativo = 1
          ORDER BY estado ASC, empresa ASC, representante ASC'
    );
    jsonResponse(['items' => $statement->fetchAll()]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Método não permitido.'], 405);
}

$payload = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($payload)) {
    jsonResponse(['error' => 'Dados da cotação inválidos.'], 400);
}

$clienteId = filter_var($payload['id_cliente'] ?? 0, FILTER_VALIDATE_INT);
$representanteId = filter_var($payload['id_representante'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$items = $payload['items'] ?? [];

if ($clienteId === false || $clienteId < 0) {
    jsonResponse(['error' => 'ID do cliente inválido.'], 400);
}
if ($representanteId === false) {
    jsonResponse(['error' => 'Selecione um representante para enviar a cotação.'], 400);
}
if (!is_array($items) || $items === [] || count($items) > 100) {
    jsonResponse(['error' => 'Adicione pelo menos um produto à cotação.'], 400);
}

$quantidades = [];
foreach ($items as $item) {
    if (!is_array($item)) continue;
    $produtoId = filter_var($item['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $quantidade = filter_var($item['quantidade'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 999]]);
    if ($produtoId === false || $quantidade === false) {
        jsonResponse(['error' => 'Há produto ou quantidade inválida na cotação.'], 400);
    }
    $quantidades[(int) $produtoId] = min(999, ($quantidades[(int) $produtoId] ?? 0) + (int) $quantidade);
}

if ($quantidades === []) {
    jsonResponse(['error' => 'Adicione pelo menos um produto à cotação.'], 400);
}

$db = database();
$representante = $db->prepare(
    'SELECT id FROM bl_tbRepresentante WHERE id = :id AND ativo = 1 LIMIT 1'
);
$representante->execute(['id' => $representanteId]);
if (!$representante->fetchColumn()) {
    jsonResponse(['error' => 'O representante selecionado não está disponível.'], 400);
}

$placeholders = implode(',', array_fill(0, count($quantidades), '?'));
$produtos = $db->prepare(
    'SELECT id, numero_belair, numero_oem, montadora, descricao, aplicacao
       FROM bl_tbProduto
      WHERE ativo = 1 AND id IN (' . $placeholders . ')'
);
$produtos->execute(array_keys($quantidades));
$produtosEncontrados = [];
foreach ($produtos->fetchAll() as $produto) {
    $produtosEncontrados[(int) $produto['id']] = $produto;
}

if (count($produtosEncontrados) !== count($quantidades)) {
    jsonResponse(['error' => 'Um ou mais produtos não estão disponíveis. Atualize a cotação e tente novamente.'], 400);
}

try {
    $db->beginTransaction();
    $cotacao = $db->prepare(
        'INSERT INTO bl_tbCotacao (id_cliente, id_representante, status, finalizada_em)
         VALUES (:cliente, :representante, :status, CURRENT_TIMESTAMP)'
    );
    $cotacao->execute([
        'cliente' => $clienteId,
        'representante' => $representanteId,
        'status' => 'ENVIADA',
    ]);
    $cotacaoId = (int) $db->lastInsertId();

    $itemStatement = $db->prepare(
        'INSERT INTO bl_tbCotacaoItem
            (id_cotacao, id_produto, quantidade, numero_belair, numero_oem, montadora, descricao, aplicacao)
         VALUES (:cotacao, :produto, :quantidade, :numero_belair, :numero_oem, :montadora, :descricao, :aplicacao)'
    );
    foreach ($quantidades as $produtoId => $quantidade) {
        $produto = $produtosEncontrados[$produtoId];
        $itemStatement->execute([
            'cotacao' => $cotacaoId,
            'produto' => $produtoId,
            'quantidade' => $quantidade,
            'numero_belair' => $produto['numero_belair'],
            'numero_oem' => $produto['numero_oem'],
            'montadora' => $produto['montadora'],
            'descricao' => $produto['descricao'],
            'aplicacao' => $produto['aplicacao'],
        ]);
    }
    $db->commit();
    jsonResponse(['id' => $cotacaoId, 'message' => 'Cotação enviada com sucesso.'], 201);
} catch (Throwable $exception) {
    if ($db->inTransaction()) $db->rollBack();
    throw $exception;
}
