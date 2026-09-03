<?php

declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Método não permitido.'], 405);
}

$payload = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($payload)) {
    jsonResponse(['error' => 'Dados da visita inválidos.'], 400);
}

$pagina = trim((string) ($payload['pagina'] ?? ''));
$titulo = trim((string) ($payload['titulo'] ?? ''));

if ($pagina === '') {
    jsonResponse(['error' => 'Página não informada.'], 400);
}
if (function_exists('mb_strlen') ? mb_strlen($pagina) > 255 : strlen($pagina) > 255) {
    $pagina = function_exists('mb_substr') ? mb_substr($pagina, 0, 255) : substr($pagina, 0, 255);
}
if (function_exists('mb_strlen') ? mb_strlen($titulo) > 255 : strlen($titulo) > 255) {
    $titulo = function_exists('mb_substr') ? mb_substr($titulo, 0, 255) : substr($titulo, 0, 255);
}

$ip = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
if ($ip === '') $ip = '0.0.0.0';
if (strlen($ip) > 45) $ip = substr($ip, 0, 45);

$userAgent = trim((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
if (strlen($userAgent) > 500) $userAgent = substr($userAgent, 0, 500);

$referer = trim((string) ($_SERVER['HTTP_REFERER'] ?? ''));
if (strlen($referer) > 500) $referer = substr($referer, 0, 500);

try {
    $pdo = database();

    $stmt = $pdo->prepare(
        'SELECT id FROM bl_tbPagina WHERE pagina = :pagina LIMIT 1'
    );
    $stmt->execute(['pagina' => $pagina]);
    $paginaId = $stmt->fetchColumn();

    if ($paginaId === false || $paginaId === null) {
        $stmt = $pdo->prepare(
            'INSERT INTO bl_tbPagina (pagina, titulo, visitas, primeira_visita, ultima_visita)
             VALUES (:pagina, :titulo, 0, NOW(), NULL)'
        );
        $stmt->execute(['pagina' => $pagina, 'titulo' => $titulo === '' ? null : $titulo]);
        $paginaId = (int) $pdo->lastInsertId();
    } else {
        $paginaId = (int) $paginaId;

        $stmt = $pdo->prepare(
            'UPDATE bl_tbPagina SET titulo = COALESCE(:titulo, titulo) WHERE id = :id'
        );
        $stmt->execute(['titulo' => $titulo === '' ? null : $titulo, 'id' => $paginaId]);
    }

    $stmt = $pdo->prepare(
        'SELECT id FROM bl_tbVisita
          WHERE id_pagina = :id_pagina AND ip = :ip AND DATE(data_visita) = CURDATE()
          LIMIT 1'
    );
    $stmt->execute(['id_pagina' => $paginaId, 'ip' => $ip]);

    if ($stmt->fetchColumn() !== false) {
        jsonResponse(['ok' => true, 'duplicada' => true]);
    }

    $stmt = $pdo->prepare(
        'UPDATE bl_tbPagina
            SET visitas = visitas + 1, ultima_visita = NOW()
          WHERE id = :id'
    );
    $stmt->execute(['id' => $paginaId]);

    $stmt = $pdo->prepare(
        'INSERT INTO bl_tbVisita (id_pagina, ip, user_agent, referer, data_visita)
         VALUES (:id_pagina, :ip, :user_agent, :referer, NOW())'
    );
    $stmt->execute([
        'id_pagina'  => $paginaId,
        'ip'         => $ip,
        'user_agent' => $userAgent === '' ? null : $userAgent,
        'referer'    => $referer === '' ? null : $referer,
    ]);

    jsonResponse(['ok' => true]);
} catch (PDOException $e) {
    error_log('Registro de visita: ' . $e->getMessage());
    jsonResponse(['error' => 'Não foi possível registrar a visita.'], 500);
}