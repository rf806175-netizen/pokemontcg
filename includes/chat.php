<?php

declare(strict_types=1);

/**
 * Chat entre usuários (tabelas chat, chat_usuario e mensagem).
 *
 * Cada conversa tem dois participantes e pode ser sobre um anúncio.
 * Para o mesmo par de usuários existe uma conversa geral e uma por anúncio.
 * A conversa só é criada quando a primeira mensagem é enviada.
 */

require_once __DIR__ . '/perfil.php';

const CHAT_MENSAGEM_MAXIMO = 1000;
const CHAT_LIMITE_POR_MINUTO = 20;

/** Conversa com o outro participante, se $usuarioId fizer parte dela. */
function buscarChat(PDO $pdo, int $chatId, int $usuarioId): ?array
{
    $statement = $pdo->prepare(
        'SELECT c.chat_id, c.chat_titulo, c.anuncio_id, c.chat_ultmensagem_id,
                eu.chat_usuario_lida_id,
                o.usuario_id AS outro_id, o.usuario_username, o.usuario_primnome, o.usuario_foto
         FROM chat_usuario eu
         JOIN chat c ON c.chat_id = eu.chat_id
         JOIN chat_usuario ou ON ou.chat_id = c.chat_id AND ou.usuario_id <> eu.usuario_id
         JOIN usuario o ON o.usuario_id = ou.usuario_id
         WHERE eu.chat_id = :chat_id AND eu.usuario_id = :usuario_id
         LIMIT 1'
    );
    $statement->execute([':chat_id' => $chatId, ':usuario_id' => $usuarioId]);

    return $statement->fetch() ?: null;
}

/** Id da conversa entre dois usuários (geral ou sobre um anúncio), se existir. */
function encontrarChat(PDO $pdo, int $usuarioA, int $usuarioB, ?int $anuncioId): ?int
{
    $statement = $pdo->prepare(
        'SELECT c.chat_id
         FROM chat c
         JOIN chat_usuario a ON a.chat_id = c.chat_id AND a.usuario_id = :usuario_a
         JOIN chat_usuario b ON b.chat_id = c.chat_id AND b.usuario_id = :usuario_b
         WHERE c.anuncio_id <=> :anuncio_id
         ORDER BY c.chat_id
         LIMIT 1'
    );
    $statement->execute([':usuario_a' => $usuarioA, ':usuario_b' => $usuarioB, ':anuncio_id' => $anuncioId]);
    $id = $statement->fetchColumn();

    return $id === false ? null : (int) $id;
}

/** Cria a conversa com os dois participantes. Use dentro de uma transação. */
function criarChat(PDO $pdo, int $usuarioA, int $usuarioB, ?int $anuncioId, string $titulo): int
{
    $pdo->prepare('INSERT INTO chat (chat_titulo, anuncio_id) VALUES (:titulo, :anuncio_id)')
        ->execute([':titulo' => mb_substr($titulo, 0, 60, 'UTF-8'), ':anuncio_id' => $anuncioId]);
    $chatId = (int) $pdo->lastInsertId();

    $participante = $pdo->prepare('INSERT INTO chat_usuario (chat_id, usuario_id) VALUES (:chat_id, :usuario_id)');
    $participante->execute([':chat_id' => $chatId, ':usuario_id' => $usuarioA]);
    $participante->execute([':chat_id' => $chatId, ':usuario_id' => $usuarioB]);

    return $chatId;
}

/** Grava a mensagem e atualiza a conversa. Use dentro de uma transação. */
function gravarMensagem(PDO $pdo, int $chatId, int $usuarioId, string $corpo): int
{
    $pdo->prepare('INSERT INTO mensagem (mensagem_corpo, chat_id, usuario_id) VALUES (:corpo, :chat_id, :usuario_id)')
        ->execute([':corpo' => $corpo, ':chat_id' => $chatId, ':usuario_id' => $usuarioId]);
    $mensagemId = (int) $pdo->lastInsertId();

    $pdo->prepare('UPDATE chat SET chat_ultmensagem_id = :mensagem_id, chat_atualizado = CURRENT_TIMESTAMP WHERE chat_id = :chat_id')
        ->execute([':mensagem_id' => $mensagemId, ':chat_id' => $chatId]);

    // Quem envia já "leu" a própria mensagem.
    marcarChatLido($pdo, $chatId, $usuarioId, $mensagemId);

    return $mensagemId;
}

function marcarChatLido(PDO $pdo, int $chatId, int $usuarioId, int $mensagemId): void
{
    $pdo->prepare(
        'UPDATE chat_usuario
         SET chat_usuario_lida_id = GREATEST(COALESCE(chat_usuario_lida_id, 0), :mensagem_id)
         WHERE chat_id = :chat_id AND usuario_id = :usuario_id'
    )->execute([':mensagem_id' => $mensagemId, ':chat_id' => $chatId, ':usuario_id' => $usuarioId]);
}

/** Mensagens da conversa depois de $depoisId (as últimas 200 quando $depoisId = 0). */
function mensagensDoChat(PDO $pdo, int $chatId, int $depoisId = 0): array
{
    $statement = $pdo->prepare(
        'SELECT * FROM (
             SELECT mensagem_id, mensagem_corpo, mensagem_enviada, usuario_id
             FROM mensagem
             WHERE chat_id = :chat_id AND mensagem_id > :depois_id
             ORDER BY mensagem_id DESC
             LIMIT 200
         ) ultimas
         ORDER BY mensagem_id'
    );
    $statement->execute([':chat_id' => $chatId, ':depois_id' => $depoisId]);

    return $statement->fetchAll();
}

/** Conversas do usuário, da mais recente para a mais antiga. */
function listarConversas(PDO $pdo, int $usuarioId): array
{
    $statement = $pdo->prepare(
        'SELECT c.chat_id, c.chat_titulo, c.anuncio_id, c.chat_atualizado,
                o.usuario_username, o.usuario_primnome, o.usuario_foto,
                m.mensagem_corpo AS ultima_corpo, m.usuario_id AS ultima_autor, m.mensagem_enviada AS ultima_enviada,
                (SELECT COUNT(*) FROM mensagem x
                 WHERE x.chat_id = c.chat_id
                   AND x.mensagem_id > COALESCE(eu.chat_usuario_lida_id, 0)
                   AND x.usuario_id <> :usuario_contagem) AS nao_lidas,
                (SELECT ca.carta_imagem FROM carta ca
                 WHERE ca.anuncio_id = c.anuncio_id
                 ORDER BY ca.carta_id LIMIT 1) AS anuncio_imagem
         FROM chat_usuario eu
         JOIN chat c ON c.chat_id = eu.chat_id
         JOIN chat_usuario ou ON ou.chat_id = c.chat_id AND ou.usuario_id <> eu.usuario_id
         JOIN usuario o ON o.usuario_id = ou.usuario_id
         JOIN mensagem m ON m.mensagem_id = c.chat_ultmensagem_id
         WHERE eu.usuario_id = :usuario_id
         ORDER BY c.chat_atualizado DESC, c.chat_id DESC
         LIMIT 100'
    );
    $statement->execute([':usuario_contagem' => $usuarioId, ':usuario_id' => $usuarioId]);

    return $statement->fetchAll();
}

/** Total de mensagens não lidas em todas as conversas do usuário. */
function totalNaoLidas(PDO $pdo, int $usuarioId): int
{
    $statement = $pdo->prepare(
        'SELECT COUNT(*)
         FROM chat_usuario eu
         JOIN mensagem m ON m.chat_id = eu.chat_id
         WHERE eu.usuario_id = :usuario_id
           AND m.usuario_id <> :usuario_autor
           AND m.mensagem_id > COALESCE(eu.chat_usuario_lida_id, 0)'
    );
    $statement->execute([':usuario_id' => $usuarioId, ':usuario_autor' => $usuarioId]);

    return (int) $statement->fetchColumn();
}

/** Mensagens enviadas pelo usuário no último minuto (limite contra spam). */
function mensagensNoUltimoMinuto(PDO $pdo, int $usuarioId): int
{
    $statement = $pdo->prepare(
        'SELECT COUNT(*) FROM mensagem
         WHERE usuario_id = :usuario_id AND mensagem_enviada > (CURRENT_TIMESTAMP - INTERVAL 1 MINUTE)'
    );
    $statement->execute([':usuario_id' => $usuarioId]);

    return (int) $statement->fetchColumn();
}

/** "14:05" na mensagem; o dia aparece nos separadores. */
function horaMensagem(string $data): string
{
    return date('H:i', strtotime($data));
}

/** Rótulo do dia: Hoje, Ontem ou 12/12/2026. */
function diaMensagem(string $data): string
{
    $dia = date('Y-m-d', strtotime($data));

    if ($dia === date('Y-m-d')) {
        return 'Hoje';
    }

    if ($dia === date('Y-m-d', strtotime('-1 day'))) {
        return 'Ontem';
    }

    return date('d/m/Y', strtotime($data));
}

/** Hora para a lista de conversas: 14:05, Ontem ou 12/12. */
function horaConversa(string $data): string
{
    $dia = diaMensagem($data);

    return match ($dia) {
        'Hoje' => horaMensagem($data),
        'Ontem' => 'Ontem',
        default => date('d/m', strtotime($data)),
    };
}

/** Dados de uma mensagem para o JavaScript. */
function mensagemParaJson(array $mensagem, int $usuarioId): array
{
    return [
        'id' => (int) $mensagem['mensagem_id'],
        'corpo' => (string) $mensagem['mensagem_corpo'],
        'minha' => (int) $mensagem['usuario_id'] === $usuarioId,
        'hora' => horaMensagem((string) $mensagem['mensagem_enviada']),
        'dia' => diaMensagem((string) $mensagem['mensagem_enviada']),
    ];
}

function renderMensagem(array $mensagem, int $usuarioId): void
{
    $minha = (int) $mensagem['usuario_id'] === $usuarioId;
    ?>
    <div class="chat-message<?= $minha ? ' chat-message--mine' : '' ?>" data-message-id="<?= (int) $mensagem['mensagem_id'] ?>">
      <p><?= e($mensagem['mensagem_corpo']) ?></p>
      <time><?= e(horaMensagem((string) $mensagem['mensagem_enviada'])) ?></time>
    </div>
    <?php
}

/** Lista de conversas (também devolvida pela API para atualizar a tela). */
function renderListaConversas(array $conversas, int $usuarioId, ?int $chatAtivo): void
{
    if ($conversas === []) {
        ?>
        <p class="chat-list__empty">Nenhuma conversa ainda. Abra um anúncio ou o perfil de um colecionador e clique em <strong>Enviar mensagem</strong>.</p>
        <?php
        return;
    }

    foreach ($conversas as $conversa) {
        $naoLidas = (int) $conversa['nao_lidas'];
        $ativa = (int) $conversa['chat_id'] === $chatAtivo;
        $previa = (int) $conversa['ultima_autor'] === $usuarioId ? 'Você: ' . $conversa['ultima_corpo'] : (string) $conversa['ultima_corpo'];
        ?>
        <a class="chat-list__item<?= $ativa ? ' is-active' : '' ?><?= $naoLidas > 0 ? ' is-unread' : '' ?>" href="conversas.php?chat=<?= (int) $conversa['chat_id'] ?>" <?= $ativa ? 'aria-current="page"' : '' ?>>
          <?php renderAvatar($conversa); ?>
          <span class="chat-list__body">
            <span class="chat-list__top">
              <strong><?= e($conversa['usuario_primnome'] ?: $conversa['usuario_username']) ?></strong>
              <time><?= e(horaConversa((string) $conversa['ultima_enviada'])) ?></time>
            </span>
            <?php if ($conversa['anuncio_id'] !== null || $conversa['chat_titulo'] !== 'Conversa'): ?>
              <span class="chat-list__topic"><?= e($conversa['chat_titulo']) ?></span>
            <?php endif; ?>
            <span class="chat-list__preview">
              <span><?= e(mb_strimwidth(str_replace("\n", ' ', $previa), 0, 80, '…', 'UTF-8')) ?></span>
              <?php if ($naoLidas > 0): ?>
                <b class="chat-badge" aria-label="<?= $naoLidas ?> não lidas"><?= $naoLidas > 99 ? '99+' : $naoLidas ?></b>
              <?php endif; ?>
            </span>
          </span>
        </a>
        <?php
    }
}
