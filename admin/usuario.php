<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

require_login();

$user      = current_user();
$page      = 'usuarios';
$pageTitle = 'Usuários';

$ehAdmin = (string) $user['nivel'] === '1';

$usuarios = [];
$mensagem = null;
$editando = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = (string) ($_POST['acao'] ?? '');
    $csrf = (string) ($_POST['csrf'] ?? '');

    if (!csrf_verify($csrf)) {
        $mensagem = ['tipo' => 'danger', 'texto' => 'Sessão expirada. Recarregue a página e tente novamente.'];
    } elseif ($acao === 'criar' && $ehAdmin) {
        $nome      = trim((string) ($_POST['nome'] ?? ''));
        $email     = trim((string) ($_POST['email'] ?? ''));
        $idCliente = (int) ($_POST['id_cliente'] ?? 0);
        $nivel     = (string) ($_POST['nivel'] ?? '');
        $senha     = (string) ($_POST['senha'] ?? '');
        $status    = isset($_POST['status']) ? 'A' : 'I';

        if ($nome === '' || $email === '' || $senha === '') {
            $mensagem = ['tipo' => 'danger', 'texto' => 'Preencha nome, e-mail e senha.'];
        } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $mensagem = ['tipo' => 'danger', 'texto' => 'Informe um e-mail válido.'];
        } elseif (!in_array($nivel, ['1', '2', '3'], true)) {
            $mensagem = ['tipo' => 'danger', 'texto' => 'Selecione um nível válido.'];
        } elseif (strlen($senha) < 6) {
            $mensagem = ['tipo' => 'danger', 'texto' => 'A senha deve ter pelo menos 6 caracteres.'];
        } else {
            try {
                $existe = db()->prepare('SELECT id FROM bl_tbUsuario WHERE email = :email LIMIT 1');
                $existe->execute(['email' => $email]);

                if ($existe->fetchColumn() !== false) {
                    $mensagem = ['tipo' => 'danger', 'texto' => 'Já existe um usuário com este e-mail.'];
                } else {
                    db()->prepare(
                        'INSERT INTO bl_tbUsuario (id_cliente, nivel, nome, email, senha, status, dtCriacao)
                         VALUES (:id_cliente, :nivel, :nome, :email, :senha, :status, CURDATE())'
                    )->execute([
                        'id_cliente' => $idCliente,
                        'nivel'      => $nivel,
                        'nome'       => $nome,
                        'email'      => $email,
                        'senha'      => password_hash($senha, PASSWORD_DEFAULT),
                        'status'     => $status,
                    ]);

                    header('Location: usuario.php?ok=criado');
                    exit;
                }
            } catch (PDOException) {
                $mensagem = ['tipo' => 'danger', 'texto' => 'Não foi possível criar o usuário. Tente novamente.'];
            }
        }
    } elseif ($acao === 'status' && $ehAdmin) {
        $id     = (int) ($_POST['id'] ?? 0);
        $status = (string) ($_POST['status'] ?? '');

        if ($id <= 0 || !in_array($status, ['A', 'I'], true)) {
            $mensagem = ['tipo' => 'danger', 'texto' => 'Usuário inválido.'];
        } elseif ($id === (int) $user['id']) {
            $mensagem = ['tipo' => 'danger', 'texto' => 'Você não pode alterar o status do seu próprio usuário.'];
        } else {
            try {
                db()->prepare('UPDATE bl_tbUsuario SET status = :status WHERE id = :id')
                    ->execute(['status' => $status, 'id' => $id]);

                header('Location: usuario.php?ok=status');
                exit;
            } catch (PDOException) {
                $mensagem = ['tipo' => 'danger', 'texto' => 'Não foi possível alterar o status. Tente novamente.'];
            }
        }
    } elseif ($acao === 'senha') {
        $id      = (int) ($_POST['id'] ?? 0);
        $senhaAt = (string) ($_POST['senha_atual'] ?? '');
        $nova    = (string) ($_POST['nova_senha'] ?? '');
        $conf    = (string) ($_POST['confirmar_senha'] ?? '');

        if ($id <= 0) {
            $mensagem = ['tipo' => 'danger', 'texto' => 'Usuário inválido.'];
        } elseif ($nova === '' || $conf === '') {
            $mensagem = ['tipo' => 'danger', 'texto' => 'Preencha a nova senha e a confirmação.'];
        } elseif ($nova !== $conf) {
            $mensagem = ['tipo' => 'danger', 'texto' => 'A confirmação não confere com a nova senha.'];
        } elseif (strlen($nova) < 6) {
            $mensagem = ['tipo' => 'danger', 'texto' => 'A nova senha deve ter pelo menos 6 caracteres.'];
        } else {
            try {
                if ($id === (int) $user['id']) {
                    $stmt = db()->prepare('SELECT id, email, senha FROM bl_tbUsuario WHERE id = :id LIMIT 1');
                    $stmt->execute(['id' => $id]);
                    $alvo = $stmt->fetch();

                    if ($alvo === false || $alvo === null || !password_verify($senhaAt, (string) $alvo['senha'])) {
                        $mensagem = ['tipo' => 'danger', 'texto' => 'Senha atual incorreta.'];
                        $alvo = null;
                    }
                } else {
                    $alvo = null;
                    if ($ehAdmin) {
                        $stmt = db()->prepare('SELECT id, email, senha FROM bl_tbUsuario WHERE id = :id LIMIT 1');
                        $stmt->execute(['id' => $id]);
                        $alvo = $stmt->fetch();
                    }
                }

                if ($alvo === null || $alvo === false) {
                    if ($mensagem === null) {
                        $mensagem = ['tipo' => 'danger', 'texto' => 'Usuário não encontrado.'];
                    }
                } else {
                    db()->prepare('UPDATE bl_tbUsuario SET senha = :senha WHERE id = :id')
                        ->execute(['senha' => password_hash($nova, PASSWORD_DEFAULT), 'id' => (int) $alvo['id']]);

                    header('Location: usuario.php?ok=senha');
                    exit;
                }
            } catch (PDOException) {
                $mensagem = ['tipo' => 'danger', 'texto' => 'Não foi possível alterar a senha. Tente novamente.'];
            }
        }
    } else {
        $mensagem = ['tipo' => 'danger', 'texto' => 'Ação não permitida.'];
    }
}

if (isset($_GET['ok'])) {
    $mensagem = match ($_GET['ok']) {
        'criado' => ['tipo' => 'success', 'texto' => 'Usuário criado com sucesso.'],
        'status' => ['tipo' => 'success', 'texto' => 'Status do usuário atualizado.'],
        'senha'  => ['tipo' => 'success', 'texto' => 'Senha alterada com sucesso.'],
        default  => null,
    };
}

try {
    $usuarios = db()->query(
        'SELECT id, id_cliente, nivel, nome, email, senha, status, dtCriacao
           FROM bl_tbUsuario
          ORDER BY nome ASC'
    )->fetchAll();
} catch (PDOException) {
    $mensagem = ['tipo' => 'danger', 'texto' => 'Não foi possível carregar os usuários.'];
}

$editingId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;

if ($editingId > 0) {
    foreach ($usuarios as $u) {
        if ((int) $u['id'] === $editingId) {
            $editando = $u;
            break;
        }
    }
}

require_once __DIR__ . '/partials/header.php';
?>
                <header class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
                    <div>
                        <h1 class="h3 mb-1">Usuários</h1>
                        <p class="text-secondary mb-0">
                            Usuários cadastrados em <code>bl_tbUsuario</code>
                        </p>
                    </div>
                    <span class="badge bg-secondary-subtle text-secondary">
                        <i class="bi bi-people"></i> <?= count($usuarios) ?> usuário(s) · <?= nivel_label($user['nivel']) ?>
                    </span>
                </header>

                <?php if ($mensagem !== null): ?>
                    <div class="alert alert-<?= $mensagem['tipo'] ?> d-flex align-items-center gap-2" role="alert">
                        <i class="bi bi-<?= $mensagem['tipo'] === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill' ?>"></i>
                        <span><?= htmlspecialchars($mensagem['texto'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                <?php endif; ?>

                <?php if ($ehAdmin): ?>
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-body">
                            <h2 class="h6 mb-3"><i class="bi bi-person-plus"></i> Novo usuário</h2>
                            <form method="post" action="usuario.php" class="row g-2">
                                <input type="hidden" name="acao" value="criar">
                                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                                <div class="col-12 col-md-6 col-lg-3">
                                    <label class="form-label">Nome</label>
                                    <input type="text" name="nome" class="form-control" maxlength="50" required>
                                </div>
                                <div class="col-12 col-md-6 col-lg-3">
                                    <label class="form-label">E-mail</label>
                                    <input type="email" name="email" class="form-control" maxlength="50" required>
                                </div>
                                <div class="col-6 col-md-3 col-lg-2">
                                    <label class="form-label">ID Cliente</label>
                                    <input type="number" name="id_cliente" class="form-control" value="1" min="1">
                                </div>
                                <div class="col-6 col-md-3 col-lg-2">
                                    <label class="form-label">Nível</label>
                                    <select name="nivel" class="form-select" required>
                                        <option value="1">Administrador</option>
                                        <option value="2">Gerente</option>
                                        <option value="3" selected>Operador</option>
                                    </select>
                                </div>
                                <div class="col-12 col-md-6 col-lg-2">
                                    <label class="form-label">Senha</label>
                                    <input type="password" name="senha" class="form-control" minlength="6" required>
                                </div>
                                <div class="col-12 col-md-6 col-lg-2 d-flex align-items-end">
                                    <div class="form-check mb-2">
                                        <input type="checkbox" name="status" class="form-check-input" id="novo-status" checked>
                                        <label class="form-check-label" for="novo-status">Ativo</label>
                                    </div>
                                </div>
                                <div class="col-12 col-lg-2 d-flex align-items-end">
                                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-save"></i> Salvar</button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($editando !== null): ?>
                    <form id="form-editar" method="post" action="usuario.php">
                        <input type="hidden" name="acao" value="senha">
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
                                        <th>E-mail</th>
                                        <th>Nível</th>
                                        <th>Status</th>
                                        <th>Criado em</th>
                                        <th class="text-end">Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($usuarios === []): ?>
                                        <tr>
                                            <td colspan="7" class="text-center text-secondary py-4">
                                                Nenhum usuário encontrado.
                                            </td>
                                        </tr>
                                    <?php endif; ?>

                                    <?php foreach ($usuarios as $u): ?>
                                        <?php if ($editando !== null && (int) $u['id'] === (int) $editando['id']): ?>
                                            <tr class="table-primary">
                                                <td class="text-secondary"><?= (int) $u['id'] ?></td>
                                                <td><strong><?= htmlspecialchars($u['nome'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                                <td class="small"><?= htmlspecialchars($u['email'], ENT_QUOTES, 'UTF-8') ?></td>
                                                <td><?= nivel_label($u['nivel']) ?></td>
                                                <td>
                                                    <?php if ($u['status'] === 'A'): ?>
                                                        <span class="badge bg-success-subtle text-success">Ativo</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-danger-subtle text-danger">Inativo</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="small text-secondary"><?= htmlspecialchars($u['dtCriacao'], ENT_QUOTES, 'UTF-8') ?></td>
                                                <td class="text-end text-nowrap" style="min-width:280px;">
                                                    <input type="password" name="senha_atual" form="form-editar" class="form-control form-control-sm d-inline-block" style="width:130px;" placeholder="Senha atual" <?= (int) $u['id'] === (int) $user['id'] ? 'required' : 'disabled' ?>>
                                                    <input type="password" name="nova_senha" form="form-editar" class="form-control form-control-sm d-inline-block" style="width:130px;" placeholder="Nova senha" minlength="6" required>
                                                    <input type="password" name="confirmar_senha" form="form-editar" class="form-control form-control-sm d-inline-block" style="width:130px;" placeholder="Confirmar" minlength="6" required>
                                                    <button type="submit" form="form-editar" class="btn btn-sm btn-success"><i class="bi bi-check-lg"></i></button>
                                                    <a href="usuario.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-x-lg"></i></a>
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <tr>
                                                <td class="text-secondary"><?= (int) $u['id'] ?></td>
                                                <td>
                                                    <strong><?= htmlspecialchars($u['nome'], ENT_QUOTES, 'UTF-8') ?></strong>
                                                    <?php if ((int) $u['id'] === (int) $user['id']): ?>
                                                        <span class="badge bg-secondary-subtle text-secondary">você</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="small"><?= htmlspecialchars($u['email'], ENT_QUOTES, 'UTF-8') ?></td>
                                                <td><?= nivel_label($u['nivel']) ?></td>
                                                <td>
                                                    <?php if ($u['status'] === 'A'): ?>
                                                        <span class="badge bg-success-subtle text-success">Ativo</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-danger-subtle text-danger">Inativo</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="small text-secondary"><?= htmlspecialchars($u['dtCriacao'], ENT_QUOTES, 'UTF-8') ?></td>
                                                <td class="text-end text-nowrap">
                                                    <a href="usuario.php?edit=<?= (int) $u['id'] ?>" class="btn btn-sm btn-outline-primary" title="Alterar senha"><i class="bi bi-key"></i> Senha</a>
                                                    <?php if ($ehAdmin && (int) $u['id'] !== (int) $user['id']): ?>
                                                        <form method="post" action="usuario.php" class="d-inline">
                                                            <input type="hidden" name="acao" value="status">
                                                            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                                                            <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                                            <input type="hidden" name="status" value="<?= $u['status'] === 'A' ? 'I' : 'A' ?>">
                                                            <button type="submit" class="btn btn-sm <?= $u['status'] === 'A' ? 'btn-outline-danger' : 'btn-outline-success' ?>" title="<?= $u['status'] === 'A' ? 'Desativar usuário' : 'Ativar usuário' ?>">
                                                                <i class="bi bi-<?= $u['status'] === 'A' ? 'toggle-off' : 'toggle-on' ?>"></i>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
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