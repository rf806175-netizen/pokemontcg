<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/ficharios.php';
require_once __DIR__ . '/includes/perfil.php';
require_once __DIR__ . '/includes/layout.php';

$usuarioId = exigeLogin();
$pdo = db();

$statement = $pdo->prepare('SELECT usuario_username, usuario_primnome, usuario_sobrenome, usuario_email, usuario_foto FROM usuario WHERE usuario_id = :id LIMIT 1');
$statement->execute([':id' => $usuarioId]);
$usuario = $statement->fetch();

$statement = $pdo->prepare(
    'SELECT f.fichario_id, f.fichario_nome, f.fichario_espacos, f.fichario_cor, f.fichario_publico,
            f.fichario_criado, COUNT(c.carta_id) AS total_cartas
     FROM fichario f
     LEFT JOIN carta c ON c.fichario_id = f.fichario_id
     WHERE f.usuario_id = :usuario_id
     GROUP BY f.fichario_id
     ORDER BY f.fichario_criado DESC, f.fichario_id DESC'
);
$statement->execute([':usuario_id' => $usuarioId]);
$ficharios = $statement->fetchAll();
$imagens = imagensDosFicharios($pdo, array_column($ficharios, 'fichario_id'));
$flash = consomeMensagem();
$username = (string) ($usuario['usuario_username'] ?? '');
?>
<!doctype html>
<html lang="pt-BR">
  <head>
    <?php cabecaPagina('Meu perfil', 'Gerencie seus fichários Pokémon TCG.', ['fichario-form.js']); ?>
  </head>
  <body class="profile-page">
    <?php cabecalhoSite('perfil'); ?>

    <main class="profile-container">
      <section class="profile-hero">
        <div>
          <span class="profile-kicker">Área do usuário</span>
          <h1>Olá, <?= e($usuario['usuario_primnome'] ?? $_SESSION['usuario_nome'] ?? 'colecionador') ?>.</h1>
          <p>Crie fichários, escolha a cor da capa e adicione cartas da TCGdex.</p>
        </div>
        <div class="profile-user-card">
          <?php renderAvatar($usuario ?: []); ?>
          <strong>@<?= e($username) ?></strong>
          <span><?= e($usuario['usuario_email'] ?? '') ?></span>
          <a class="profile-user-card__link" href="editar-perfil.php">Editar perfil (foto e descrição) →</a>
          <a class="profile-user-card__link" href="usuario.php?u=<?= e(rawurlencode($username)) ?>">Ver meu perfil público →</a>
          <a class="profile-user-card__link" href="anuncios.php?meus=1">Meus anúncios →</a>
        </div>
      </section>

      <?php if ($flash): ?>
        <div class="profile-alert profile-alert--<?= e($flash['tipo']) ?>" role="status"><?= e($flash['mensagem']) ?></div>
      <?php endif; ?>

      <section class="profile-create" aria-labelledby="create-title">
        <div class="profile-section-heading">
          <span>Novo fichário</span>
          <h2 id="create-title">Monte o seu fichário.</h2>
          <p>Dê um nome, escolha o tamanho e a cor da capa. Se o nome ficar vazio, usaremos “Meu fichário”.</p>

          <div class="binder-preview" style="--binder-color: <?= e(FICHARIO_COR_PADRAO) ?>" data-binder-preview aria-hidden="true">
            <span class="binder-tile__rings"><i></i><i></i><i></i></span>
            <span class="binder-tile__emblem"></span>
            <strong data-binder-preview-name>Meu fichário</strong>
            <small>@<?= e($username) ?></small>
          </div>
        </div>

        <form class="create-binder-form create-binder-form--stacked" method="post" action="fichario-acao.php" data-binder-form>
          <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>" />
          <input type="hidden" name="action" value="create" />

          <div class="create-binder-form__row">
            <label class="profile-field">
              <span>Nome do fichário</span>
              <input name="fichario_nome" type="text" maxlength="80" placeholder="Meu fichário" data-binder-name-input />
            </label>

            <label class="profile-field">
              <span>Tamanho</span>
              <select name="fichario_espacos" required>
                <option value="60">Pequeno — 60 cartas</option>
                <option value="155">Médio — 155 cartas</option>
                <option value="200">Grande — 200 cartas</option>
              </select>
            </label>
          </div>

          <?php renderSeletorCor(FICHARIO_COR_PADRAO); ?>

          <div class="create-binder-form__footer">
            <label class="toggle-field">
              <input type="checkbox" name="fichario_publico" value="1" checked />
              <span class="toggle-field__switch" aria-hidden="true"></span>
              <span>Público — outros usuários podem encontrar e ver este fichário</span>
            </label>
            <button class="button button--primary" type="submit">Criar fichário</button>
          </div>
        </form>
      </section>

      <section class="profile-binders" aria-labelledby="binders-title">
        <div class="profile-section-heading profile-section-heading--row">
          <div>
            <span>Sua coleção</span>
            <h2 id="binders-title">Meus fichários</h2>
          </div>
          <strong><?= count($ficharios) ?> <?= count($ficharios) === 1 ? 'fichário' : 'fichários' ?></strong>
        </div>

        <?php if ($ficharios === []): ?>
          <div class="profile-empty">
            <span aria-hidden="true">+</span>
            <h3>Nenhum fichário por aqui ainda.</h3>
            <p>Use o formulário acima para criar o primeiro.</p>
          </div>
        <?php else: ?>
          <div class="binder-grid">
            <?php foreach ($ficharios as $fichario): ?>
              <?php renderCartaoFichario(
                  $fichario,
                  $imagens[(int) $fichario['fichario_id']] ?? [],
                  'fichario.php?id=' . (int) $fichario['fichario_id'],
                  null,
                  true
              ); ?>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    </main>
  </body>
</html>
