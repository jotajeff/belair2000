<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

require_login();

$pageTitle = 'Detalhes da cotação';
$activePage = 'cotacoes';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$cotacao = null;
$itens = [];
$erro = '';

if ($id <= 0) {
    $erro = 'Cotação inválida.';
} else {
    try {
        $stmt = db()->prepare(
            'SELECT c.*, r.uf, r.estado, r.empresa, r.representante, r.email, r.contatos
               FROM bl_tbCotacao c
               LEFT JOIN bl_tbRepresentante r ON r.id = c.id_representante
              WHERE c.id = :id
              LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $cotacao = $stmt->fetch() ?: null;
        if ($cotacao === null) {
            $erro = 'Cotação não encontrada.';
        } else {
            $itemsStmt = db()->prepare(
                'SELECT i.*, p.numero_oem AS produto_numero_oem, p.montadora AS produto_montadora
                   FROM bl_tbCotacaoItem i
                   LEFT JOIN bl_tbProduto p ON p.id = i.id_produto
                  WHERE i.id_cotacao = :id
                  ORDER BY i.id ASC'
            );
            $itemsStmt->execute(['id' => $id]);
            $itens = $itemsStmt->fetchAll();
        }
    } catch (PDOException) {
        $erro = 'Não foi possível carregar os detalhes da cotação.';
    }
}

function detalhe_status_class(string $status): string
{
    return match ($status) {
        'ENVIADA' => 'bg-primary-subtle text-primary',
        'FINALIZADA' => 'bg-info-subtle text-info-emphasis',
        'EM_ANALISE' => 'bg-warning-subtle text-warning-emphasis',
        'RESPONDIDA' => 'bg-success-subtle text-success',
        'CANCELADA' => 'bg-danger-subtle text-danger',
        default => 'bg-secondary-subtle text-secondary',
    };
}

require_once __DIR__ . '/partials/header.php';
?>
                <header class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
                    <div>
                        <a class="text-decoration-none" href="cotacoes.php"><i class="bi bi-arrow-left"></i> Voltar para cotações</a>
                        <h1 class="h3 mt-2 mb-1">Cotação #<?= $id ?></h1>
                    </div>
                    <?php if ($cotacao !== null): ?><span class="badge <?= detalhe_status_class((string) $cotacao['status']) ?>"><?= htmlspecialchars((string) $cotacao['status'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                </header>

                <?php if ($erro !== ''): ?>
                    <div class="alert alert-danger d-flex align-items-center gap-2" role="alert"><i class="bi bi-exclamation-triangle-fill"></i><span><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></span></div>
                <?php elseif ($cotacao !== null): ?>
                    <div class="row g-3 mb-4">
                        <div class="col-12 col-lg-7">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-header bg-white border-0 pt-3"><h2 class="h6 mb-0"><i class="bi bi-person"></i> Cliente</h2></div>
                                <div class="card-body"><p class="mb-0"><strong><?= (int) $cotacao['id_cliente'] === 0 ? 'Não identificado' : '#' . (int) $cotacao['id_cliente'] ?></strong></p></div>
                            </div>
                        </div>
                        <div class="col-12 col-lg-5">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-header bg-white border-0 pt-3"><h2 class="h6 mb-0"><i class="bi bi-person-badge"></i> Representante escolhido</h2></div>
                                <div class="card-body">
                                    <?php if ($cotacao['empresa'] !== null): ?>
                                        <strong><?= htmlspecialchars($cotacao['empresa'], ENT_QUOTES, 'UTF-8') ?></strong>
                                        <p class="text-secondary mb-0"><?= htmlspecialchars($cotacao['representante'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($cotacao['estado'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($cotacao['uf'], ENT_QUOTES, 'UTF-8') ?>)</p>
                                        <?php if ($cotacao['email'] !== null): ?><small class="d-block text-secondary mt-2"><?= htmlspecialchars($cotacao['email'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
                                    <?php else: ?><span class="text-secondary">Não informado</span><?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white border-0 pt-3"><h2 class="h6 mb-0"><i class="bi bi-box-seam"></i> Produtos selecionados</h2></div>
                        <div class="card-body p-0"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
                            <thead class="table-light"><tr><th>Código</th><th>Descrição</th><th>Aplicação</th><th>OEM</th><th>Montadora</th><th class="text-end">Quantidade</th></tr></thead>
                            <tbody>
                            <?php foreach ($itens as $item): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars((string) ($item['numero_belair'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong></td>
                                    <td><?= htmlspecialchars((string) ($item['descricao'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="small text-secondary"><?= htmlspecialchars((string) ($item['aplicacao'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="small text-secondary"><?= htmlspecialchars((string) ($item['produto_numero_oem'] ?? $item['numero_oem'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string) ($item['produto_montadora'] ?? $item['montadora'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="text-end"><strong><?= (int) $item['quantidade'] ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table></div></div>
                    </div>
                <?php endif; ?>
<?php
require_once __DIR__ . '/partials/footer.php';
