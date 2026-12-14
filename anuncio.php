<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/anuncios.php';
require_once __DIR__ . '/includes/ficharios.php';
require_once __DIR__ . '/includes/perfil.php';
require_once __DIR__ . '/includes/layout.php';

$anuncioId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$anuncio = null;

if ($anuncioId && $anuncioId > 0) {
    $anuncio = buscarAnuncio(db(), (int) $anuncioId);
}

$ehDono = $anuncio !== null && usuarioLogadoId() === (int) $anuncio['usuario_id'];
$ativo = $anuncio !== null && (int) $anuncio['anuncio_ativo'] === 1;

if ($anuncio === null) {
    http_response_code(404);
}

$flash = consomeMensagem();
?>
<!doctype html>
<html lang="pt-BR">
  <head>
    <?php cabecaPagina($anuncio ? $anuncio['anuncio_titulo'] : 'Anúncio não encontrado', 'Anúncio de carta Pokémon TCG.', ['anuncio.js']); ?>
  </head>
  <body class="profile-page">
    <?php cabecalhoSite('anuncios'); ?>

    <main class="profile-container">
      <a class="editor-back" href="<?= $ehDono ? 'anuncios.php?meus=1' : 'anuncios.php' ?>">← Voltar para os anúncios</a>

      <?php if ($flash): ?>
        <div class="profile-alert profile-alert--<?= e($flash['tipo']) ?>" role="status"><?= e($flash['mensagem']) ?></div>
      <?php endif; ?>

      <?php if ($anuncio === null): ?>
        <div class="profile-empty">
          <span aria-hidden="true">?</span>
          <h3>Anúncio não encontrado.</h3>
          <p>Ele pode ter sido excluído pelo vendedor.</p>
        </div>
      <?php else: ?>
        <?php $vendedor = (string) $anuncio['usuario_username']; ?>
        <article class="ad-detail">
          <div class="ad-detail__media">
            <?php if (!empty($anuncio['carta_imagem'])): ?>
              <img src="<?= e($anuncio['carta_imagem']) ?>" alt="<?= e($anuncio['carta_titulo'] ?? $anuncio['anuncio_titulo']) ?>" />
            <?php else: ?>
              <span class="ad-tile__noimage">Sem imagem</span>
            <?php endif; ?>
          </div>

          <div class="ad-detail__info">
            <div class="ad-detail__badges">
              <span class="ad-badge ad-badge--condition"><?= e(nomeCondicao((string) $anuncio['anuncio_condicao'])) ?></span>
              <span class="ad-badge ad-badge--status<?= $ativo ? ' is-active' : '' ?>"><?= $ativo ? 'Ativo' : 'Encerrado' ?></span>
            </div>

            <h1><?= e($anuncio['anuncio_titulo']) ?></h1>
            <strong class="ad-detail__price"><?= e(formatarPreco($anuncio['anuncio_valor'])) ?></strong>

            <?php if (!$ativo && !$ehDono): ?>
              <div class="profile-alert profile-alert--info" role="status">Este anúncio foi encerrado pelo vendedor.</div>
            <?php endif; ?>

            <?php if (trim((string) $anuncio['anuncio_descricao']) !== ''): ?>
              <div class="ad-detail__description">
                <h2>Descrição</h2>
                <p><?= e($anuncio['anuncio_descricao']) ?></p>
              </div>
            <?php endif; ?>

            <dl class="card-details__list ad-detail__card">
              <?php foreach ([
                  'Carta' => $anuncio['carta_titulo'] ?? '',
                  'Coleção' => $anuncio['carta_colecao'] ?? '',
                  'Número' => $anuncio['carta_numero'] ?? '',
                  'Raridade' => $anuncio['carta_raridade'] ?? '',
                  'ID TCGdex' => $anuncio['carta_nome'] ?? '',
                  'Publicado em' => date('d/m/Y', strtotime((string) $anuncio['anuncio_criado'])) . ' às ' . date('H:i', strtotime((string) $anuncio['anuncio_criado'])),
              ] as $rotulo => $valor): ?>
                <?php if ((string) $valor !== ''): ?>
                  <div><dt><?= e($rotulo) ?></dt><dd><?= e($valor) ?></dd></div>
                <?php endif; ?>
              <?php endforeach; ?>
            </dl>

            <a class="user-tile ad-detail__seller" href="usuario.php?u=<?= e(rawurlencode($vendedor)) ?>">
              <?php renderAvatar($anuncio); ?>
              <span class="user-tile__body">
                <strong><?= e($anuncio['usuario_primnome']) ?><?php if ($ehDono): ?> <em>(você)</em><?php endif; ?></strong>
                <small>@<?= e($vendedor) ?> · vendedor</small>
              </span>
              <span class="user-tile__meta">Ver perfil →</span>
            </a>

            <?php if ($ehDono): ?>
              <div class="ad-detail__actions">
                <a class="button button--primary" href="anunciar.php?editar=<?= (int) $anuncioId ?>">Editar anúncio</a>

                <form method="post" action="anuncio-acao.php">
                  <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>" />
                  <input type="hidden" name="action" value="toggle" />
                  <input type="hidden" name="anuncio_id" value="<?= (int) $anuncioId ?>" />
                  <button class="button button--outline" type="submit"><?= $ativo ? 'Marcar como vendido' : 'Reativar anúncio' ?></button>
                </form>

                <form method="post" action="anuncio-acao.php" data-confirm="Excluir este anúncio? Esta ação não pode ser desfeita.">
                  <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>" />
                  <input type="hidden" name="action" value="delete" />
                  <input type="hidden" name="anuncio_id" value="<?= (int) $anuncioId ?>" />
                  <button class="button button--danger" type="submit">Excluir</button>
                </form>
              </div>
            <?php else: ?>
              <?php
                $contatoVendedor = trim((string) ($anuncio['usuario_contato'] ?? ''));
                $linkVendedor = $contatoVendedor !== '' ? linkContato($contatoVendedor) : null;
                $linkConversa = 'conversas.php?com=' . rawurlencode($vendedor) . '&anuncio=' . (int) $anuncioId;
              ?>
              <div class="ad-detail__actions">
                <?php if (usuarioLogadoId() !== null): ?>
                  <a class="button button--primary" href="<?= e($linkConversa) ?>">Enviar mensagem ao vendedor</a>
                <?php else: ?>
                  <a class="button button--primary" href="login.php">Entre para conversar com o vendedor</a>
                <?php endif; ?>
              </div>
              <?php if ($contatoVendedor !== ''): ?>
                <div class="ad-detail__contact">
                  <span>Contato do vendedor</span>
                  <?php if ($linkVendedor): ?>
                    <a href="<?= e($linkVendedor) ?>" target="_blank" rel="noopener noreferrer nofollow"><?= e($contatoVendedor) ?></a>
                  <?php else: ?>
                    <strong><?= e($contatoVendedor) ?></strong>
                  <?php endif; ?>
                </div>
              <?php else: ?>
                <p class="ad-detail__hint">Combine a compra pelo chat do site. Nunca envie dinheiro antes de ter certeza de que a carta é real.</p>
              <?php endif; ?>
            <?php endif; ?>
          </div>
        </article>
      <?php endif; ?>
    </main>
  </body>
</html>
