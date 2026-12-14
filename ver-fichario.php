<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/ficharios.php';
require_once __DIR__ . '/includes/layout.php';

$ficharioId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$fichario = null;

if ($ficharioId && $ficharioId > 0) {
    $pdo = db();
    $statement = $pdo->prepare(
        'SELECT f.*, u.usuario_username, u.usuario_primnome
         FROM fichario f
         JOIN usuario u ON u.usuario_id = f.usuario_id
         WHERE f.fichario_id = :id
         LIMIT 1'
    );
    $statement->execute([':id' => $ficharioId]);
    $fichario = $statement->fetch() ?: null;
}

$ehDono = $fichario !== null && usuarioLogadoId() === (int) $fichario['usuario_id'];

// Fichários privados só podem ser vistos pelo próprio dono.
if ($fichario !== null && !(int) $fichario['fichario_publico'] && !$ehDono) {
    $fichario = null;
}

if ($fichario === null) {
    http_response_code(404);
} else {
    $cartasPorSlot = cartasDoFichario($pdo, (int) $ficharioId);
}
?>
<!doctype html>
<html lang="pt-BR">
  <head>
    <?php cabecaPagina(
        $fichario ? $fichario['fichario_nome'] . ' de @' . $fichario['usuario_username'] : 'Fichário não encontrado',
        'Fichário público de Pokémon TCG.',
        ['fichario-viewer.js']
    ); ?>
  </head>
  <body class="editor-page"<?php if ($fichario): ?> style="--binder-color: <?= e(corFichario($fichario)) ?>"<?php endif; ?>>
    <?php cabecalhoSite('comunidade'); ?>

    <main class="editor-container">
      <?php if ($fichario === null): ?>
        <a class="editor-back" href="usuarios.php">← Voltar para a comunidade</a>
        <div class="profile-empty">
          <span aria-hidden="true">?</span>
          <h3>Fichário não encontrado.</h3>
          <p>Ele pode ter sido excluído ou ser privado.</p>
        </div>
      <?php else: ?>
        <?php $username = (string) $fichario['usuario_username']; ?>
        <a class="editor-back" href="usuario.php?u=<?= e(rawurlencode($username)) ?>">← Voltar para o perfil de @<?= e($username) ?></a>

        <section class="editor-hero">
          <div>
            <span class="profile-kicker">Fichário de @<?= e($username) ?></span>
            <h1><span class="editor-hero__color" aria-hidden="true"></span><?= e($fichario['fichario_nome']) ?></h1>
            <p>
              <?= count($cartasPorSlot) ?> de <?= (int) $fichario['fichario_espacos'] ?> espaços preenchidos.
              Vire as páginas e clique em uma carta para ver os detalhes.
            </p>
          </div>
          <div class="editor-hero__actions">
            <?php if ($ehDono): ?>
              <a class="button button--primary" href="fichario.php?id=<?= (int) $ficharioId ?>">Editar fichário</a>
            <?php endif; ?>
            <a class="button button--outline" href="usuario.php?u=<?= e(rawurlencode($username)) ?>">Ver perfil</a>
          </div>
        </section>

        <?php if ($ehDono && !(int) $fichario['fichario_publico']): ?>
          <div class="profile-alert profile-alert--info" role="status">Este fichário é privado: só você consegue ver esta página.</div>
        <?php endif; ?>

        <?php renderViewerFichario(dadosViewerFichario($fichario, $cartasPorSlot, $username, false)); ?>
      <?php endif; ?>
    </main>
  </body>
</html>
