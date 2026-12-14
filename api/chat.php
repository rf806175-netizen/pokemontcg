<?php

declare(strict_types=1);

/**
 * Atualização do chat, consultada a cada poucos segundos pelo chat.js.
 *
 * GET api/chat.php?chat=ID&depois=N  → mensagens novas da conversa (e marca como lidas)
 *                                      + lista de conversas e total de não lidas
 * GET api/chat.php                   → só a lista de conversas e o total de não lidas
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/chat.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$usuarioId = usuarioLogadoId();

if ($usuarioId === null) {
    http_response_code(401);
    echo json_encode(['erro' => 'Sessão encerrada. Entre novamente.']);
    exit;
}

$pdo = db();
$resposta = [];
$chatId = (int) ($_GET['chat'] ?? 0);

if ($chatId > 0) {
    if (buscarChat($pdo, $chatId, $usuarioId) === null) {
        http_response_code(404);
        echo json_encode(['erro' => 'Conversa não encontrada.']);
        exit;
    }

    $mensagens = mensagensDoChat($pdo, $chatId, max(0, (int) ($_GET['depois'] ?? 0)));

    // Só conta como lida se a aba estiver aberta na tela.
    if ($mensagens !== [] && ($_GET['visivel'] ?? '1') === '1') {
        marcarChatLido($pdo, $chatId, $usuarioId, (int) end($mensagens)['mensagem_id']);
    }

    $resposta['mensagens'] = array_map(
        static fn (array $mensagem): array => mensagemParaJson($mensagem, $usuarioId),
        $mensagens
    );
}

ob_start();
renderListaConversas(listarConversas($pdo, $usuarioId), $usuarioId, $chatId > 0 ? $chatId : null);
$resposta['lista_html'] = ob_get_clean();
$resposta['nao_lidas'] = totalNaoLidas($pdo, $usuarioId);

echo json_encode($resposta, JSON_UNESCAPED_UNICODE);
