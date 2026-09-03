<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

if (current_user() !== null) {
    header('Location: dashboard.php');
    exit;
}

$erro  = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify((string) ($_POST['csrf'] ?? ''))) {
        $erro = 'Sessão expirada. Recarregue a página e tente novamente.';
    } else {
        $email = trim((string) ($_POST['email'] ?? ''));
        $senha = (string) ($_POST['senha'] ?? '');

        if ($email === '' || $senha === '') {
            $erro = 'Preencha e-mail e senha.';
        } else {
            try {
                $stmt = db()->prepare(
                    "SELECT * FROM bl_tbUsuario WHERE email = :email AND status = 'A' LIMIT 1"
                );
                $stmt->execute(['email' => $email]);
                $usuario = $stmt->fetch();

                if ($usuario !== false && password_verify($senha, $usuario['senha'])) {
                    login_user($usuario);
                    header('Location: dashboard.php');
                    exit;
                }

                $erro = 'E-mail ou senha inválidos.';
            } catch (PDOException) {
                $erro = 'Não foi possível acessar o banco de dados. Tente novamente mais tarde.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login · Belair Auto Peças</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            min-height: 100vh;
            background: #001f5b url('https://images.unsplash.com/photo-1487754180451-c456f719a1fc?auto=format&fit=crop&w=1920&q=80') center center / cover no-repeat;
        }

        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background: rgba(0, 26, 76, 0.72);
            z-index: 0;
        }

        .login-card {
            position: relative;
            z-index: 1;
            border: 0;
            border-radius: 1.25rem;
        }

        .login-card .brand-icon {
            width: 4.5rem;
            height: 4.5rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #001f5b;
            color: #fff;
            border-radius: 1rem;
            font-size: 2rem;
        }

        .form-control:focus {
            border-color: #0d6efd;
            box-shadow: 0 0 0 .25rem rgba(13, 110, 253, .15);
        }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center">
    <div class="container position-relative" style="z-index:1;">
        <div class="row justify-content-center">
            <div class="col-12 col-sm-9 col-md-6 col-lg-4">
                <div class="card login-card shadow-lg">
                    <div class="card-body p-4 p-md-5">

                        <div class="text-center mb-4">
                            <span class="brand-icon mb-3"><i class="bi bi-gear-wide-connected"></i></span>
                            <h1 class="h4 mb-1">Belair Auto Peças</h1>
                            <p class="text-secondary small mb-0">Acesso restrito · Área administrativa</p>
                        </div>

                        <?php if ($erro !== ''): ?>
                            <div class="alert alert-danger d-flex align-items-center gap-2 py-2" role="alert">
                                <i class="bi bi-exclamation-triangle-fill"></i>
                                <span><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                        <?php endif; ?>

                        <form method="post" action="login.php" autocomplete="off" novalidate>
                            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">

                            <div class="mb-3">
                                <label for="email" class="form-label">E-mail</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                    <input type="email" class="form-control" id="email" name="email"
                                           placeholder="seu@email.com" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                                           required autofocus>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label for="senha" class="form-label">Senha</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                    <input type="password" class="form-control" id="senha" name="senha"
                                           placeholder="••••••••" autocomplete="current-password" required>
                                    <button type="button" class="btn btn-outline-secondary" id="toggleSenha"
                                            tabindex="-1" aria-label="Mostrar senha" title="Mostrar senha">
                                        <i class="bi bi-eye" id="iconeSenha"></i>
                                    </button>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 py-2">
                                <i class="bi bi-box-arrow-in-right me-1"></i> Entrar
                            </button>
                        </form>

                        <p class="text-center text-secondary small mt-4 mb-0">
                            <i class="bi bi-shield-lock"></i> Conexão segura · Belair2000
                        </p>
                        <p class="text-center mb-0 mt-3">
                            <a href="/" class="link-primary small"><i class="bi bi-box-arrow-up-right me-1"></i> Ir para site</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    (function () {
        const botao = document.getElementById('toggleSenha');
        const input = document.getElementById('senha');
        const icone = document.getElementById('iconeSenha');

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
</body>
</html>