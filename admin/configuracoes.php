<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

require_login();

$user      = current_user();
$page      = 'config';
$pageTitle = 'Config';

$erro = '';

$config = null;
try {
    $config = db()->query('SELECT id, email, senha FROM bl_tbConfig ORDER BY id ASC LIMIT 1')->fetch();
} catch (PDOException) {
    $erro = 'Não foi possível carregar as configurações.';
}

$email = $config !== false && $config !== null ? (string) $config['email'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify((string) ($_POST['csrf'] ?? ''))) {
        $erro = 'Sessão expirada. Recarregue a página e tente novamente.';
    } else {
        $novoEmail = trim((string) ($_POST['email'] ?? ''));
        $novaSenha = (string) ($_POST['senha'] ?? '');

        if ($novoEmail === '') {
            $erro = 'Informe o e-mail.';
        } elseif (filter_var($novoEmail, FILTER_VALIDATE_EMAIL) === false) {
            $erro = 'Informe um e-mail válido.';
        } elseif ($novaSenha !== '' && strlen($novaSenha) < 6) {
            $erro = 'A senha deve ter pelo menos 6 caracteres.';
        } else {
            try {
                if ($novaSenha !== '') {
                    $novoHash = password_hash($novaSenha, PASSWORD_DEFAULT);
                } else {
                    $novoHash = $config !== null && $config !== false ? (string) $config['senha'] : '';
                }

                if ($config === null || $config === false) {
                    db()->prepare(
                        'INSERT INTO bl_tbConfig (email, senha) VALUES (:email, :senha)'
                    )->execute(['email' => $novoEmail, 'senha' => $novoHash]);
                } else {
                    db()->prepare(
                        'UPDATE bl_tbConfig SET email = :email, senha = :senha WHERE id = :id'
                    )->execute([
                        'email' => $novoEmail,
                        'senha' => $novoHash,
                        'id'    => (int) $config['id'],
                    ]);
                }

                header('Location: configuracoes.php?ok=salvo');
                exit;
            } catch (PDOException) {
                $erro = 'Não foi possível salvar as configurações. Tente novamente.';
            }
        }
    }
}

if (isset($_GET['ok']) && $_GET['ok'] === 'salvo') {
    try {
        $config = db()->query('SELECT id, email, senha FROM bl_tbConfig ORDER BY id ASC LIMIT 1')->fetch();
        $email  = $config !== false && $config !== null ? (string) $config['email'] : '';
    } catch (PDOException) {
        // segue
    }
}

$senhaMascarada = $config !== null && $config !== false && (string) $config['senha'] !== ''
    ? '••••••••'
    : '—';

require_once __DIR__ . '/partials/header.php';
?>
                <header class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
                    <div>
                        <h1 class="h3 mb-1">Config</h1>
                        <p class="text-secondary mb-0">
                            Configurações gerais em <code>bl_tbConfig</code>
                        </p>
                    </div>
                </header>

                <?php if ($erro !== ''): ?>
                    <div class="alert alert-danger d-flex align-items-center gap-2" role="alert">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <span><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                <?php elseif (isset($_GET['ok']) && $_GET['ok'] === 'salvo'): ?>
                    <div class="alert alert-success d-flex align-items-center gap-2" role="alert">
                        <i class="bi bi-check-circle-fill"></i>
                        <span>Configurações salvas com sucesso.</span>
                    </div>
                <?php endif; ?>

                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h2 class="h6 mb-3"><i class="bi bi-gear"></i> Configurações atuais</h2>
                        <div class="row g-3 mb-4">
                            <div class="col-12 col-md-6">
                                <div class="card bg-light border-0">
                                    <div class="card-body py-3">
                                        <div class="text-secondary small"><i class="bi bi-envelope me-1"></i> E-mail</div>
                                        <div class="fw-bold"><?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?></div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12 col-md-6">
                                <div class="card bg-light border-0">
                                    <div class="card-body py-3">
                                        <div class="text-secondary small"><i class="bi bi-lock me-1"></i> Senha</div>
                                        <div class="fw-bold"><?= $senhaMascarada ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <h2 class="h6 mb-3"><i class="bi bi-pencil-square"></i> Alterar e-mail e senha</h2>
                        <form method="post" action="configuracoes.php" autocomplete="off">
                            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">

                            <div class="row g-3">
                                <div class="col-12 col-md-6">
                                    <label for="config-email" class="form-label">E-mail</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                        <input type="email" class="form-control" id="config-email" name="email"
                                               value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" required>
                                    </div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="config-senha" class="form-label">Nova senha</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                        <input type="password" class="form-control" id="config-senha" name="senha"
                                               placeholder="••••••••" autocomplete="new-password">
                                        <button type="button" class="btn btn-outline-secondary" id="toggleConfigSenha"
                                                tabindex="-1" aria-label="Mostrar senha" title="Mostrar senha">
                                            <i class="bi bi-eye" id="iconeConfigSenha"></i>
                                        </button>
                                    </div>
                                    <div class="form-text">Deixe em branco para manter a senha atual.</div>
                                </div>
                                <div class="col-12 d-flex justify-content-end">
                                    <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Salvar</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <script>
                (function () {
                    const botao = document.getElementById('toggleConfigSenha');
                    const input = document.getElementById('config-senha');
                    const icone = document.getElementById('iconeConfigSenha');

                    if (botao && input && icone) {
                        botao.addEventListener('click', function () {
                            const visivel = input.type === 'password';
                            input.type = visivel ? 'text' : 'password';
                            icone.classList.toggle('bi-eye', !visivel);
                            icone.classList.toggle('bi-eye-slash', visivel);
                            botao.setAttribute('aria-label', visivel ? 'Ocultar senha' : 'Mostrar senha');
                            botao.title = visivel ? 'Ocultar senha' : 'Mostrar senha';
                            input.focus();
                        });
                    }
                })();
                </script>
<?php
require_once __DIR__ . '/partials/footer.php';
?>