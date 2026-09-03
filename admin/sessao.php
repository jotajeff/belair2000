<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

require_login();

$user      = current_user();
$page      = 'sessoes';
$pageTitle = 'Sessões';

$mensagem = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = (string) ($_POST['acao'] ?? '');
    $csrf = (string) ($_POST['csrf'] ?? '');

    if (!csrf_verify($csrf)) {
        $mensagem = ['tipo' => 'danger', 'texto' => 'Sessão expirada. Recarregue a página e tente novamente.'];
    } else {
        $nome  = trim((string) ($_POST['sessao'] ?? ''));
        $ativo = isset($_POST['ativo']) ? 1 : 0;

        if ($nome === '') {
            $mensagem = ['tipo' => 'danger', 'texto' => 'Informe o nome da sessão.'];
        } else {
            try {
                if ($acao === 'editar') {
                    $id = (int) ($_POST['id'] ?? 0);

                    if ($id <= 0) {
                        throw new RuntimeException('ID inválido.');
                    }

                    $stmt = db()->prepare(
                        'UPDATE bl_tbSessao SET sessao = :sessao, ativo = :ativo WHERE id = :id'
                    );
                    $stmt->execute(['sessao' => $nome, 'ativo' => $ativo, 'id' => $id]);

                    header('Location: sessao.php?ok=editada');
                    exit;
                }

                $stmt = db()->prepare(
                    'INSERT INTO bl_tbSessao (sessao, ativo, created_at) VALUES (:sessao, :ativo, NOW())'
                );
                $stmt->execute(['sessao' => $nome, 'ativo' => $ativo]);

                header('Location: sessao.php?ok=criada');
                exit;
            } catch (PDOException) {
                $mensagem = ['tipo' => 'danger', 'texto' => 'Não foi possível salvar a sessão. Tente novamente.'];
            } catch (RuntimeException $e) {
                $mensagem = ['tipo' => 'danger', 'texto' => $e->getMessage()];
            }
        }
    }
}

if (isset($_GET['ok'])) {
    $mensagem = match ($_GET['ok']) {
        'criada'  => ['tipo' => 'success', 'texto' => 'Sessão criada com sucesso.'],
        'editada' => ['tipo' => 'success', 'texto' => 'Sessão atualizada com sucesso.'],
        default   => null,
    };
}

$editingId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;

$sessoes = [];
try {
    $sessoes = db()->query(
        "SELECT s.id, s.sessao, s.ativo, s.created_at, COUNT(p.id) AS total_produtos
           FROM bl_tbSessao s
           LEFT JOIN bl_tbProduto p ON p.sessao = s.id
          GROUP BY s.id, s.sessao, s.ativo, s.created_at
          ORDER BY s.sessao"
    )->fetchAll();
} catch (PDOException) {
    $mensagem = ['tipo' => 'danger', 'texto' => 'Não foi possível carregar as sessões. Tente novamente.'];
}

$editando = null;

if ($editingId > 0) {
    foreach ($sessoes as $s) {
        if ((int) $s['id'] === $editingId) {
            $editando = $s;
            break;
        }
    }
}

require_once __DIR__ . '/partials/header.php';
?>
                <header class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
                    <div>
                        <h1 class="h3 mb-1">Sessões</h1>
                        <p class="text-secondary mb-0">
                            Sessões de produtos cadastradas em <code>bl_tbSessao</code>
                        </p>
                    </div>
                    <span class="badge bg-secondary-subtle text-secondary">
                        <i class="bi bi-tags"></i> <?= count($sessoes) ?> sessão(ões)
                    </span>
                </header>

                <?php if ($mensagem !== null): ?>
                    <div class="alert alert-<?= $mensagem['tipo'] ?> d-flex align-items-center gap-2" role="alert">
                        <i class="bi bi-<?= $mensagem['tipo'] === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill' ?>"></i>
                        <span><?= htmlspecialchars($mensagem['texto'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                <?php endif; ?>

                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body">
                        <h2 class="h6 mb-3"><i class="bi bi-plus-circle"></i> Nova sessão</h2>
                        <form method="post" action="sessao.php" class="row g-2 align-items-end">
                            <input type="hidden" name="acao" value="criar">
                            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                            <div class="col-12 col-md-6">
                                <label for="nova-sessao" class="form-label">Nome da sessão</label>
                                <input type="text" id="nova-sessao" name="sessao" class="form-control"
                                       maxlength="256" placeholder="Ex.: Tubos de Refrigeração" required>
                            </div>
                            <div class="col-12 col-md-3">
                                <div class="form-check mb-1">
                                    <input type="checkbox" name="ativo" class="form-check-input" id="nova-ativo" checked>
                                    <label class="form-check-label" for="nova-ativo">Ativa</label>
                                </div>
                            </div>
                            <div class="col-12 col-md-3">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-save"></i> Salvar
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <?php if ($editando !== null): ?>
                    <form id="form-editar" method="post" action="sessao.php">
                        <input type="hidden" name="acao" value="editar">
                        <input type="hidden" name="id" value="<?= (int) $editando['id'] ?>">
                        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                    </form>
                <?php endif; ?>

                <div class="card border-0 shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Nome</th>
                                        <th>Produtos</th>
                                        <th>Status</th>
                                        <th>Criada em</th>
                                        <th class="text-end">Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($sessoes === []): ?>
                                        <tr>
                                            <td colspan="6" class="text-center text-secondary py-4">
                                                Nenhuma sessão cadastrada.
                                            </td>
                                        </tr>
                                    <?php endif; ?>

                                    <?php foreach ($sessoes as $s): ?>
                                        <?php if ($editando !== null && (int) $s['id'] === (int) $editando['id']): ?>
                                            <tr class="table-primary">
                                                <td class="text-secondary"><?= (int) $s['id'] ?></td>
                                                <td>
                                                    <input type="text" name="sessao" form="form-editar"
                                                           class="form-control form-control-sm"
                                                           maxlength="256" required
                                                           value="<?= htmlspecialchars($s['sessao'], ENT_QUOTES, 'UTF-8') ?>">
                                                </td>
                                                <td><?= (int) $s['total_produtos'] ?></td>
                                                <td>
                                                    <div class="form-check">
                                                        <input type="checkbox" name="ativo" form="form-editar"
                                                               class="form-check-input" id="editar-ativo"
                                                               <?= (int) $s['ativo'] === 1 ? 'checked' : '' ?>>
                                                        <label class="form-check-label" for="editar-ativo">Ativa</label>
                                                    </div>
                                                </td>
                                                <td class="text-secondary small"><?= date('d/m/Y H:i', strtotime((string) $s['created_at'])) ?></td>
                                                <td class="text-end">
                                                    <button type="submit" form="form-editar" class="btn btn-sm btn-success">
                                                        <i class="bi bi-check-lg"></i> Salvar
                                                    </button>
                                                    <a href="sessao.php" class="btn btn-sm btn-outline-secondary" title="Cancelar">
                                                        <i class="bi bi-x-lg"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <tr>
                                                <td class="text-secondary"><?= (int) $s['id'] ?></td>
                                                <td><strong><?= htmlspecialchars($s['sessao'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                                <td><span class="badge bg-primary-subtle text-primary"><?= (int) $s['total_produtos'] ?></span></td>
                                                <td>
                                                    <?php if ((int) $s['ativo'] === 1): ?>
                                                        <span class="badge bg-success-subtle text-success">Ativa</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-danger-subtle text-danger">Inativa</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-secondary small"><?= date('d/m/Y H:i', strtotime((string) $s['created_at'])) ?></td>
                                                <td class="text-end">
                                                    <a href="sessao.php?edit=<?= (int) $s['id'] ?>" class="btn btn-sm btn-outline-primary" title="Editar">
                                                        <i class="bi bi-pencil"></i> Editar
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
<?php
require_once __DIR__ . '/partials/footer.php';
?>