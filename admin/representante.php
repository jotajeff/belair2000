<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

require_login();

$user      = current_user();
$page      = 'representantes';
$pageTitle = 'Representantes';

$mensagem = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = (string) ($_POST['acao'] ?? '');
    $csrf = (string) ($_POST['csrf'] ?? '');

    if (!csrf_verify($csrf)) {
        $mensagem = ['tipo' => 'danger', 'texto' => 'Sessão expirada. Recarregue a página e tente novamente.'];
    } else {
        $estado        = trim((string) ($_POST['estado'] ?? ''));
        $regiao        = trim((string) ($_POST['regiao'] ?? ''));
        $empresa       = trim((string) ($_POST['empresa'] ?? ''));
        $representante = trim((string) ($_POST['representante'] ?? ''));
        $email         = trim((string) ($_POST['email'] ?? ''));
        $contatos      = trim((string) ($_POST['contatos'] ?? ''));
        $ativo         = isset($_POST['ativo']) ? 1 : 0;

        if ($estado === '' || $empresa === '' || $representante === '') {
            $mensagem = ['tipo' => 'danger', 'texto' => 'Preencha pelo menos estado, empresa e nome do representante.'];
        } elseif ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $mensagem = ['tipo' => 'danger', 'texto' => 'Informe um e-mail válido.'];
        } else {
            try {
                if ($acao === 'editar') {
                    $id = (int) ($_POST['id'] ?? 0);

                    if ($id <= 0) {
                        throw new RuntimeException('ID inválido.');
                    }

                    $stmt = db()->prepare(
                        'UPDATE bl_tbRepresentante
                            SET estado = :estado, regiao = :regiao, empresa = :empresa,
                                representante = :representante, email = :email, contatos = :contatos,
                                ativo = :ativo
                          WHERE id = :id'
                    );
                    $stmt->execute([
                        'estado'        => $estado,
                        'regiao'        => $regiao === '' ? null : $regiao,
                        'empresa'       => $empresa,
                        'representante' => $representante,
                        'email'         => $email === '' ? null : $email,
                        'contatos'      => $contatos === '' ? null : $contatos,
                        'ativo'         => $ativo,
                        'id'            => $id,
                    ]);

                    header('Location: representante.php?ok=editado');
                    exit;
                }

                $stmt = db()->prepare(
                    'INSERT INTO bl_tbRepresentante
                        (estado, regiao, empresa, representante, email, contatos, ativo)
                     VALUES (:estado, :regiao, :empresa, :representante, :email, :contatos, :ativo)'
                );
                $stmt->execute([
                    'estado'        => $estado,
                    'regiao'        => $regiao === '' ? null : $regiao,
                    'empresa'       => $empresa,
                    'representante' => $representante,
                    'email'         => $email === '' ? null : $email,
                    'contatos'      => $contatos === '' ? null : $contatos,
                    'ativo'         => $ativo,
                ]);

                header('Location: representante.php?ok=criado');
                exit;
            } catch (PDOException) {
                $mensagem = ['tipo' => 'danger', 'texto' => 'Não foi possível salvar o representante. Tente novamente.'];
            } catch (RuntimeException $e) {
                $mensagem = ['tipo' => 'danger', 'texto' => $e->getMessage()];
            }
        }
    }
}

if (isset($_GET['ok'])) {
    $mensagem = match ($_GET['ok']) {
        'criado'  => ['tipo' => 'success', 'texto' => 'Representante criado com sucesso.'],
        'editado' => ['tipo' => 'success', 'texto' => 'Representante atualizado com sucesso.'],
        default   => null,
    };
}

$editingId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;

$busca = trim((string) ($_GET['busca'] ?? ''));

$representantes = [];
try {
    $sql = 'SELECT id, estado, regiao, empresa, representante, email, contatos, ativo, created_at, updated_at
              FROM bl_tbRepresentante';
    $params = [];

    if ($busca !== '') {
        $sql .= ' WHERE estado LIKE :busca
                    OR empresa LIKE :busca
                    OR representante LIKE :busca
                    OR email LIKE :busca';
        $params['busca'] = "%{$busca}%";
    }

    $sql .= ' ORDER BY estado, empresa';

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $representantes = $stmt->fetchAll();
} catch (PDOException) {
    $mensagem = ['tipo' => 'danger', 'texto' => 'Não foi possível carregar os representantes. Tente novamente.'];
}

$editando = null;

if ($editingId > 0) {
    foreach ($representantes as $r) {
        if ((int) $r['id'] === $editingId) {
            $editando = $r;
            break;
        }
    }
}

require_once __DIR__ . '/partials/header.php';
?>
                <header class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
                    <div>
                        <h1 class="h3 mb-1">Representantes</h1>
                        <p class="text-secondary mb-0">
                            Representantes cadastrados em <code>bl_tbRepresentante</code>
                        </p>
                    </div>
                    <span class="badge bg-secondary-subtle text-secondary">
                        <i class="bi bi-people"></i> <?= count($representantes) ?> representante(s)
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
                        <h2 class="h6 mb-3"><i class="bi bi-person-plus"></i> Novo representante</h2>
                        <form method="post" action="representante.php" class="row g-2">
                            <input type="hidden" name="acao" value="criar">
                            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                            <div class="col-12 col-md-6 col-lg-3">
                                <label class="form-label">Estado</label>
                                <input type="text" name="estado" class="form-control" maxlength="100" placeholder="Ex.: SÃO PAULO" required>
                            </div>
                            <div class="col-12 col-md-6 col-lg-3">
                                <label class="form-label">Região</label>
                                <input type="text" name="regiao" class="form-control" maxlength="500" placeholder="Cidades atendidas (opcional)">
                            </div>
                            <div class="col-12 col-md-6 col-lg-4">
                                <label class="form-label">Empresa</label>
                                <input type="text" name="empresa" class="form-control" maxlength="200" required>
                            </div>
                            <div class="col-12 col-md-6 col-lg-2">
                                <label class="form-label">Representante</label>
                                <input type="text" name="representante" class="form-control" maxlength="150" required>
                            </div>
                            <div class="col-12 col-md-6 col-lg-4">
                                <label class="form-label">E-mail</label>
                                <input type="email" name="email" class="form-control" maxlength="150">
                            </div>
                            <div class="col-12 col-md-6 col-lg-5">
                                <label class="form-label">Contatos</label>
                                <input type="text" name="contatos" class="form-control" maxlength="255" placeholder="Telefones separados por /">
                            </div>
                            <div class="col-12 col-md-6 col-lg-2">
                                <div class="form-check mt-4">
                                    <input type="checkbox" name="ativo" class="form-check-input" id="novo-ativo" checked>
                                    <label class="form-check-label" for="novo-ativo">Ativo</label>
                                </div>
                            </div>
                            <div class="col-12 col-lg-1 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-save"></i> Salvar</button>
                            </div>
                        </form>
                    </div>
                </div>

                <?php if ($editando !== null): ?>
                    <form id="form-editar" method="post" action="representante.php">
                        <input type="hidden" name="acao" value="editar">
                        <input type="hidden" name="id" value="<?= (int) $editando['id'] ?>">
                        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                    </form>
                <?php endif; ?>

                <div class="d-flex justify-content-end mb-2">
                    <form method="get" action="representante.php" class="d-flex gap-2">
                        <input type="search" name="busca" class="form-control form-control-sm" style="width:260px"
                               placeholder="Buscar por estado, empresa, nome ou e-mail…"
                               value="<?= htmlspecialchars($busca, ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit" class="btn btn-sm btn-outline-primary"><i class="bi bi-search"></i></button>
                        <?php if ($busca !== ''): ?>
                            <a href="representante.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-x-lg"></i></a>
                        <?php endif; ?>
                    </form>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Estado</th>
                                        <th>Empresa</th>
                                        <th>Representante</th>
                                        <th>E-mail</th>
                                        <th>Contatos</th>
                                        <th>Status</th>
                                        <th class="text-end">Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($representantes === []): ?>
                                        <tr>
                                            <td colspan="8" class="text-center text-secondary py-4">
                                                Nenhum representante encontrado.
                                            </td>
                                        </tr>
                                    <?php endif; ?>

                                    <?php foreach ($representantes as $r): ?>
                                        <?php if ($editando !== null && (int) $r['id'] === (int) $editando['id']): ?>
                                            <tr class="table-primary">
                                                <td class="text-secondary"><?= (int) $r['id'] ?></td>
                                                <td><input type="text" name="estado" form="form-editar" class="form-control form-control-sm" maxlength="100" value="<?= htmlspecialchars($r['estado'], ENT_QUOTES, 'UTF-8') ?>" required></td>
                                                <td><input type="text" name="empresa" form="form-editar" class="form-control form-control-sm" maxlength="200" value="<?= htmlspecialchars($r['empresa'], ENT_QUOTES, 'UTF-8') ?>" required></td>
                                                <td><input type="text" name="representante" form="form-editar" class="form-control form-control-sm" maxlength="150" value="<?= htmlspecialchars($r['representante'], ENT_QUOTES, 'UTF-8') ?>" required></td>
                                                <td><input type="email" name="email" form="form-editar" class="form-control form-control-sm" maxlength="150" value="<?= htmlspecialchars($r['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></td>
                                                <td><input type="text" name="contatos" form="form-editar" class="form-control form-control-sm" maxlength="255" value="<?= htmlspecialchars($r['contatos'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></td>
                                                <td>
                                                    <div class="form-check">
                                                        <input type="checkbox" name="ativo" form="form-editar" class="form-check-input" id="editar-ativo" <?= (int) $r['ativo'] === 1 ? 'checked' : '' ?>>
                                                        <label class="form-check-label" for="editar-ativo">Ativo</label>
                                                    </div>
                                                </td>
                                                <td class="text-end text-nowrap">
                                                    <button type="submit" form="form-editar" class="btn btn-sm btn-success"><i class="bi bi-check-lg"></i> Salvar</button>
                                                    <a href="representante.php<?= $busca !== '' ? '?busca=' . urlencode($busca) : '' ?>" class="btn btn-sm btn-outline-secondary" title="Cancelar"><i class="bi bi-x-lg"></i></a>
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <tr>
                                                <td class="text-secondary"><?= (int) $r['id'] ?></td>
                                                <td><strong><?= htmlspecialchars($r['estado'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                                <td><?= htmlspecialchars($r['empresa'], ENT_QUOTES, 'UTF-8') ?></td>
                                                <td><?= htmlspecialchars($r['representante'], ENT_QUOTES, 'UTF-8') ?></td>
                                                <td class="small"><?= htmlspecialchars($r['email'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                                                <td class="small text-secondary"><?= htmlspecialchars($r['contatos'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                                                <td>
                                                    <?php if ((int) $r['ativo'] === 1): ?>
                                                        <span class="badge bg-success-subtle text-success">Ativo</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-danger-subtle text-danger">Inativo</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-end">
                                                    <a href="representante.php?edit=<?= (int) $r['id'] ?><?= $busca !== '' ? '&busca=' . urlencode($busca) : '' ?>" class="btn btn-sm btn-outline-primary" title="Editar"><i class="bi bi-pencil"></i> Editar</a>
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