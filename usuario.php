<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/ficharios.php';
require_once __DIR__ . '/includes/anuncios.php';
require_once __DIR__ . '/includes/perfil.php';
require_once __DIR__ . '/includes/layout.php';

$pdo = db();
$username = trim((string) ($_GET['u'] ?? ''));
$username = ltrim($username, '@');

$statement = $pdo->prepare(
    'SELECT usuario_id, usuario_username, usuario_primnome, usuario_criado,
            usuario_foto, usuario_bio, usuario_cidade, usuario_contato, usuario_cor
     FROM usuario
     WHERE usuario_username = :username
     LIMIT 1'
);
$statement->execute([':username' => $username]);
$usuario = $statement->fetch();

if (!$usuario) {
    http_response_code(404);
}

$ficharios = [];
$anuncios = [];
$totalCartas = 0;
$ehDono = false;

if ($usuario) {
    $ehDono = usuarioLogadoId() === (int) $usuario['usuario_id'];

    $statement = $pdo->prepare(
        'SELECT f.fichario_id, f.fichario_nome, f.fichario_espacos, f.fichario_cor, f.fichario_publico,
                COUNT(c.carta_id) AS total_cartas
         FROM fichario f
         LEFT JOIN carta c ON c.fichario_id = f.fichario_id
         WHERE f.usuario_id = :usuario_id AND f.fichario_publico = 1
         GROUP BY f.fichario_id
         ORDER BY f.fichario_criado DESC, f.fichario_id DESC'
    );
    $statement->execute([':usuario_id' => (int) $usuario['usuario_id']]);
    $ficharios = $statement->fetchAll();
    $totalCartas = array_sum(array_map('intval', array_column($ficharios, 'total_cartas')));

    $statement = $pdo->prepare(
        sqlAnuncios() . ' WHERE a.usuario_id = :usuario_id AND a.anuncio_ativo = 1
                          ORDER BY a.anuncio_criado DESC, a.anuncio_id DESC LIMIT 12'
    );
    $statement->execute([':usuario_id' => (int) $usuario['usuario_id']]);
    $anuncios = $statement->fetchAll();
}

$imagens = imagensDosFicharios($pdo, array_column($ficharios, 'fichario_id'));
$titulo = $usuario ? '@' . $usuario['usuario_username'] : 'Usuário não encontrado';
?>
<!doctype html>
<html lang="pt-BR">
  <head>
    <?php cabecaPagina($titulo, 'Fichários públicos de Pokémon TCG.'); ?>
  </head>
  <body class="profile-page">
    <?php cabecalhoSite('comunidade'); ?>

    <main class="profile-container">
      <a class="editor-back" href="usuarios.php">← Voltar para a comunidade</a>

      <?php if (!$usuario): ?>
        <div class="profile-empty">
          <span aria-hidden="true">?</span>
          <h3>Usuário não encontrado.</h3>
          <p>Use a busca no topo da página para procurar outro colecionador.</p>
        </div>
      <?php else: ?>
        <?php $nomeUsuario = (string) $usuario['usuario_username']; ?>
        <?php
            $contato = trim((string) ($usuario['usuario_contato'] ?? ''));
            $linkContato = $contato !== '' ? linkContato($contato) : null;
        ?>
        <section class="public-profile-card" style="--profile-color: <?= e(corPerfil($usuario)) ?>">
          <div class="profile-card__banner"></div>
          <div class="public-profile-card__body">
            <span class="profile-card__avatar"><?php renderAvatar($usuario, 'user-avatar--xl'); ?></span>
            <div class="public-profile-card__identity">
              <span class="profile-kicker">Colecionador</span>
              <h1><?= e($usuario['usuario_primnome']) ?></h1>
              <p>
                @<?= e($nomeUsuario) ?>
                <?php if (!empty($usuario['usuario_cidade'])): ?> · <?= e($usuario['usuario_cidade']) ?><?php endif; ?>
                · membro desde <?= e(date('m/Y', strtotime((string) $usuario['usuario_criado']))) ?>
              </p>
              <?php if (!empty($usuario['usuario_bio'])): ?>
                <p class="public-profile-card__bio"><?= e($usuario['usuario_bio']) ?></p>
              <?php endif; ?>
              <div class="public-profile-card__links">
                <?php if ($contato !== ''): ?>
                  <?php if ($linkContato): ?>
                    <a class="profile-card__contact" href="<?= e($linkContato) ?>" target="_blank" rel="noopener noreferrer nofollow"><?= e($contato) ?></a>
                  <?php else: ?>
                    <span class="profile-card__contact"><?= e($contato) ?></span>
                  <?php endif; ?>
                <?php endif; ?>
                <?php if ($ehDono): ?>
                  <a class="button button--outline" href="editar-perfil.php">Editar perfil</a>
                <?php elseif (usuarioLogadoId() !== null): ?>
                  <a class="button button--primary" href="conversas.php?com=<?= e(rawurlencode($nomeUsuario)) ?>">Enviar mensagem</a>
                <?php else: ?>
                  <a class="button button--outline" href="login.php">Entre para enviar mensagem</a>
                <?php endif; ?>
              </div>
            </div>
          </div>
          <div class="public-profile__stats">
            <div><strong><?= count($ficharios) ?></strong><span><?= count($ficharios) === 1 ? 'fichário público' : 'fichários públicos' ?></span></div>
            <div><strong><?= $totalCartas ?></strong><span>cartas</span></div>
            <div><strong><?= count($anuncios) ?></strong><span><?= count($anuncios) === 1 ? 'anúncio ativo' : 'anúncios ativos' ?></span></div>
          </div>
        </section>

        <?php if ($ehDono): ?>
          <div class="profile-alert profile-alert--info" role="status">
            Este é o seu perfil como os outros usuários veem. Fichários privados não aparecem aqui —
            <a href="perfil.php">gerencie seus fichários</a>.
          </div>
        <?php endif; ?>

        <section class="community-section" aria-labelledby="binders-title">
          <div class="profile-section-heading profile-section-heading--row">
            <div>
              <span>Coleção</span>
              <h2 id="binders-title">Fichários de @<?= e($nomeUsuario) ?></h2>
            </div>
          </div>

          <?php if ($ficharios === []): ?>
            <div class="profile-empty">
              <span aria-hidden="true">+</span>
              <h3>Nenhum fichário público.</h3>
              <p>Este colecionador ainda não compartilhou nenhum fichário.</p>
            </div>
          <?php else: ?>
            <div class="binder-grid">
              <?php foreach ($ficharios as $fichario): ?>
                <?php renderCartaoFichario(
                    $fichario,
                    $imagens[(int) $fichario['fichario_id']] ?? [],
                    'ver-fichario.php?id=' . (int) $fichario['fichario_id'],
                    $nomeUsuario
                ); ?>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </section>

        <?php if ($anuncios !== []): ?>
          <section class="community-section" aria-labelledby="ads-title">
            <div class="profile-section-heading profile-section-heading--row">
              <div>
                <span>À venda</span>
                <h2 id="ads-title">Anúncios de @<?= e($nomeUsuario) ?></h2>
              </div>
              <a class="profile-user-card__link" href="anuncios.php?q=<?= e(rawurlencode($nomeUsuario)) ?>">Ver todos →</a>
            </div>
            <div class="ad-grid">
              <?php foreach ($anuncios as $anuncio): ?>
                <?php renderCartaoAnuncio($anuncio); ?>
              <?php endforeach; ?>
            </div>
          </section>
        <?php endif; ?>
      <?php endif; ?>
    </main>
  </body>
</html>
