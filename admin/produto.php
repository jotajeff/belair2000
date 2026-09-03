<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

require_login();

$user      = current_user();
$page      = 'produtos';
$pageTitle = 'Produtos';

$produtos = [];
$mensagem = null;

$sessaoFiltro = isset($_GET['sessao']) ? (int) $_GET['sessao'] : 0;

$sessoes = [];
try {
    $sessoes = db()->query('SELECT id, sessao FROM bl_tbSessao ORDER BY sessao')->fetchAll();
} catch (PDOException) {
    // segue sem a lista de sessões
}

if (isset($_GET['ok'])) {
    $mensagem = match ($_GET['ok']) {
        'criado'  => ['tipo' => 'success', 'texto' => 'Produto criado com sucesso.'],
        'editado' => ['tipo' => 'success', 'texto' => 'Produto atualizado com sucesso.'],
        default   => null,
    };
}

try {
    $sql = "SELECT p.id, p.numero_belair, p.numero_oem, p.montadora,
                   p.descricao, p.img, p.ativo
              FROM bl_tbProduto p";

    $params = [];

    if ($sessaoFiltro > 0) {
        $sql .= ' WHERE p.sessao = :sessao';
        $params['sessao'] = $sessaoFiltro;
    }

    $sql .= ' ORDER BY p.numero_belair';

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $produtos = $stmt->fetchAll();
} catch (PDOException) {
    $mensagem = ['tipo' => 'danger', 'texto' => 'Não foi possível carregar os produtos. Tente novamente mais tarde.'];
}

require_once __DIR__ . '/partials/header.php';
?>
                <header class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
                    <div>
                        <h1 class="h3 mb-1">Produtos</h1>
                        <p class="text-secondary mb-0">
                            Lista de produtos cadastrados em <code>bl_tbProduto</code>
                        </p>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <form method="get" action="produto.php" class="d-flex">
                            <select name="sessao" class="form-select" onchange="this.form.submit()" aria-label="Filtrar por sessão">
                                <option value="">Todas as sessões</option>
                                <?php foreach ($sessoes as $s): ?>
                                    <option value="<?= (int) $s['id'] ?>" <?= $sessaoFiltro === (int) $s['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($s['sessao'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                        <input type="search" id="busca" class="form-control" placeholder="Buscar produto..."
                               oninput="filtrarProdutos()" aria-label="Buscar produto">
                        <a href="new_produto.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Novo produto</a>
                    </div>
                </header>

                <?php if ($mensagem !== null): ?>
                    <div class="alert alert-<?= $mensagem['tipo'] ?> d-flex align-items-center gap-2" role="alert">
                        <i class="bi bi-<?= $mensagem['tipo'] === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill' ?>"></i>
                        <span><?= htmlspecialchars($mensagem['texto'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                <?php elseif ($produtos === []): ?>
                    <div class="alert alert-info d-flex align-items-center gap-2" role="alert">
                        <i class="bi bi-info-circle-fill"></i>
                        <span>Nenhum produto cadastrado ainda.</span>
                    </div>
                <?php else: ?>
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0" id="tabela-produtos">
                                    <thead class="table-light">
                                        <tr>
                                            <th>#</th>
                                            <th>Foto</th>
                                            <th>Nº Belair</th>
                                            <th>OEM</th>
                                            <th>Montadora</th>
                                            <th>Descrição</th>
                                            <th>Status</th>
                                            <th class="text-end">Ações</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($produtos as $p): ?>
                                            <tr>
                                                <td class="text-secondary"><?= (int) $p['id'] ?></td>
                                                <td class="text-center">
                                                    <?php if ($p['img']): ?>
                                                        <img src="../assets/img/produtos/<?= rawurlencode($p['img']) ?>" width="48" height="48" class="rounded object-fit-cover" alt="Foto do produto">
                                                    <?php else: ?>
                                                        <span class="badge bg-danger-subtle text-danger" title="Sem imagem cadastrada"><i class="bi bi-image"></i></span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><strong><?= htmlspecialchars($p['numero_belair'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                                <td class="text-secondary"><?= htmlspecialchars($p['numero_oem'], ENT_QUOTES, 'UTF-8') ?></td>
                                                <td><?= htmlspecialchars($p['montadora'], ENT_QUOTES, 'UTF-8') ?></td>
                                                <td class="small"><?= htmlspecialchars($p['descricao'], ENT_QUOTES, 'UTF-8') ?></td>
                                                <td>
                                                    <?php if ((int) $p['ativo'] === 1): ?>
                                                        <span class="badge bg-success-subtle text-success">Ativo</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-danger-subtle text-danger">Inativo</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-end">
                                                    <a href="edit_produto.php?id=<?= (int) $p['id'] ?>" class="btn btn-sm btn-outline-primary" title="Editar"><i class="bi bi-pencil"></i> Editar</a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <p class="text-secondary small mt-2 mb-0">
                        <i class="bi bi-box-seam"></i> <?= count($produtos) ?> produto(s)
                    </p>
                <?php endif; ?>

                <script>
                function filtrarProdutos() {
                    const termo = document.getElementById('busca').value.toLowerCase();
                    const linhas = document.querySelectorAll('#tabela-produtos tbody tr');
                    linhas.forEach(linha => {
                        linha.style.display = linha.textContent.toLowerCase().includes(termo) ? '' : 'none';
                    });
                }
                </script>
<?php
require_once __DIR__ . '/partials/footer.php';
?>