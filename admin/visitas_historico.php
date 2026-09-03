<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

require_login();

$user      = current_user();
$page      = 'visitas';
$subPage   = 'historico';
$pageTitle = 'Visitas · Histórico';

$erro = '';
$totalVisitas = 0;
$paginaAtual = isset($_GET['pagina']) ? max(1, (int) $_GET['pagina']) : 1;
$porPagina = 50;
$offset = ($paginaAtual - 1) * $porPagina;

$visitas = [];
$geoCache = [];

function resolverGeo(string $ip): array
{
    global $geoCache;

    if (isset($geoCache[$ip])) {
        return $geoCache[$ip];
    }

    $resultado = ['cidade' => null, 'pais' => null, 'codigo' => null];

    if (filter_var($ip, FILTER_VALIDATE_IP) === false || in_array($ip, ['0.0.0.0', '::1', '127.0.0.1'], true)) {
        $geoCache[$ip] = $resultado;
        return $resultado;
    }

    $url = 'http://ip-api.com/json/' . rawurlencode($ip) . '?fields=status,country,countryCode,city&lang=pt';

    $ctx = stream_context_create(['http' => ['timeout' => 4]]);
    $json = @file_get_contents($url, false, $ctx);

    if ($json !== false) {
        $dados = json_decode($json, true);
        if (is_array($dados) && ($dados['status'] ?? '') === 'success') {
            $resultado['cidade'] = isset($dados['city']) ? (string) $dados['city'] : null;
            $resultado['pais']   = isset($dados['country']) ? (string) $dados['country'] : null;
            $resultado['codigo'] = isset($dados['countryCode']) ? (string) $dados['countryCode'] : null;
        }
    }

    $geoCache[$ip] = $resultado;
    return $resultado;
}

function flagPais(?string $codigo): string
{
    if ($codigo === null || $codigo === '' || strlen($codigo) !== 2) {
        return '';
    }

    $codigo = strtoupper($codigo);
    $flag = '';

    for ($i = 0; $i < 2; $i++) {
        $flag .= mb_chr(0x1F1E6 + (ord($codigo[$i]) - ord('A')), 'UTF-8');
    }

    return $flag;
}

function infoUserAgent(?string $ua): array
{
    $ua = (string) $ua;

    $sistema = '—';
    if (preg_match('/Windows NT 10\.[0-9]+/', $ua)) $sistema = 'Windows 10/11';
    elseif (preg_match('/Windows NT 6\.3/', $ua)) $sistema = 'Windows 8.1';
    elseif (preg_match('/Windows NT 6\.[12]/', $ua)) $sistema = 'Windows 7/8';
    elseif (preg_match('/Windows NT 5/', $ua)) $sistema = 'Windows XP';
    elseif (preg_match('/Android/', $ua)) $sistema = 'Android';
    elseif (preg_match('/iPhone|iPad|iPod/', $ua)) $sistema = 'iOS';
    elseif (preg_match('/Mac OS X/', $ua)) $sistema = 'macOS';
    elseif (preg_match('/Linux/', $ua)) $sistema = 'Linux';
    elseif (preg_match('/CrOS/', $ua)) $sistema = 'Chrome OS';

    $navegador = '—';
    if (preg_match('/Edg\//', $ua)) $navegador = 'Edge';
    elseif (preg_match('/OPR\/|Opera/', $ua)) $navegador = 'Opera';
    elseif (preg_match('/Firefox\//', $ua)) $navegador = 'Firefox';
    elseif (preg_match('/SamsungBrowser\//', $ua)) $navegador = 'Samsung Internet';
    elseif (preg_match('/Chrome\//', $ua)) $navegador = 'Chrome';
    elseif (preg_match('/Safari\//', $ua)) $navegador = 'Safari';
    elseif (preg_match('/MSIE|Trident/', $ua)) $navegador = 'Internet Explorer';

    $dispositivo = '—';
    if (preg_match('/iPhone/', $ua)) $dispositivo = 'iPhone';
    elseif (preg_match('/iPad/', $ua)) $dispositivo = 'iPad';
    elseif (preg_match('/Android/', $ua)) $dispositivo = preg_match('/Mobile/', $ua) ? 'Smartphone' : 'Tablet/Android';
    elseif (preg_match('/Windows/', $ua)) $dispositivo = 'Desktop';
    elseif (preg_match('/Macintosh/', $ua)) $dispositivo = 'Desktop';
    elseif (preg_match('/Linux/', $ua)) $dispositivo = 'Desktop';

    return ['sistema' => $sistema, 'navegador' => $navegador, 'dispositivo' => $dispositivo];
}

try {
    $totalVisitas = (int) db()->query('SELECT COUNT(*) FROM bl_tbVisita')->fetchColumn();

    $stmt = db()->prepare(
        'SELECT v.id, v.ip, v.user_agent, v.referer, v.data_visita, p.pagina
           FROM bl_tbVisita v
           LEFT JOIN bl_tbPagina p ON p.id = v.id_pagina
          ORDER BY v.data_visita DESC, v.id DESC
          LIMIT :limite OFFSET :offset'
    );
    $stmt->bindValue(':limite', $porPagina, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $visitas = $stmt->fetchAll();
} catch (PDOException) {
    $erro = 'Não foi possível carregar o histórico de visitas. Verifique se a tabela bl_tbVisita existe.';
}

require_once __DIR__ . '/partials/header.php';
?>
                <header class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
                    <div>
                        <h1 class="h3 mb-1"><i class="bi bi-clock-history"></i> Histórico de visitas</h1>
                        <p class="text-secondary mb-0">
                            Registro individual em <code>bl_tbVisita</code> · ordem decrescente
                        </p>
                    </div>
                    <span class="badge bg-secondary-subtle text-secondary">
                        <i class="bi bi-eye"></i> <?= number_format($totalVisitas, 0, ',', '.') ?> visita(s)
                    </span>
                </header>

                <?php if ($erro !== ''): ?>
                    <div class="alert alert-danger d-flex align-items-center gap-2" role="alert">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <span><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                <?php elseif ($visitas === []): ?>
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
                                            <th>Data</th>
                                            <th>Página</th>
                                            <th>Localização</th>
                                            <th>Referer</th>
                                            <th>Sistema</th>
                                            <th>Navegador</th>
                                            <th>Dispositivo</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($visitas as $v): ?>
                                            <?php $geo = resolverGeo((string) $v['ip']); ?>
                                            <?php $uaInfo = infoUserAgent($v['user_agent'] ?? null); ?>
                                            <tr>
                                                <td class="text-nowrap small"><?= date('d/m/Y H:i:s', strtotime($v['data_visita'])) ?></td>
                                                <td class="small"><?= htmlspecialchars($v['pagina'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                                                <td>
                                                    <?php $flag = flagPais($geo['codigo']); ?>
                                                    <?php if ($flag !== ''): ?>
                                                        <span title="<?= htmlspecialchars((string) $geo['pais'], ENT_QUOTES, 'UTF-8') ?>"><?= $flag ?></span>
                                                    <?php endif; ?>
                                                    <span class="small">
                                                        <?php if (!empty($geo['cidade'])): ?>
                                                            <?= htmlspecialchars($geo['cidade'], ENT_QUOTES, 'UTF-8') ?>, 
                                                        <?php endif; ?>
                                                        <?= htmlspecialchars($geo['pais'] ?? '—', ENT_QUOTES, 'UTF-8') ?>
                                                    </span>
                                                </td>
                                                <td class="small text-secondary" style="max-width:220px;">
                                                    <?php if (!empty($v['referer'])): ?>
                                                        <a href="<?= htmlspecialchars($v['referer'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="text-decoration-none text-truncate d-inline-block" style="max-width:200px;vertical-align:bottom;"><?= htmlspecialchars($v['referer'], ENT_QUOTES, 'UTF-8') ?></a>
                                                    <?php else: ?>
                                                        —
                                                    <?php endif; ?>
                                                </td>
                                                <td class="small text-secondary text-nowrap"><?= htmlspecialchars($uaInfo['sistema'], ENT_QUOTES, 'UTF-8') ?></td>
                                                <td class="small text-secondary text-nowrap"><?= htmlspecialchars($uaInfo['navegador'], ENT_QUOTES, 'UTF-8') ?></td>
                                                <td class="small text-secondary text-nowrap"><?= htmlspecialchars($uaInfo['dispositivo'], ENT_QUOTES, 'UTF-8') ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <?php if ($totalVisitas > $porPagina): ?>
                        <?php $totalPaginas = (int) ceil($totalVisitas / $porPagina); ?>
                        <nav class="mt-3" aria-label="Paginação do histórico">
                            <ul class="pagination justify-content-center mb-0">
                                <li class="page-item <?= $paginaAtual <= 1 ? 'disabled' : '' ?>">
                                    <a class="page-link" href="?pagina=<?= $paginaAtual - 1 ?>" aria-label="Anterior">&laquo;</a>
                                </li>
                                <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
                                    <li class="page-item <?= $i === $paginaAtual ? 'active' : '' ?>">
                                        <a class="page-link" href="?pagina=<?= $i ?>"><?= $i ?></a>
                                    </li>
                                <?php endfor; ?>
                                <li class="page-item <?= $paginaAtual >= $totalPaginas ? 'disabled' : '' ?>">
                                    <a class="page-link" href="?pagina=<?= $paginaAtual + 1 ?>" aria-label="Próxima">&raquo;</a>
                                </li>
                            </ul>
                        </nav>
                    <?php endif; ?>

                    <p class="text-secondary small mt-2 mb-0">
                        <i class="bi bi-info-circle"></i> Localização resolvida por <code>ip-api.com</code> (cidade + país + flag). IPs locais não são resolvidos.
                    </p>
                <?php endif; ?>
<?php
require_once __DIR__ . '/partials/footer.php';
?>