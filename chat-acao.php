<?php

declare(strict_types=1);

/**
 * Envia uma mensagem. Responde em JSON quando chamado pelo chat.js
 * (Accept: application/json) ou redireciona de volta para a conversa.
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/chat.php';

$querJson = str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');

function responderChat(bool $querJson, int $status, array $dados, string $destino): never
{
    if ($querJson) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($dados, JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (isset($dados['erro'])) {
        defineMensagem('erro', (string) $dados['erro']);
    }

    header('Location: ' . $destino, true, 303);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método não permitido.');
}

$usuarioId = usuarioLogadoId();

if ($usuarioId === null) {
    responderChat($querJson, 401, ['erro' => 'Entre na sua conta para enviar mensagens.'], 'login.php');
}

$pdo = db();
$chatId = (int) ($_POST['chat_id'] ?? 0);
$com = ltrim(trim((string) ($_POST['com'] ?? '')), '@');
$anuncioId = (int) ($_POST['anuncio_id'] ?? 0) ?: null;
$corpo = trim(str_replace("\r\n", "\n", (string) ($_POST['mensagem'] ?? '')));

$voltar = $chatId > 0
    ? 'conversas.php?chat=' . $chatId
    : 'conversas.php?com=' . rawurlencode($com) . ($anuncioId ? '&anuncio=' . $anuncioId : '');

if (!csrfValido($_POST['csrf_token'] ?? null)) {
    responderChat($querJson, 403, ['erro' => 'A sessão expirou. Atualize a página e tente novamente.'], $voltar);
}

if ($corpo === '') {
    responderChat($querJson, 422, ['erro' => 'Escreva uma mensagem.'], $voltar);
}

if (mb_strlen($corpo, 'UTF-8') > CHAT_MENSAGEM_MAXIMO) {
    responderChat($querJson, 422, ['erro' => 'A mensagem deve ter até ' . CHAT_MENSAGEM_MAXIMO . ' caracteres.'], $voltar);
}

if (mensagensNoUltimoMinuto($pdo, $usuarioId) >= CHAT_LIMITE_POR_MINUTO) {
    responderChat($querJson, 429, ['erro' => 'Você enviou muitas mensagens seguidas. Espere um minuto.'], $voltar);
}

try {
    $pdo->beginTransaction();

    if ($chatId > 0) {
        // Conversa existente: só participantes podem escrever.
        if (buscarChat($pdo, $chatId, $usuarioId) === null) {
            $pdo->rollBack();
            responderChat($querJson, 404, ['erro' => 'Conversa não encontrada.'], 'conversas.php');
        }
    } else {
        // Primeira mensagem: descobre o destinatário (e o anúncio, se houver).
        $statement = $pdo->prepare('SELECT usuario_id FROM usuario WHERE usuario_username = :username LIMIT 1');
        $statement->execute([':username' => $com]);
        $outroId = (int) ($statement->fetchColumn() ?: 0);

        if ($outroId < 1) {
            $pdo->rollBack();
            responderChat($querJson, 404, ['erro' => 'Usuário não encontrado.'], 'conversas.php');
        }

        if ($outroId === $usuarioId) {
            $pdo->rollBack();
            responderChat($querJson, 422, ['erro' => 'Você não pode enviar mensagem para você mesmo.'], 'conversas.php');
        }

        $titulo = 'Conversa';

        if ($anuncioId !== null) {
            $statement = $pdo->prepare('SELECT anuncio_titulo, usuario_id FROM anuncio WHERE anuncio_id = :id LIMIT 1');
            $statement->execute([':id' => $anuncioId]);
            $anuncio = $statement->fetch();

            // O anúncio precisa ser de um dos dois participantes.
            if (!$anuncio || !in_array((int) $anuncio['usuario_id'], [$usuarioId, $outroId], true)) {
                $pdo->rollBack();
                responderChat($querJson, 404, ['erro' => 'Anúncio não encontrado.'], 'conversas.php');
            }

            $titulo = (string) $anuncio['anuncio_titulo'];
        }

        $chatId = encontrarChat($pdo, $usuarioId, $outroId, $anuncioId)
            ?? criarChat($pdo, $usuarioId, $outroId, $anuncioId, $titulo);
    }

    $mensagemId = gravarMensagem($pdo, $chatId, $usuarioId, $corpo);
    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Erro ao enviar mensagem: ' . $exception->getMessage());
    responderChat($querJson, 500, ['erro' => 'Não foi possível enviar a mensagem. Tente novamente.'], $voltar);
}

$statement = $pdo->prepare('SELECT mensagem_id, mensagem_corpo, mensagem_enviada, usuario_id FROM mensagem WHERE mensagem_id = :id');
$statement->execute([':id' => $mensagemId]);

responderChat(
    $querJson,
    200,
    ['ok' => true, 'chat_id' => $chatId, 'mensagem' => mensagemParaJson($statement->fetch(), $usuarioId)],
    'conversas.php?chat=' . $chatId . '#fim'
);
