<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/ficharios.php';
require_once __DIR__ . '/includes/layout.php';

$usuarioId = exigeLogin();
$ficharioId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$ficharioId || $ficharioId < 1) {
    http_response_code(404);
    exit('Fichário não encontrado.');
}

$pdo = db();
$statement = $pdo->prepare(
    'SELECT f.*, u.usuario_username
     FROM fichario f
     JOIN usuario u ON u.usuario_id = f.usuario_id
     WHERE f.fichario_id = :id AND f.usuario_id = :usuario_id
     LIMIT 1'
);
$statement->execute([':id' => $ficharioId, ':usuario_id' => $usuarioId]);
$fichario = $statement->fetch();

if (!$fichario) {
    http_response_code(404);
    exit('Fichário não encontrado ou sem permissão de acesso.');
}

$cartasPorSlot = cartasDoFichario($pdo, $ficharioId);
$totalCartas = count($cartasPorSlot);
$cor = corFichario($fichario);
$flash = consomeMensagem();
?>
<!doctype html>
<html lang="pt-BR">
  <head>
    <?php cabecaPagina($fichario['fichario_nome'], 'Edite seu fichário Pokémon TCG com cartas da TCGdex.', ['fichario-viewer.js', 'fichario.js', 'fichario-form.js']); ?>
  </head>
  <body class="editor-page" style="--binder-color: <?= e($cor) ?>">
    <?php cabecalhoSite('perfil'); ?>

    <main class="editor-container">
      <a class="editor-back" href="perfil.php">← Voltar para meus fichários</a>

      <section class="editor-hero">
        <div>
          <span class="profile-kicker">Editor do fichário</span>
          <h1><span class="editor-hero__color" aria-hidden="true"></span><?= e($fichario['fichario_nome']) ?></h1>
          <p>
            <?= $totalCartas ?> de <?= (int) $fichario['fichario_espacos'] ?> espaços preenchidos ·
            <?= (int) $fichario['fichario_publico'] ? 'Público' : 'Privado' ?>.
            Vire as páginas e clique em um espaço para adicionar ou trocar uma carta.
          </p>
        </div>
        <div class="editor-hero__actions">
          <?php if ((int) $fichario['fichario_publico']): ?>
            <a class="button button--outline" href="ver-fichario.php?id=<?= (int) $ficharioId ?>">Ver como visitante</a>
          <?php endif; ?>
          <div class="editor-capacity">
            <strong><?= (int) $fichario['fichario_espacos'] ?></strong>
            <span>espaços</span>
          </div>
        </div>
      </section>

      <?php if ($flash): ?>
        <div class="profile-alert profile-alert--<?= e($flash['tipo']) ?>" role="status"><?= e($flash['mensagem']) ?></div>
      <?php endif; ?>

      <?php renderViewerFichario(dadosViewerFichario($fichario, $cartasPorSlot, (string) $fichario['usuario_username'], true)); ?>

      <section class="editor-tools" aria-labelledby="settings-title">
        <form class="create-binder-form create-binder-form--stacked" method="post" action="fichario-acao.php" data-binder-form>
          <h2 class="editor-tools__title" id="settings-title">Configurações do fichário</h2>
          <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>" />
          <input type="hidden" name="action" value="update" />
          <input type="hidden" name="fichario_id" value="<?= (int) $ficharioId ?>" />

          <label class="profile-field">
            <span>Nome do fichário</span>
            <input name="fichario_nome" type="text" maxlength="80" value="<?= e($fichario['fichario_nome']) ?>" placeholder="Meu fichário" />
          </label>

          <?php renderSeletorCor($cor); ?>

          <div class="create-binder-form__footer">
            <label class="toggle-field">
              <input type="checkbox" name="fichario_publico" value="1" <?= (int) $fichario['fichario_publico'] ? 'checked' : '' ?> />
              <span class="toggle-field__switch" aria-hidden="true"></span>
              <span>Público — aparece na busca e no seu perfil</span>
            </label>
            <button class="button button--primary" type="submit">Salvar alterações</button>
          </div>
        </form>

        <form class="editor-tools__danger" method="post" action="fichario-acao.php" data-confirm-delete="true">
          <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>" />
          <input type="hidden" name="action" value="delete_binder" />
          <input type="hidden" name="fichario_id" value="<?= (int) $ficharioId ?>" />
          <button class="button button--danger" type="submit">Excluir fichário</button>
        </form>
      </section>

      <p class="editor-api-note">Busca de cartas fornecida pela <a href="https://tcgdex.dev/" target="_blank" rel="noopener noreferrer">TCGdex</a>.</p>
    </main>

    <dialog class="card-dialog" id="cardDialog" aria-labelledby="dialogTitle">
      <div class="card-dialog__header">
        <div>
          <span id="dialogSlot">Espaço</span>
          <h2 id="dialogTitle">Adicionar carta</h2>
        </div>
        <button class="dialog-close" id="closeDialog" type="button" aria-label="Fechar">×</button>
      </div>

      <p class="card-dialog__current" id="currentCard" hidden></p>

      <form class="card-search" id="cardSearchForm" role="search">
        <label class="profile-field">
          <span>Buscar na TCGdex</span>
          <input id="cardSearchInput" type="search" minlength="2" placeholder="Ex.: Pikachu, Charizard..." autocomplete="off" />
        </label>
        <button class="button button--primary" type="submit">Buscar</button>
      </form>

      <div class="card-search__status" id="cardSearchStatus" role="status">Digite pelo menos 2 caracteres.</div>
      <div class="card-results" id="cardResults"></div>

      <div class="card-dialog__footer">
        <button class="button button--danger" id="removeCardButton" type="button" hidden>Remover carta atual</button>
        <a class="button button--outline" id="sellCardLink" href="anunciar.php" hidden>Anunciar esta carta</a>
        <button class="button button--ghost" id="cancelDialog" type="button">Cancelar</button>
      </div>
    </dialog>

    <form id="saveCardForm" method="post" action="fichario-acao.php" hidden>
      <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>" />
      <input type="hidden" name="action" value="save_card" />
      <input type="hidden" name="fichario_id" value="<?= (int) $ficharioId ?>" />
      <input type="hidden" name="slot" id="saveSlot" />
      <input type="hidden" name="carta_api_id" id="saveApiId" />
    </form>

    <form id="deleteCardForm" method="post" action="fichario-acao.php" hidden>
      <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>" />
      <input type="hidden" name="action" value="delete_card" />
      <input type="hidden" name="fichario_id" value="<?= (int) $ficharioId ?>" />
      <input type="hidden" name="slot" id="deleteSlot" />
    </form>
  </body>
</html>
