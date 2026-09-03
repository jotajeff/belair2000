<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

require_login();

$user   = current_user();
$page   = 'dashboard';
$pageTitle = 'Dashboard';

$totalRepresentantes = 0;
$totalProdutos       = 0;
$totalCotacoes       = 0;

try {
    $totalRepresentantes = (int) db()->query('SELECT COUNT(*) FROM bl_tbRepresentante')->fetchColumn();
} catch (PDOException) {
    $totalRepresentantes = 0;
}

try {
    $totalProdutos = (int) db()->query('SELECT COUNT(*) FROM bl_tbProduto')->fetchColumn();
} catch (PDOException) {
    $totalProdutos = 0;
}

try {
    $totalCotacoes = (int) db()->query('SELECT COUNT(*) FROM bl_tbCotacao')->fetchColumn();
} catch (PDOException) {
    $totalCotacoes = 0;
}

require_once __DIR__ . '/partials/header.php';
?>
                <header class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
                    <div>
                        <h1 class="h3 mb-1">Dashboard</h1>
                        <p class="text-secondary mb-0">
                            Bem-vindo, <strong><?= htmlspecialchars($user['nome'], ENT_QUOTES, 'UTF-8') ?></strong>
                        </p>
                    </div>
                    <div class="text-end">
                        <span class="badge bg-primary-subtle text-primary"><i class="bi bi-person-badge"></i> <?= nivel_label($user['nivel']) ?></span>
                    </div>
                </header>

                <div class="row g-3 mb-4">
                    <div class="col-12 col-md-6 col-xl-3">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body d-flex align-items-center gap-3">
                                <span class="stat-icon bg-primary-subtle text-primary"><i class="bi bi-people"></i></span>
                                <div>
                                    <div class="h5 mb-0"><?= number_format($totalRepresentantes, 0, ',', '.') ?></div>
                                    <div class="text-secondary small">Representantes</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-6 col-xl-3">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body d-flex align-items-center gap-3">
                                <span class="stat-icon bg-success-subtle text-success"><i class="bi bi-box-seam"></i></span>
                                <div>
                                    <div class="h5 mb-0"><?= number_format($totalProdutos, 0, ',', '.') ?></div>
                                    <div class="text-secondary small">Produtos</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-6 col-xl-3">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body d-flex align-items-center gap-3">
                                <span class="stat-icon bg-info-subtle text-info"><i class="bi bi-cart-check"></i></span>
                                <div>
                                        <div class="h5 mb-0"><?= number_format($totalCotacoes, 0, ',', '.') ?></div>
                                    <div class="text-secondary small">Cotações</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-6 col-xl-3">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body d-flex align-items-center gap-3">
                                <span class="stat-icon bg-warning-subtle text-warning"><i class="bi bi-envelope"></i></span>
                                <div>
                                    <div class="h5 mb-0">—</div>
                                    <div class="text-secondary small">Mensagens</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-12 col-lg-7">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-header bg-white border-0 pt-3">
                                <h2 class="h6 mb-0">Seu perfil</h2>
                            </div>
                            <div class="card-body">
                                <ul class="list-group list-group-flush">
                                    <li class="list-group-item d-flex justify-content-between px-0">
                                        <span class="text-secondary"><i class="bi bi-person me-2"></i>Nome</span>
                                        <strong><?= htmlspecialchars($user['nome'], ENT_QUOTES, 'UTF-8') ?></strong>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between px-0">
                                        <span class="text-secondary"><i class="bi bi-envelope me-2"></i>E-mail</span>
                                        <strong><?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?></strong>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between px-0">
                                        <span class="text-secondary"><i class="bi bi-person-badge me-2"></i>Nível</span>
                                        <strong><?= nivel_label($user['nivel']) ?></strong>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between px-0">
                                        <span class="text-secondary"><i class="bi bi-hash me-2"></i>ID Cliente</span>
                                        <strong>#<?= $user['id_cliente'] ?></strong>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-lg-5">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-header bg-white border-0 pt-3">
                                <h2 class="h6 mb-0">Módulos em preparação</h2>
                            </div>
                            <div class="card-body d-grid gap-2">
                                <div class="placeholder-block p-3 text-secondary">
                                    <i class="bi bi-people me-2"></i> Gestão de representantes
                                </div>
                                <div class="placeholder-block p-3 text-secondary">
                                    <i class="bi bi-book me-2"></i> Catálogo de produtos
                                </div>
                                <div class="placeholder-block p-3 text-secondary">
                                    <i class="bi bi-cart-check me-2"></i> Cotações online
                                </div>
                                <div class="placeholder-block p-3 text-secondary">
                                    <i class="bi bi-person-gear me-2"></i> Cadastro de usuários
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </main>
<?php
require_once __DIR__ . '/partials/footer.php';
?>
