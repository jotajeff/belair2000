<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

require_login();

$user      = current_user();
$page      = 'visitas';
$subPage   = 'paginas';
$pageTitle = 'Visitas · Páginas';

$paginas = [];
$totalVisitas = 0;
$erro = '';

try {
    $paginas = db()->query(
        'SELECT pagina, titulo, visitas, primeira_visita, ultima_visita
           FROM bl_tbPagina
          ORDER BY visitas DESC, pagina ASC'
    )->fetchAll();

    foreach ($paginas as $p) {
        $totalVisitas += (int) $p['visitas'];
    }
} catch (PDOException) {
    $erro = 'Não foi possível carregar as visitas. Verifique se as tabelas bl_tbPagina e bl_tbVisita existem.';
}

require_once __DIR__ . '/partials/header.php';
?>
                <header class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
                    <div>
                        <h1 class="h3 mb-1"><i class="bi bi-bar-chart-line"></i> Visitas por página</h1>
                        <p class="text-secondary mb-0">
                            Total acumulado em <code>bl_tbPagina</code>
                        </p>
                    </div>
                    <span class="badge bg-secondary-subtle text-secondary">
                        <i class="bi bi-eye"></i> <?= number_format($totalVisitas, 0, ',', '.') ?> visita(s) · <?= count($paginas) ?> página(s)
                    </span>
                </header>

                <?php if ($erro !== ''): ?>
                    <div class="alert alert-danger d-flex align-items-center gap-2" role="alert">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <span><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                <?php elseif ($paginas === []): ?>
                    <div class="alert alert-info d-flex align-items-center gap-2" role="alert">
                        <i class="bi bi-info-circle-fill"></i>
                        <span>Nenhuma visita registrada ainda.</span>
                    </div>
                <?php else: ?>
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>#</th>
                                            <th>Página</th>
                                            <th class="text-center">Total de visitas</th>
                                            <th style="min-width:280px;">Proporção</th>
                                            <th>Última visita</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $maximo = $paginas !== [] ? max(array_map(function ($p) { return (int) $p['visitas']; }, $paginas)) : 1; ?>
                                        <?php foreach ($paginas as $i => $p): ?>
                                            <?php $visitas = (int) $p['visitas']; ?>
                                            <?php $pct = $maximo > 0 ? round(($visitas / $maximo) * 100, 1) : 0; ?>
                                            <?php $pctTotal = $totalVisitas > 0 ? round(($visitas / $totalVisitas) * 100, 1) : 0; ?>
                                            <tr>
                                                <td class="text-secondary"><?= $i + 1 ?></td>
                                                <td>
                                                <?php
                                                $nomePagina = $p['pagina'];
                                                $sessaoVisita = '';
                                                if (preg_match('/\?sessao=(\d+)/', $nomePagina, $m)) {
                                                    $sessaoVisita = (int) $m[1];
                                                    $nomePagina = preg_replace('/\?sessao=\d+/', '', $nomePagina);
                                                }
                                                ?>
                                                <strong><?= htmlspecialchars($nomePagina, ENT_QUOTES, 'UTF-8') ?></strong>
                                                <?php if ($sessaoVisita !== ''): ?>
                                                    <span class="badge bg-info-subtle text-info ms-1" title="Visitas por sessão"><i class="bi bi-tags"></i> Sessão <?= $sessaoVisita ?></span>
                                                <?php endif; ?>
                                                <?php if (!empty($p['titulo'])): ?>
                                                    <div class="small text-secondary"><?= htmlspecialchars($p['titulo'], ENT_QUOTES, 'UTF-8') ?></div>
                                                <?php endif; ?>
                                            </td>
                                                <td class="text-center">
                                                    <span class="badge bg-primary-subtle text-primary"><?= number_format($visitas, 0, ',', '.') ?></span>
                                                </td>
                                                <td>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div class="progress flex-grow-1" role="progressbar" aria-label="Proporção de visitas" aria-valuenow="<?= (int) $pct ?>" aria-valuemin="0" aria-valuemax="100">
                                                            <div class="progress-bar bg-info" style="width: <?= $pct ?>%;"></div>
                                                        </div>
                                                        <span class="small text-secondary text-nowrap"><?= number_format($pctTotal, 1, ',', '.') ?>%</span>
                                                    </div>
                                                </td>
                                                <td class="small text-secondary"><?= $p['ultima_visita'] ? date('d/m/Y H:i', strtotime($p['ultima_visita'])) : '—' ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <p class="text-secondary small mt-2 mb-0">
                        <i class="bi bi-bar-chart-line"></i> Barras proporcionais à página mais visitada · Percentual em relação ao total.
                    </p>
                <?php endif; ?>
<?php
require_once __DIR__ . '/partials/footer.php';
?>