<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

require_login();

$pageTitle = 'Cotações';
$activePage = 'cotacoes';
$cotacoes = [];
$erro = '';

try {
    $stmt = db()->query(
        'SELECT c.id, c.id_cliente, c.status, c.finalizada_em, c.created_at,
                r.uf, r.empresa, r.representante,
                COUNT(i.id) AS total_itens, COALESCE(SUM(i.quantidade), 0) AS total_quantidade
           FROM bl_tbCotacao c
           LEFT JOIN bl_tbRepresentante r ON r.id = c.id_representante
           LEFT JOIN bl_tbCotacaoItem i ON i.id_cotacao = c.id
          GROUP BY c.id, c.id_cliente, c.status, c.finalizada_em, c.created_at,
                   r.uf, r.empresa, r.representante
          ORDER BY c.created_at DESC, c.id DESC'
    );
    $cotacoes = $stmt->fetchAll();
} catch (PDOException) {
    $erro = 'Não foi possível carregar as cotações. Confirme se as tabelas foram criadas no banco.';
}

function cotacao_status_class(string $status): string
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
                        <h1 class="h3 mb-1">Cotações</h1>
                        <p class="text-secondary mb-0">Cotações enviadas pelos clientes.</p>
                    </div>
                    <span class="badge bg-primary-subtle text-primary"><i class="bi bi-cart-check"></i> <?= count($cotacoes) ?> cotação(ões)</span>
                </header>

                <?php if ($erro !== ''): ?>
                    <div class="alert alert-danger d-flex align-items-center gap-2" role="alert">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <span><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                <?php elseif ($cotacoes === []): ?>
                    <div class="alert alert-info d-flex align-items-center gap-2" role="status">
                        <i class="bi bi-info-circle-fill"></i>
                        <span>Nenhuma cotação recebida ainda.</span>
                    </div>
                <?php else: ?>
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>#</th>
                                            <th>Cliente</th>
                                            <th>Representante</th>
                                            <th>Itens</th>
                                            <th>Status</th>
                                            <th>Recebida em</th>
                                            <th class="text-end">Ações</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    <?php foreach ($cotacoes as $cotacao): ?>
                                        <tr>
                                            <td><strong>#<?= (int) $cotacao['id'] ?></strong></td>
                                            <td><?= (int) $cotacao['id_cliente'] === 0 ? 'Não identificado' : '#' . (int) $cotacao['id_cliente'] ?></td>
                                            <td>
                                                <?php if ($cotacao['empresa'] !== null): ?>
                                                    <strong><?= htmlspecialchars($cotacao['empresa'], ENT_QUOTES, 'UTF-8') ?></strong>
                                                    <small class="d-block text-secondary"><?= htmlspecialchars($cotacao['representante'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($cotacao['uf'], ENT_QUOTES, 'UTF-8') ?></small>
                                                <?php else: ?>
                                                    <span class="text-secondary">Não informado</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= (int) $cotacao['total_itens'] ?> produto(s)<small class="d-block text-secondary"><?= (int) $cotacao['total_quantidade'] ?> unidade(s)</small></td>
                                            <td><span class="badge <?= cotacao_status_class((string) $cotacao['status']) ?>"><?= htmlspecialchars((string) $cotacao['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                            <td><?= date('d/m/Y H:i', strtotime((string) $cotacao['created_at'])) ?></td>
                                            <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="cotacao.php?id=<?= (int) $cotacao['id'] ?>"><i class="bi bi-eye"></i> Detalhes</a></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
<?php
require_once __DIR__ . '/partials/footer.php';
