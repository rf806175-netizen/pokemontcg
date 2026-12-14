<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/ficharios.php';
require_once __DIR__ . '/includes/perfil.php';
require_once __DIR__ . '/includes/layout.php';

$usuarioId = exigeLogin();
$pdo = db();

$statement = $pdo->prepare(
    'SELECT usuario_username, usuario_primnome, usuario_sobrenome, usuario_email, usuario_telefone,
            usuario_foto, usuario_bio, usuario_cidade, usuario_contato, usuario_cor
     FROM usuario
     WHERE usuario_id = :id
     LIMIT 1'
);
$statement->execute([':id' => $usuarioId]);
$usuario = $statement->fetch();

if (!$usuario) {
    header('Location: logout.php');
    exit;
}

// Se o último envio teve erro, mostra de novo o que foi digitado.
$antigo = $_SESSION['perfil_form'] ?? [];
unset($_SESSION['perfil_form']);
$valor = static fn (string $campo): string => (string) ($antigo[$campo] ?? $usuario[$campo] ?? '');

$username = (string) $usuario['usuario_username'];
$cor = corPerfil(['usuario_cor' => $valor('usuario_cor')]);
$flash = consomeMensagem();
?>
<!doctype html>
<html lang="pt-BR">
  <head>
    <?php cabecaPagina('Meu perfil', 'Edite sua foto, descrição e informações do perfil.', ['fichario-form.js', 'editar-perfil.js']); ?>
  </head>
  <body class="profile-page">
    <?php cabecalhoSite('conta'); ?>

    <main class="profile-container">
      <section class="profile-hero">
        <div>
          <span class="profile-kicker">Meu perfil</span>
          <h1>Seu perfil.</h1>
          <p>Coloque uma foto, conte um pouco sobre você e escolha a cor do seu perfil. É assim que os outros colecionadores te veem.</p>
        </div>
        <a class="button button--outline" href="usuario.php?u=<?= e(rawurlencode($username)) ?>">Ver como os outros veem →</a>
      </section>

      <?php if ($flash): ?>
        <div class="profile-alert profile-alert--<?= e($flash['tipo']) ?>" role="status"><?= e($flash['mensagem']) ?></div>
      <?php endif; ?>

      <div class="profile-editor">
        <form class="profile-form" method="post" action="perfil-acao.php" enctype="multipart/form-data"
              data-binder-form data-profile-form data-color-preview="[data-profile-preview]" data-color-var="--profile-color">
          <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>" />
          <input type="hidden" name="action" value="update" />
          <input type="hidden" name="MAX_FILE_SIZE" value="<?= PERFIL_FOTO_TAMANHO_MAXIMO ?>" />

          <section class="profile-form__block" aria-labelledby="photo-title">
            <h2 id="photo-title">Foto</h2>
            <div class="photo-field">
              <span class="photo-field__preview" data-photo-preview>
                <?php renderAvatar($usuario, 'user-avatar--xl'); ?>
              </span>
              <div class="photo-field__actions">
                <label class="button button--outline photo-field__choose">
                  <input type="file" name="usuario_foto" accept="image/jpeg,image/png,image/webp" data-photo-input />
                  Escolher foto
                </label>
                <?php if (fotoPerfil($usuario)): ?>
                  <button class="button button--ghost" type="submit" form="removePhotoForm" data-photo-remove>Remover foto</button>
                <?php endif; ?>
                <small data-photo-status>JPG, PNG ou WebP. A foto é recortada em quadrado automaticamente.</small>
              </div>
            </div>
          </section>

          <section class="profile-form__block" aria-labelledby="about-title">
            <h2 id="about-title">Sobre você</h2>

            <div class="create-binder-form__row profile-form__row">
              <label class="profile-field">
                <span>Primeiro nome</span>
                <input name="usuario_primnome" type="text" minlength="2" maxlength="45" required value="<?= e($valor('usuario_primnome')) ?>" data-profile-name />
              </label>
              <label class="profile-field">
                <span>Sobrenome</span>
                <input name="usuario_sobrenome" type="text" minlength="2" maxlength="90" required value="<?= e($valor('usuario_sobrenome')) ?>" />
              </label>
            </div>

            <label class="profile-field">
              <span>Cidade <small>opcional</small></span>
              <input name="usuario_cidade" type="text" maxlength="80" placeholder="Ex.: São Paulo, SP" value="<?= e($valor('usuario_cidade')) ?>" data-profile-city />
            </label>

            <label class="profile-field">
              <span>Descrição <small data-bio-counter>0/300</small></span>
              <textarea name="usuario_bio" maxlength="300" rows="4" placeholder="Ex.: Coleciono cartas de Pokémon tipo Fogo desde 2016. Busco Charizards antigos!" data-profile-bio><?= e($valor('usuario_bio')) ?></textarea>
            </label>

            <label class="profile-field">
              <span>Contato público <small>opcional</small></span>
              <input name="usuario_contato" type="text" maxlength="100" placeholder="Ex.: @seu.instagram, e-mail ou link" value="<?= e($valor('usuario_contato')) ?>" data-profile-contact />
              <em class="profile-field__hint">Aparece no seu perfil e nos seus anúncios para quem quiser falar com você. Não coloque nada que você não queira mostrar.</em>
            </label>

            <?php renderSeletorCor($cor, 'usuario_cor', 'Cor do perfil'); ?>
          </section>

          <section class="profile-form__block" aria-labelledby="private-title">
            <h2 id="private-title">Dados da conta <small>só você vê</small></h2>

            <div class="create-binder-form__row profile-form__row">
              <label class="profile-field">
                <span>Nome de usuário</span>
                <input type="text" value="@<?= e($username) ?>" disabled />
              </label>
              <label class="profile-field">
                <span>E-mail de login</span>
                <input type="email" value="<?= e($usuario['usuario_email']) ?>" disabled />
              </label>
            </div>

            <label class="profile-field">
              <span>Telefone <small>opcional · não aparece para ninguém</small></span>
              <input name="usuario_telefone" type="tel" maxlength="20" placeholder="(11) 99999-9999" value="<?= e($valor('usuario_telefone')) ?>" />
            </label>
          </section>

          <div class="ad-form__footer">
            <a class="button button--ghost" href="perfil.php">Cancelar</a>
            <button class="button button--primary" type="submit">Salvar perfil</button>
          </div>
        </form>

        <aside class="profile-preview-wrap" aria-label="Prévia do perfil">
          <span class="profile-preview-wrap__label">Prévia</span>
          <article class="profile-card" style="--profile-color: <?= e($cor) ?>" data-profile-preview>
            <div class="profile-card__banner"></div>
            <div class="profile-card__body">
              <span class="profile-card__avatar" data-photo-preview-card><?php renderAvatar($usuario, 'user-avatar--large'); ?></span>
              <strong data-preview-name><?= e($valor('usuario_primnome')) ?></strong>
              <small>@<?= e($username) ?><span data-preview-city><?= $valor('usuario_cidade') !== '' ? ' · ' . e($valor('usuario_cidade')) : '' ?></span></small>
              <p data-preview-bio><?= e($valor('usuario_bio')) ?></p>
              <span class="profile-card__contact" data-preview-contact<?= $valor('usuario_contato') === '' ? ' hidden' : '' ?>><?= e($valor('usuario_contato')) ?></span>
            </div>
          </article>
        </aside>
      </div>

      <form id="removePhotoForm" method="post" action="perfil-acao.php" hidden>
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>" />
        <input type="hidden" name="action" value="remove_photo" />
      </form>
    </main>
  </body>
</html>
