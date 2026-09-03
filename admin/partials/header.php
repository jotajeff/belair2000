<?php

declare(strict_types=1);

if (!isset($user)) {
    $user = current_user();
}

$activePage = $activePage ?? 'dashboard';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle ?? 'Dashboard', ENT_QUOTES, 'UTF-8') ?> · Belair Auto Peças</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --belair-navy: #001f5b;
            --belair-blue: #0d6efd;
        }

        body {
            background-color: #f4f6fb;
        }

        .sidebar {
            background: var(--belair-navy);
            min-height: 100vh;
        }

        .sidebar .nav-link {
            color: rgba(255, 255, 255, .75);
            border-radius: .5rem;
            padding: .65rem 1rem;
        }

        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            color: #fff;
            background: rgba(255, 255, 255, .12);
        }

        .sidebar .nav-link i {
            width: 1.4rem;
            text-align: center;
        }

        .stat-icon {
            width: 3rem;
            height: 3rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: .75rem;
            font-size: 1.4rem;
        }

        .placeholder-block {
            border: 1.5px dashed #c8cfdf;
            border-radius: .75rem;
            background: #fff;
        }
    </style>
</head>
<body>
    <div class="container-fluid p-0">
        <div class="row g-0">

            <aside class="col-12 col-lg-2 sidebar text-white p-3">
                <div class="d-flex align-items-center gap-2 mb-4">
                    <span class="badge bg-white text-dark p-2"><i class="bi bi-gear-wide-connected fs-5"></i></span>
                    <div>
                        <strong class="d-block">Belair</strong>
                        <small class="text-white-50">Auto Peças</small>
                    </div>
                </div>

                <nav class="nav flex-column gap-1">
                    <a class="nav-link <?= $activePage === 'dashboard' ? 'active' : '' ?>" href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
                    <a class="nav-link <?= $activePage === 'produtos' ? 'active' : '' ?>" href="produto.php"><i class="bi bi-box-seam"></i> Produtos</a>
                    <a class="nav-link <?= $activePage === 'sessoes' ? 'active' : '' ?>" href="sessao.php"><i class="bi bi-tags"></i> Sessão</a>
                    <a class="nav-link <?= $activePage === 'representantes' ? 'active' : '' ?>" href="representante.php"><i class="bi bi-people"></i> Representantes</a>
                    <a class="nav-link <?= $activePage === 'catalogo' ? 'active' : '' ?>" href="catalogo.php"><i class="bi bi-book"></i> Catálogo</a>
                    <a class="nav-link <?= $activePage === 'cotacoes' ? 'active' : '' ?>" href="cotacoes.php"><i class="bi bi-cart-check"></i> Cotações</a>
                    <div class="nav-item">
                        <button class="nav-link w-100 text-start d-flex justify-content-between align-items-center collapsed <?= $activePage === 'visitas' ? 'active' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#menuVisitas" aria-expanded="false" aria-controls="menuVisitas">
                            <span><i class="bi bi-bar-chart-line"></i> Visitas</span>
                            <i class="bi bi-chevron-down small"></i>
                        </button>
                        <div class="collapse <?= $activePage === 'visitas' ? 'show' : '' ?>" id="menuVisitas">
                            <div class="nav flex-column ps-3 gap-1 mt-1">
                                <a class="nav-link small <?= $activePage === 'visitas' && ($subPage ?? '') === 'paginas' ? 'active' : '' ?>" href="visitas.php"><i class="bi bi-file-earmark-bar-graph"></i> Páginas</a>
                                <a class="nav-link small <?= $activePage === 'visitas' && ($subPage ?? '') === 'sessoes' ? 'active' : '' ?>" href="visitas_sessoes.php"><i class="bi bi-tags"></i> Sessão</a>
                                <a class="nav-link small <?= $activePage === 'visitas' && ($subPage ?? '') === 'produtos' ? 'active' : '' ?>" href="visitas_produtos.php"><i class="bi bi-box-seam"></i> Produtos</a>
                                <a class="nav-link small <?= $activePage === 'visitas' && ($subPage ?? '') === 'historico' ? 'active' : '' ?>" href="visitas_historico.php"><i class="bi bi-clock-history"></i> Histórico</a>
                            </div>
                        </div>
                    </div>
                    <a class="nav-link <?= $activePage === 'usuarios' ? 'active' : '' ?>" href="usuario.php"><i class="bi bi-person-gear"></i> Usuários</a>
                    <a class="nav-link <?= $activePage === 'config' ? 'active' : '' ?>" href="configuracoes.php"><i class="bi bi-gear"></i> Config</a>
                </nav>

                <hr class="border-light opacity-25">

                <form method="post" action="logout.php">
                    <button type="submit" class="btn btn-outline-light w-100 btn-sm">
                        <i class="bi bi-box-arrow-right me-1"></i> Sair
                    </button>
                </form>
            </aside>

            <main class="col-12 col-lg-10 p-4 p-lg-5">
