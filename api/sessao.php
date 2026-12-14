<?php

declare(strict_types=1);

/**
 * Informa às páginas estáticas (index.html, collection.html) se há um usuário
 * logado, para que o cabeçalho mostre "Meus fichários" em vez de "Entrar".
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/chat.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$usuarioId = usuarioLogadoId();

if ($usuarioId === null) {
    echo json_encode(['logado' => false]);
    exit;
}

echo json_encode([
    'logado' => true,
    'username' => (string) ($_SESSION['usuario_username'] ?? ''),
    'nao_lidas' => totalNaoLidas(db(), $usuarioId),
], JSON_UNESCAPED_UNICODE);
