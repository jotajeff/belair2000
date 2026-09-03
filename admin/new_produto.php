<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

require_login();

$user      = current_user();
$page      = 'produtos';
$pageTitle = 'Novo produto';

$erro = '';
$valores = [
    'sessao'        => '',
    'numero_belair' => '',
    'numero_oem'    => '',
    'montadora'     => '',
    'descricao'     => '',
    'aplicacao'     => '',
    'ativo'         => 1,
];

$sessoes = [];
try {
    $sessoes = db()->query('SELECT id, sessao FROM bl_tbSessao ORDER BY sessao')->fetchAll();
} catch (PDOException) {
    // segue sem a lista de sessões
}

$dirUpload = __DIR__ . '/../assets/img/produtos/';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify((string) ($_POST['csrf'] ?? ''))) {
        $erro = 'Sessão expirada. Recarregue a página e tente novamente.';
    } else {
        $valores['sessao']        = (int) ($_POST['sessao'] ?? 0);
        $valores['numero_belair'] = trim((string) ($_POST['numero_belair'] ?? ''));
        $valores['numero_oem']    = trim((string) ($_POST['numero_oem'] ?? ''));
        $valores['montadora']     = trim((string) ($_POST['montadora'] ?? ''));
        $valores['descricao']     = trim((string) ($_POST['descricao'] ?? ''));
        $valores['aplicacao']     = trim((string) ($_POST['aplicacao'] ?? ''));
        $valores['ativo']         = isset($_POST['ativo']) ? 1 : 0;

        $sessaoValida = false;
        foreach ($sessoes as $s) {
            if ((int) $s['id'] === $valores['sessao']) { $sessaoValida = true; break; }
        }

        if ($valores['sessao'] <= 0 || !$sessaoValida) {
            $erro = 'Selecione uma sessão.';
        } elseif ($valores['numero_belair'] === '' || $valores['montadora'] === '' || $valores['descricao'] === '') {
            $erro = 'Preencha pelo menos nº Belair, montadora e descrição.';
        } else {
            $novoImg = null;
            $arquivo = $_FILES['img'] ?? null;

            if (is_array($arquivo) && (($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE)) {
                if (($arquivo['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
                    $erro = 'Falha no upload da imagem (código ' . (int) $arquivo['error'] . ').';
                } else {
                    $ext        = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));
                    $permitidas = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                    $mime       = function_exists('mime_content_type') ? (mime_content_type($arquivo['tmp_name']) ?: '') : '';

                    if (!in_array($ext, $permitidas, true) || ($mime !== '' && strpos($mime, 'image/') !== 0)) {
                        $erro = 'A imagem deve ser um arquivo JPG, PNG, GIF ou WebP.';
                    } elseif (!is_dir($dirUpload) && !mkdir($dirUpload, 0775, true) && !is_dir($dirUpload)) {
                        $erro = 'Não foi possível criar a pasta assets/img/produtos.';
                    } elseif (!is_writable($dirUpload)) {
                        $erro = 'A pasta assets/img/produtos não tem permissão de escrita.';
                    } else {
                        $novoImg = $arquivo;
                        $novoExt = $ext;
                    }
                }
            }

            if ($erro === '') {
                try {
                    $stmt = db()->prepare(
                        'INSERT INTO bl_tbProduto
                            (sessao, numero_belair, numero_oem, montadora, descricao, aplicacao, ativo)
                         VALUES (:sessao, :numero_belair, :numero_oem, :montadora, :descricao, :aplicacao, :ativo)'
                    );
                    $stmt->execute([
                        'sessao'        => $valores['sessao'],
                        'numero_belair' => $valores['numero_belair'],
                        'numero_oem'    => $valores['numero_oem'],
                        'montadora'     => $valores['montadora'],
                        'descricao'     => $valores['descricao'],
                        'aplicacao'     => $valores['aplicacao'],
                        'ativo'         => $valores['ativo'],
                    ]);

                    $novoId = (int) db()->lastInsertId();

                    if ($novoImg !== null) {
                        $nome = 'produto_' . $novoId . '.' . $novoExt;
                        if (move_uploaded_file($novoImg['tmp_name'], $dirUpload . $nome)) {
                            db()->prepare('UPDATE bl_tbProduto SET img = :img WHERE id = :id')
                                ->execute(['img' => $nome, 'id' => $novoId]);
                        }
                    }

                    header('Location: produto.php?ok=criado');
                    exit;
                } catch (PDOException) {
                    $erro = 'Não foi possível salvar o produto. Tente novamente.';
                }
            }
        }
    }
}

require_once __DIR__ . '/partials/header.php';
?>
                <header class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
                    <div>
                        <h1 class="h3 mb-1">Novo produto</h1>
                        <p class="text-secondary mb-0">
                            Cadastre um novo produto em <code>bl_tbProduto</code>
                        </p>
                    </div>
                    <a href="produto.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Voltar</a>
                </header>

                <?php if ($erro !== ''): ?>
                    <div class="alert alert-danger d-flex align-items-center gap-2" role="alert">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <span><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                <?php endif; ?>

                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <form method="post" action="new_produto.php" enctype="multipart/form-data">
                            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">

                            <div class="row g-3">
                                <div class="col-12 col-md-6 col-lg-4">
                                    <label class="form-label">Sessão</label>
                                    <select name="sessao" class="form-select" required>
                                        <option value="">Selecione…</option>
                                        <?php foreach ($sessoes as $s): ?>
                                            <option value="<?= (int) $s['id'] ?>" <?= (int) $valores['sessao'] === (int) $s['id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($s['sessao'], ENT_QUOTES, 'UTF-8') ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12 col-md-6 col-lg-4">
                                    <label class="form-label">Nº Belair</label>
                                    <input type="text" name="numero_belair" class="form-control" maxlength="20" placeholder="Ex.: B-001" value="<?= htmlspecialchars($valores['numero_belair'], ENT_QUOTES, 'UTF-8') ?>" required>
                                </div>
                                <div class="col-12 col-md-6 col-lg-4">
                                    <label class="form-label">Nº OEM</label>
                                    <input type="text" name="numero_oem" class="form-control" maxlength="256" placeholder="Ex.: 93.267.581" value="<?= htmlspecialchars($valores['numero_oem'], ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                                <div class="col-12 col-md-6 col-lg-4">
                                    <label class="form-label">Montadora</label>
                                    <input type="text" name="montadora" class="form-control" maxlength="100" placeholder="Ex.: GM" value="<?= htmlspecialchars($valores['montadora'], ENT_QUOTES, 'UTF-8') ?>" required>
                                </div>
                                <div class="col-12 col-lg-8">
                                    <label class="form-label">Descrição</label>
                                    <input type="text" name="descricao" class="form-control" maxlength="256" placeholder="Ex.: TUBO DO FLUXO D´ÁGUA DO MOTOR" value="<?= htmlspecialchars($valores['descricao'], ENT_QUOTES, 'UTF-8') ?>" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Aplicação</label>
                                    <textarea name="aplicacao" class="form-control" rows="3" maxlength="2000" placeholder="Ex.: KADETT, IPANEMA 82/90, MONZA 82/..."><?= htmlspecialchars($valores['aplicacao'], ENT_QUOTES, 'UTF-8') ?></textarea>
                                </div>
                                <div class="col-12 col-md-6 col-lg-4">
                                    <label class="form-label">Foto do produto</label>
                                    <input type="file" name="img" class="form-control" accept="image/jpeg,image/png,image/gif,image/webp">
                                    <div class="form-text">Opcional · JPG, PNG, GIF ou WebP.</div>
                                </div>
                                <div class="col-12 col-md-6 col-lg-4 d-flex align-items-end">
                                    <div class="form-check">
                                        <input type="checkbox" name="ativo" class="form-check-input" id="novo-ativo" <?= (int) $valores['ativo'] === 1 ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="novo-ativo">Ativo</label>
                                    </div>
                                </div>
                                <div class="col-12 d-flex gap-2 justify-content-end">
                                    <a href="produto.php" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i> Cancelar</a>
                                    <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Salvar produto</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
<?php
require_once __DIR__ . '/partials/footer.php';
?>