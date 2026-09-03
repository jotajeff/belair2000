<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

require_login();

$user      = current_user();
$page      = 'catalogo';
$pageTitle = 'Catálogo';

$mensagem = null;
$pdfDir   = __DIR__ . '/../assets/pdf/';
$maxBytes = 100 * 1024 * 1024;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = (string) ($_POST['acao'] ?? '');
    $csrf = (string) ($_POST['csrf'] ?? '');

    if (!csrf_verify($csrf)) {
        $mensagem = ['tipo' => 'danger', 'texto' => 'Sessão expirada. Recarregue a página e tente novamente.'];
    } elseif ($acao === 'enviar') {
        $arquivo = $_FILES['catalogo'] ?? null;

        if (!is_array($arquivo) || (($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE)) {
            $mensagem = ['tipo' => 'danger', 'texto' => 'Selecione um arquivo PDF para enviar.'];
        } elseif (($arquivo['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            $mensagem = ['tipo' => 'danger', 'texto' => 'Falha no envio do arquivo (código ' . (int) $arquivo['error'] . ').'];
        } elseif ((int) $arquivo['size'] > $maxBytes) {
            $mensagem = ['tipo' => 'danger', 'texto' => 'O arquivo excede o limite de 100 MB.'];
        } else {
            $mime = function_exists('mime_content_type') ? (mime_content_type($arquivo['tmp_name']) ?: '') : '';
            $ext  = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));

            if (($mime !== '' && $mime !== 'application/pdf') || $ext !== 'pdf') {
                $mensagem = ['tipo' => 'danger', 'texto' => 'O arquivo deve ser um PDF.'];
            } elseif (!is_dir($pdfDir) && !mkdir($pdfDir, 0775, true) && !is_dir($pdfDir)) {
                $mensagem = ['tipo' => 'danger', 'texto' => 'Não foi possível criar a pasta assets/pdf.'];
            } elseif (!is_writable($pdfDir)) {
                $mensagem = ['tipo' => 'danger', 'texto' => 'A pasta assets/pdf não tem permissão de escrita.'];
            } else {
                $base    = preg_replace('/[^A-Za-z0-9._-]/', '_', pathinfo($arquivo['name'], PATHINFO_FILENAME));
                $base    = ($base === '' || $base === null) ? 'catalogo' : $base;
                $destino = $base . '.pdf';
                $contador = 1;

                while (is_file($pdfDir . $destino)) {
                    $destino = $base . '-' . $contador . '.pdf';
                    $contador++;
                }

                if (move_uploaded_file($arquivo['tmp_name'], $pdfDir . $destino)) {
                    $mensagem = ['tipo' => 'success', 'texto' => 'Catálogo "' . $destino . '" enviado com sucesso.'];
                } else {
                    $mensagem = ['tipo' => 'danger', 'texto' => 'Não foi possível salvar o arquivo na pasta assets/pdf.'];
                }
            }
        }
    } elseif ($acao === 'excluir') {
        $nome = basename((string) ($_POST['arquivo'] ?? ''));

        if ($nome === '' || strtolower(pathinfo($nome, PATHINFO_EXTENSION)) !== 'pdf') {
            $mensagem = ['tipo' => 'danger', 'texto' => 'Arquivo inválido.'];
        } elseif (!is_file($pdfDir . $nome)) {
            $mensagem = ['tipo' => 'danger', 'texto' => 'Arquivo não encontrado.'];
        } elseif (@unlink($pdfDir . $nome)) {
            $mensagem = ['tipo' => 'success', 'texto' => 'Arquivo "' . $nome . '" excluído com sucesso.'];
        } else {
            $mensagem = ['tipo' => 'danger', 'texto' => 'Não foi possível excluir o arquivo.'];
        }
    }
}

$pdfs = [];

if (is_dir($pdfDir)) {
    foreach (scandir($pdfDir) ?: [] as $item) {
        if (is_file($pdfDir . $item) && strtolower(pathinfo($item, PATHINFO_EXTENSION)) === 'pdf') {
            $pdfs[] = $item;
        }
    }
    sort($pdfs);
}

$totalBytes = 0;

foreach ($pdfs as $p) {
    $totalBytes += (int) filesize($pdfDir . $p);
}

require_once __DIR__ . '/partials/header.php';
?>
                <header class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
                    <div>
                        <h1 class="h3 mb-1">Catálogo</h1>
                        <p class="text-secondary mb-0">
                            Envie o PDF do catálogo para a pasta <code>assets/pdf/</code>
                        </p>
                    </div>
                    <span class="badge bg-secondary-subtle text-secondary">
                        <i class="bi bi-book"></i> <?= count($pdfs) ?> arquivo(s) · <?= number_format($totalBytes / (1024 * 1024), 1, ',', '.') ?> MB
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
                        <h2 class="h6 mb-3"><i class="bi bi-upload"></i> Enviar catálogo</h2>
                        <form method="post" action="catalogo.php" enctype="multipart/form-data" class="row g-2 align-items-end">
                            <input type="hidden" name="acao" value="enviar">
                            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                            <input type="hidden" name="MAX_FILE_SIZE" value="<?= (int) $maxBytes ?>">
                            <div class="col-12 col-md-8">
                                <label class="form-label">Arquivo PDF</label>
                                <input type="file" name="catalogo" class="form-control" accept=".pdf,application/pdf" required>
                                <div class="form-text">Apenas .pdf, até 100 MB.</div>
                            </div>
                            <div class="col-12 col-md-4">
                                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-upload"></i> Enviar</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h2 class="h6 mb-3"><i class="bi bi-files"></i> Arquivos em <code>assets/pdf/</code></h2>

                        <?php if ($pdfs === []): ?>
                            <p class="text-secondary mb-0">Nenhum PDF enviado ainda.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th><i class="bi bi-file-earmark-pdf"></i> Arquivo</th>
                                            <th>Tamanho</th>
                                            <th class="text-end">Ações</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($pdfs as $pdf): ?>
                                            <tr>
                                                <td>
                                                    <a href="../assets/pdf/<?= rawurlencode($pdf) ?>" target="_blank" rel="noopener">
                                                        <i class="bi bi-file-earmark-pdf text-danger me-2"></i><?= htmlspecialchars($pdf, ENT_QUOTES, 'UTF-8') ?>
                                                    </a>
                                                </td>
                                                <td><?= number_format((int) filesize($pdfDir . $pdf) / (1024 * 1024), 2, ',', '.') ?> MB</td>
                                                <td class="text-end">
                                                    <form method="post" action="catalogo.php" class="d-inline"
                                                          onsubmit="return confirm('Excluir o arquivo <?= htmlspecialchars(addslashes($pdf), ENT_QUOTES, 'UTF-8') ?>?');">
                                                        <input type="hidden" name="acao" value="excluir">
                                                        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                                                        <input type="hidden" name="arquivo" value="<?= htmlspecialchars($pdf, ENT_QUOTES, 'UTF-8') ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Excluir</button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
<?php
require_once __DIR__ . '/partials/footer.php';
?>