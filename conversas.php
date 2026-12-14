<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/ficharios.php';
require_once __DIR__ . '/includes/anuncios.php';
require_once __DIR__ . '/includes/chat.php';
require_once __DIR__ . '/includes/layout.php';

$usuarioId = exigeLogin();
$pdo = db();

$chatId = (int) ($_GET['chat'] ?? 0);
$com = ltrim(trim((string) ($_GET['com'] ?? '')), '@');
$anuncioId = (int) ($_GET['anuncio'] ?? 0) ?: null;

$chat = null;          // conversa aberta
$novo = null;          // destinatário de uma conversa que ainda não começou
$anuncio = null;       // anúncio sobre o qual é a conversa
$mensagens = [];
$erroPagina = null;

if ($chatId > 0) {
    $chat = buscarChat($pdo, $chatId, $usuarioId);

    if ($chat === null) {
        http_response_code(404);
        $erroPagina = 'Conversa não encontrada.';
    } else {
        $mensagens = mensagensDoChat($pdo, $chatId);

        if ($mensagens !== []) {
            marcarChatLido($pdo, $chatId, $usuarioId, (int) end($mensagens)['mensagem_id']);
        }

        $anuncio = $chat['anuncio_id'] !== null ? buscarAnuncio($pdo, (int) $chat['anuncio_id']) : null;
    }
} elseif ($com !== '') {
    $statement = $pdo->prepare(
        'SELECT usuario_id AS outro_id, usuario_username, usuario_primnome, usuario_foto
         FROM usuario WHERE usuario_username = :username LIMIT 1'
    );
    $statement->execute([':username' => $com]);
    $novo = $statement->fetch() ?: null;

    if ($novo === null) {
        http_response_code(404);
        $erroPagina = 'Usuário não encontrado.';
    } elseif ((int) $novo['outro_id'] === $usuarioId) {
        $erroPagina = 'Você não pode enviar mensagem para você mesmo.';
        $novo = null;
    } else {
        if ($anuncioId !== null) {
            $anuncio = buscarAnuncio($pdo, $anuncioId);

            if ($anuncio === null || !in_array((int) $anuncio['usuario_id'], [$usuarioId, (int) $novo['outro_id']], true)) {
                $anuncio = null;
                $anuncioId = null;
            }
        }

        // Se a conversa já existe, abre ela em vez de começar outra.
        $existente = encontrarChat($pdo, $usuarioId, (int) $novo['outro_id'], $anuncioId);

        if ($existente !== null) {
            header('Location: conversas.php?chat=' . $existente);
            exit;
        }
    }
}

$conversas = listarConversas($pdo, $usuarioId);
$outro = $chat ?? $novo;
$aberta = $outro !== null;
$flash = consomeMensagem();

$sugestao = '';

if ($novo !== null && $anuncio !== null && (int) $anuncio['usuario_id'] !== $usuarioId) {
    $sugestao = 'Olá! Tenho interesse no seu anúncio "' . $anuncio['anuncio_titulo'] . '". Ainda está disponível?';
}
?>
<!doctype html>
<html lang="pt-BR">
  <head>
    <?php cabecaPagina('Mensagens', 'Suas conversas com outros colecionadores.', ['chat.js']); ?>
  </head>
  <body class="profile-page chat-page<?= $aberta ? ' has-open-chat' : '' ?>">
    <?php cabecalhoSite('mensagens'); ?>

    <main class="chat-container">
      <?php if ($flash): ?>
        <div class="profile-alert profile-alert--<?= e($flash['tipo']) ?>" role="status"><?= e($flash['mensagem']) ?></div>
      <?php endif; ?>

      <div class="chat-layout">
        <aside class="chat-sidebar" aria-label="Conversas">
          <div class="chat-sidebar__head">
            <h1>Mensagens</h1>
          </div>
          <nav class="chat-list" data-chat-list>
            <?php renderListaConversas($conversas, $usuarioId, $chat ? (int) $chat['chat_id'] : null); ?>
          </nav>
        </aside>

        <section class="chat-panel" aria-label="Conversa">
          <?php if ($erroPagina !== null): ?>
            <div class="chat-panel__empty">
              <span aria-hidden="true">?</span>
              <h2><?= e($erroPagina) ?></h2>
              <p><a href="conversas.php">Voltar para as conversas</a></p>
            </div>
          <?php elseif (!$aberta): ?>
            <div class="chat-panel__empty">
              <span aria-hidden="true">💬</span>
              <h2>Escolha uma conversa.</h2>
              <p>Para falar com alguém, abra um <a href="anuncios.php">anúncio</a> ou o perfil de um colecionador e clique em <strong>Enviar mensagem</strong>.</p>
            </div>
          <?php else: ?>
            <?php $nomeOutro = (string) ($outro['usuario_primnome'] ?: $outro['usuario_username']); ?>
            <header class="chat-panel__head">
              <a class="chat-panel__back" href="conversas.php" aria-label="Voltar para as conversas">←</a>
              <a class="chat-panel__person" href="usuario.php?u=<?= e(rawurlencode((string) $outro['usuario_username'])) ?>">
                <?php renderAvatar($outro); ?>
                <span>
                  <strong><?= e($nomeOutro) ?></strong>
                  <small>@<?= e($outro['usuario_username']) ?></small>
                </span>
              </a>
            </header>

            <?php if ($anuncio !== null): ?>
              <a class="chat-ad" href="anuncio.php?id=<?= (int) $anuncio['anuncio_id'] ?>">
                <?php if (!empty($anuncio['carta_imagem'])): ?>
                  <img src="<?= e($anuncio['carta_imagem']) ?>" alt="" loading="lazy" />
                <?php endif; ?>
                <span>
                  <small><?= (int) $anuncio['usuario_id'] === $usuarioId ? 'Seu anúncio' : 'Anúncio' ?><?= (int) $anuncio['anuncio_ativo'] === 1 ? '' : ' · encerrado' ?></small>
                  <strong><?= e($anuncio['anuncio_titulo']) ?></strong>
                </span>
                <b><?= e(formatarPreco($anuncio['anuncio_valor'])) ?></b>
              </a>
            <?php elseif ($chat !== null && $chat['chat_titulo'] !== 'Conversa'): ?>
              <div class="chat-ad chat-ad--removed">
                <span><small>Anúncio removido</small><strong><?= e($chat['chat_titulo']) ?></strong></span>
              </div>
            <?php endif; ?>

            <div class="chat-messages" data-chat-messages aria-live="polite">
              <?php if ($mensagens === []): ?>
                <p class="chat-messages__start" data-chat-start>Esta é uma conversa nova com <?= e($nomeOutro) ?>. Diga olá!</p>
              <?php endif; ?>
              <?php $diaAnterior = null; ?>
              <?php foreach ($mensagens as $mensagem): ?>
                <?php $dia = diaMensagem((string) $mensagem['mensagem_enviada']); ?>
                <?php if ($dia !== $diaAnterior): ?>
                  <div class="chat-day"><span><?= e($dia) ?></span></div>
                  <?php $diaAnterior = $dia; ?>
                <?php endif; ?>
                <?php renderMensagem($mensagem, $usuarioId); ?>
              <?php endforeach; ?>
              <span id="fim"></span>
            </div>

            <form class="chat-composer" method="post" action="chat-acao.php" data-chat-form
                  data-chat-id="<?= $chat ? (int) $chat['chat_id'] : '' ?>"
                  data-last-id="<?= $mensagens !== [] ? (int) end($mensagens)['mensagem_id'] : 0 ?>"
                  data-last-day="<?= e($diaAnterior ?? '') ?>">
              <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>" />
              <?php if ($chat): ?>
                <input type="hidden" name="chat_id" value="<?= (int) $chat['chat_id'] ?>" />
              <?php else: ?>
                <input type="hidden" name="com" value="<?= e($novo['usuario_username']) ?>" />
                <?php if ($anuncio !== null): ?>
                  <input type="hidden" name="anuncio_id" value="<?= (int) $anuncio['anuncio_id'] ?>" />
                <?php endif; ?>
              <?php endif; ?>
              <label class="visually-hidden" for="chatMessage">Mensagem</label>
              <textarea id="chatMessage" name="mensagem" rows="1" maxlength="<?= CHAT_MENSAGEM_MAXIMO ?>" required
                        placeholder="Escreva uma mensagem..." data-chat-input <?= $novo ? 'autofocus' : '' ?>><?= e($sugestao) ?></textarea>
              <button class="button button--primary" type="submit" data-chat-send>Enviar</button>
              <small class="chat-composer__hint" data-chat-status>Enter envia · Shift + Enter quebra a linha</small>
            </form>
          <?php endif; ?>
        </section>
      </div>
    </main>
  </body>
</html>
