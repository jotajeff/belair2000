<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

require_login();

$user      = current_user();
$page      = 'visitas';
$subPage   = 'produtos';
$pageTitle = 'Visitas · Produtos';

$produtosVisitas = [];
$totalVisitas = 0;
$erro = '';

try {
    $raw = db()->query(
        "SELECT id_produto, SUM(visitas) AS total
           FROM (
                SELECT
                    CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(p.pagina, '?id=', -1), '?', 1) AS UNSIGNED) AS id_produto,
                    p.visitas
                  FROM bl_tbPagina p
                 WHERE p.pagina LIKE '%?id=%'
           ) v
          WHERE id_produto > 0
          GROUP BY id_produto
          ORDER BY total DESC"
    )->fetchAll();

    foreach ($raw as $r) {
        $totalVisitas += (int) $r['total'];
    }

    if ($raw !== []) {
        $ids = array_column($raw, 'id_produto');
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = db()->prepare(
            "SELECT id, numero_belair, numero_oem, montadora, descricao, aplicacao
               FROM bl_tbProduto WHERE id IN ($placeholders)"
        );
        $stmt->execute($ids);
        $nomes = $stmt->fetchAll();
        $mapa = [];
        foreach ($nomes as $n) {
            $mapa[(int) $n['id']] = $n;
        }

        foreach ($raw as $r) {
            $id = (int) $r['id_produto'];
            $prod = $mapa[$id] ?? null;
            $produtosVisitas[] = [
                'id'           => $id,
                'numero_belair'=> $prod['numero_belair'] ?? null,
                'numero_oem'   => $prod['numero_oem'] ?? null,
                'montadora'    => $prod['montadora'] ?? null,
                'descricao'    => $prod['descricao'] ?? null,
                'aplicacao'    => $prod['aplicacao'] ?? null,
                'total'        => (int) $r['total'],
            ];
        }
    }
} catch (PDOException) {
    $erro = 'Não foi possível carregar as visitas por produto. Verifique se as tabelas bl_tbPagina e bl_tbProduto existem.';
}

require_once __DIR__ . '/partials/header.php';
?>
                <header class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
                    <div>
                        <h1 class="h3 mb-1"><i class="bi bi-box-seam"></i> Visitas por produto</h1>
                        <p class="text-secondary mb-0">
                            Visitas agregadas por produto (extraídas de <code>detalhe.html?id=N</code>)
                        </p>
                    </div>
                    <span class="badge bg-secondary-subtle text-secondary">
                        <i class="bi bi-eye"></i> <?= number_format($totalVisitas, 0, ',', '.') ?> visita(s) · <?= count($produtosVisitas) ?> produto(s)
                    </span>
                </header>

                <?php if ($erro !== ''): ?>
                    <div class="alert alert-danger d-flex align-items-center gap-2" role="alert">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <span><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                <?php elseif ($produtosVisitas === []): ?>
                    <div class="alert alert-info d-flex align-items-center gap-2" role="alert">
                        <i class="bi bi-info-circle-fill"></i>
                        <span>Nenhuma visita por produto registrada ainda.</span>
                    </div>
                <?php else: ?>
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>#</th>
                                            <th>Produto</th>
                                            <th>Nº Belair</th>
                                            <th>OEM</th>
                                            <th>Montadora</th>
                                            <th class="text-center">Total de visitas</th>
                                            <th style="min-width:280px;">Proporção</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $maximo = max(array_map(function ($p) { return $p['total']; }, $produtosVisitas)); ?>
                                        <?php foreach ($produtosVisitas as $i => $p): ?>
                                            <?php $pct = $maximo > 0 ? round(($p['total'] / $maximo) * 100, 1) : 0; ?>
                                            <?php $pctTotal = $totalVisitas > 0 ? round(($p['total'] / $totalVisitas) * 100, 1) : 0; ?>
                                            <tr>
                                                <td class="text-secondary"><?= $i + 1 ?></td>
                                                <td>
                                                    <strong><?= htmlspecialchars($p['descricao'] ?? 'Produto #' . $p['id'], ENT_QUOTES, 'UTF-8') ?></strong>
                                                    <span class="text-secondary small">#<?= $p['id'] ?></span>
                                                    <?php if (!empty($p['aplicacao'])): ?>
                                                        <div class="small text-secondary"><?= htmlspecialchars($p['aplicacao'], ENT_QUOTES, 'UTF-8') ?></div>
                                                    <?php endif; ?>
                                                </td>
                                                <td><span class="badge bg-info-subtle text-info"><?= htmlspecialchars($p['numero_belair'] ?? '—', ENT_QUOTES, 'UTF-8') ?></span></td>
                                                <td class="text-secondary small"><?= htmlspecialchars($p['numero_oem'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                                                <td><?= htmlspecialchars($p['montadora'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                                                <td class="text-center">
                                                    <span class="badge bg-primary-subtle text-primary"><?= number_format($p['total'], 0, ',', '.') ?></span>
                                                </td>
                                                <td>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div class="progress flex-grow-1" role="progressbar" aria-label="Proporção de visitas" aria-valuenow="<?= (int) $pct ?>" aria-valuemin="0" aria-valuemax="100">
                                                            <div class="progress-bar bg-info" style="width: <?= $pct ?>%;"></div>
                                                        </div>
                                                        <span class="small text-secondary text-nowrap"><?= number_format($pctTotal, 1, ',', '.') ?>%</span>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <p class="text-secondary small mt-2 mb-0">
                        <i class="bi bi-bar-chart-line"></i> Barras proporcionais ao produto mais visitado · Percentual em relação ao total.
                    </p>
                <?php endif; ?>
<?php
require_once __DIR__ . '/partials/footer.php';
?>