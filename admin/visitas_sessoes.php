<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

require_login();

$user      = current_user();
$page      = 'visitas';
$subPage   = 'sessoes';
$pageTitle = 'Visitas · Sessão';

$sessoesVisitas = [];
$totalVisitas = 0;
$erro = '';

try {
    $raw = db()->query(
        "SELECT sessao, SUM(visitas) AS total
           FROM (
                SELECT
                    CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(p.pagina, '?sessao=', -1), '?', 1) AS UNSIGNED) AS sessao,
                    p.visitas
                  FROM bl_tbPagina p
                 WHERE p.pagina LIKE '%?sessao=%'
           ) v
          WHERE sessao > 0
          GROUP BY sessao
          ORDER BY total DESC"
    )->fetchAll();

    foreach ($raw as $r) {
        $totalVisitas += (int) $r['total'];
    }

    if ($raw !== []) {
        $ids = array_column($raw, 'sessao');
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = db()->prepare(
            "SELECT id, sessao AS nome FROM bl_tbSessao WHERE id IN ($placeholders)"
        );
        $stmt->execute($ids);
        $nomes = $stmt->fetchAll();
        $mapa = [];
        foreach ($nomes as $n) {
            $mapa[(int) $n['id']] = $n['nome'];
        }

        foreach ($raw as $r) {
            $id = (int) $r['sessao'];
            $sessoesVisitas[] = [
                'id'    => $id,
                'nome'  => $mapa[$id] ?? ('Sessão #' . $id),
                'total' => (int) $r['total'],
            ];
        }
    }
} catch (PDOException) {
    $erro = 'Não foi possível carregar as visitas por sessão. Verifique se as tabelas bl_tbPagina e bl_tbSessao existem.';
}

require_once __DIR__ . '/partials/header.php';
?>
                <header class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
                    <div>
                        <h1 class="h3 mb-1"><i class="bi bi-tags"></i> Visitas por sessão</h1>
                        <p class="text-secondary mb-0">
                            Visitas agregadas por sessão (extraídas de <code>bl_tbPagina</code>)
                        </p>
                    </div>
                    <span class="badge bg-secondary-subtle text-secondary">
                        <i class="bi bi-eye"></i> <?= number_format($totalVisitas, 0, ',', '.') ?> visita(s) · <?= count($sessoesVisitas) ?> sessão(ões)
                    </span>
                </header>

                <?php if ($erro !== ''): ?>
                    <div class="alert alert-danger d-flex align-items-center gap-2" role="alert">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <span><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                <?php elseif ($sessoesVisitas === []): ?>
                    <div class="alert alert-info d-flex align-items-center gap-2" role="alert">
                        <i class="bi bi-info-circle-fill"></i>
                        <span>Nenhuma visita por sessão registrada ainda.</span>
                    </div>
                <?php else: ?>
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>#</th>
                                            <th>Sessão</th>
                                            <th class="text-center">Total de visitas</th>
                                            <th style="min-width:280px;">Proporção</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $maximo = max(array_map(function ($s) { return $s['total']; }, $sessoesVisitas)); ?>
                                        <?php foreach ($sessoesVisitas as $i => $s): ?>
                                            <?php $pct = $maximo > 0 ? round(($s['total'] / $maximo) * 100, 1) : 0; ?>
                                            <?php $pctTotal = $totalVisitas > 0 ? round(($s['total'] / $totalVisitas) * 100, 1) : 0; ?>
                                            <tr>
                                                <td class="text-secondary"><?= $i + 1 ?></td>
                                                <td>
                                                    <strong><?= htmlspecialchars($s['nome'], ENT_QUOTES, 'UTF-8') ?></strong>
                                                    <span class="text-secondary small">#<?= $s['id'] ?></span>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-primary-subtle text-primary"><?= number_format($s['total'], 0, ',', '.') ?></span>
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
                        <i class="bi bi-bar-chart-line"></i> Barras proporcionais à sessão mais visitada · Percentual em relação ao total.
                    </p>
                <?php endif; ?>
<?php
require_once __DIR__ . '/partials/footer.php';
?>