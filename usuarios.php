<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/ficharios.php';
require_once __DIR__ . '/includes/perfil.php';
require_once __DIR__ . '/includes/layout.php';

$pdo = db();
$busca = trim((string) ($_GET['q'] ?? ''));
$busca = function_exists('mb_substr') ? mb_substr($busca, 0, 60, 'UTF-8') : substr($busca, 0, 60);
$usuarioLogado = usuarioLogadoId();

$usuarios = [];
$ficharios = [];

if ($busca !== '') {
    // Escapa % e _ para que sejam tratados como texto comum no LIKE.
    $like = '%' . addcslashes($busca, '%_\\') . '%';

    $statement = $pdo->prepare(
        "SELECT u.usuario_id, u.usuario_username, u.usuario_primnome, u.usuario_foto, u.usuario_cidade,
                COUNT(f.fichario_id) AS ficharios_publicos
         FROM usuario u
         LEFT JOIN fichario f ON f.usuario_id = u.usuario_id AND f.fichario_publico = 1
         WHERE u.usuario_username LIKE :busca_username
            OR u.usuario_primnome LIKE :busca_nome
            OR CONCAT(u.usuario_primnome, ' ', u.usuario_sobrenome) LIKE :busca_nome_completo
         GROUP BY u.usuario_id, u.usuario_username, u.usuario_primnome, u.usuario_foto, u.usuario_cidade
         ORDER BY (u.usuario_username = :busca_exata) DESC, ficharios_publicos DESC, u.usuario_username
         LIMIT 30"
    );
    $statement->execute([
        ':busca_username' => $like,
        ':busca_nome' => $like,
        ':busca_nome_completo' => $like,
        ':busca_exata' => ltrim($busca, '@'),
    ]);
    $usuarios = $statement->fetchAll();

    $statement = $pdo->prepare(
        'SELECT f.fichario_id, f.fichario_nome, f.fichario_espacos, f.fichario_cor, f.fichario_publico,
                u.usuario_username, COUNT(c.carta_id) AS total_cartas
         FROM fichario f
         JOIN usuario u ON u.usuario_id = f.usuario_id
         LEFT JOIN carta c ON c.fichario_id = f.fichario_id
         WHERE f.fichario_publico = 1
           AND (f.fichario_nome LIKE :busca_fichario OR u.usuario_username LIKE :busca_dono)
         GROUP BY f.fichario_id, u.usuario_username
         ORDER BY total_cartas DESC, f.fichario_criado DESC
         LIMIT 24'
    );
    $statement->execute([':busca_fichario' => $like, ':busca_dono' => $like]);
    $ficharios = $statement->fetchAll();
} else {
    // Sem busca: mostra os fichários públicos mais recentes da comunidade.
    $statement = $pdo->query(
        'SELECT f.fichario_id, f.fichario_nome, f.fichario_espacos, f.fichario_cor, f.fichario_publico,
                u.usuario_username, COUNT(c.carta_id) AS total_cartas
         FROM fichario f
         JOIN usuario u ON u.usuario_id = f.usuario_id
         LEFT JOIN carta c ON c.fichario_id = f.fichario_id
         WHERE f.fichario_publico = 1
         GROUP BY f.fichario_id, u.usuario_username
         ORDER BY f.fichario_criado DESC, f.fichario_id DESC
         LIMIT 24'
    );
    $ficharios = $statement->fetchAll();
}

$imagens = imagensDosFicharios($pdo, array_column($ficharios, 'fichario_id'));
?>
<!doctype html>
<html lang="pt-BR">
  <head>
    <?php cabecaPagina($busca !== '' ? 'Busca: ' . $busca : 'Comunidade', 'Encontre colecionadores e veja fichários públicos de Pokémon TCG.'); ?>
  </head>
  <body class="profile-page">
    <?php cabecalhoSite('comunidade'); ?>

    <main class="profile-container">
      <section class="profile-hero community-hero">
        <div>
          <span class="profile-kicker">Comunidade</span>
          <h1><?= $busca !== '' ? 'Resultados para “' . e($busca) . '”' : 'Encontre colecionadores.' ?></h1>
          <p>Pesquise pelo nome de usuário, nome ou pelo nome de um fichário e veja as coleções públicas.</p>
        </div>

        <form class="community-search" action="usuarios.php" method="get" role="search">
          <label class="search-box" for="communitySearch">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-4-4" /></svg>
            <input id="communitySearch" type="search" name="q" value="<?= e($busca) ?>" maxlength="60" placeholder="Ex.: charmander, Ash, Meu fichário..." autocomplete="off" />
          </label>
          <button class="button button--primary" type="submit">Pesquisar</button>
        </form>
      </section>

      <?php if ($busca !== ''): ?>
        <section class="community-section" aria-labelledby="users-title">
          <div class="profile-section-heading profile-section-heading--row">
            <div>
              <span>Colecionadores</span>
              <h2 id="users-title">Usuários encontrados</h2>
            </div>
            <strong><?= count($usuarios) ?> <?= count($usuarios) === 1 ? 'usuário' : 'usuários' ?></strong>
          </div>

          <?php if ($usuarios === []): ?>
            <div class="profile-empty">
              <span aria-hidden="true">?</span>
              <h3>Nenhum usuário encontrado.</h3>
              <p>Confira se o nome está correto ou tente só uma parte dele.</p>
            </div>
          <?php else: ?>
            <div class="user-grid">
              <?php foreach ($usuarios as $usuario): ?>
                <?php $username = (string) $usuario['usuario_username']; ?>
                <a class="user-tile" href="usuario.php?u=<?= e(rawurlencode($username)) ?>">
                  <?php renderAvatar($usuario); ?>
                  <span class="user-tile__body">
                    <strong><?= e($usuario['usuario_primnome']) ?><?php if ((int) $usuario['usuario_id'] === $usuarioLogado): ?> <em>(você)</em><?php endif; ?></strong>
                    <small>@<?= e($username) ?><?php if (!empty($usuario['usuario_cidade'])): ?> · <?= e($usuario['usuario_cidade']) ?><?php endif; ?></small>
                  </span>
                  <span class="user-tile__meta">
                    <?= (int) $usuario['ficharios_publicos'] ?>
                    <?= (int) $usuario['ficharios_publicos'] === 1 ? 'fichário público' : 'fichários públicos' ?>
                  </span>
                </a>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </section>
      <?php endif; ?>

      <section class="community-section" aria-labelledby="binders-title">
        <div class="profile-section-heading profile-section-heading--row">
          <div>
            <span>Fichários públicos</span>
            <h2 id="binders-title"><?= $busca !== '' ? 'Fichários encontrados' : 'Criados recentemente' ?></h2>
          </div>
          <strong><?= count($ficharios) ?> <?= count($ficharios) === 1 ? 'fichário' : 'fichários' ?></strong>
        </div>

        <?php if ($ficharios === []): ?>
          <div class="profile-empty">
            <span aria-hidden="true">+</span>
            <h3>Nenhum fichário público <?= $busca !== '' ? 'com esse nome' : 'ainda' ?>.</h3>
            <p>Os fichários marcados como públicos aparecem aqui.</p>
          </div>
        <?php else: ?>
          <div class="binder-grid">
            <?php foreach ($ficharios as $fichario): ?>
              <?php renderCartaoFichario(
                  $fichario,
                  $imagens[(int) $fichario['fichario_id']] ?? [],
                  'ver-fichario.php?id=' . (int) $fichario['fichario_id'],
                  (string) $fichario['usuario_username']
              ); ?>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    </main>
  </body>
</html>
