<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/anuncios.php';
require_once __DIR__ . '/includes/layout.php';

$pdo = db();
$usuarioId = usuarioLogadoId();
$meus = isset($_GET['meus']) && $usuarioId !== null;

$busca = trim((string) ($_GET['q'] ?? ''));
$busca = mb_substr($busca, 0, 60, 'UTF-8');
$condicao = (string) ($_GET['condicao'] ?? '');
$condicao = array_key_exists($condicao, ANUNCIO_CONDICOES) ? $condicao : '';
$ordens = [
    'recentes' => 'a.anuncio_criado DESC, a.anuncio_id DESC',
    'menor' => 'a.anuncio_valor ASC, a.anuncio_id DESC',
    'maior' => 'a.anuncio_valor DESC, a.anuncio_id DESC',
];
$ordem = array_key_exists((string) ($_GET['ordem'] ?? ''), $ordens) ? (string) $_GET['ordem'] : 'recentes';

$where = [];
$parametros = [];

if ($meus) {
    // "Meus anúncios" mostra também os encerrados.
    $where[] = 'a.usuario_id = :usuario_id';
    $parametros[':usuario_id'] = $usuarioId;
} else {
    $where[] = 'a.anuncio_ativo = 1';
}

if ($busca !== '') {
    $like = '%' . addcslashes($busca, '%_\\') . '%';
    $where[] = '(a.anuncio_titulo LIKE :busca_titulo OR c.carta_titulo LIKE :busca_carta
                 OR c.carta_colecao LIKE :busca_colecao OR u.usuario_username LIKE :busca_vendedor)';
    $parametros[':busca_titulo'] = $like;
    $parametros[':busca_carta'] = $like;
    $parametros[':busca_colecao'] = $like;
    $parametros[':busca_vendedor'] = $like;
}

if ($condicao !== '') {
    $where[] = 'a.anuncio_condicao = :condicao';
    $parametros[':condicao'] = $condicao;
}

$statement = $pdo->prepare(
    sqlAnuncios() . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $ordens[$ordem] . ' LIMIT 60'
);
$statement->execute($parametros);
$anuncios = $statement->fetchAll();
$flash = consomeMensagem();
$filtrando = $busca !== '' || $condicao !== '';
?>
<!doctype html>
<html lang="pt-BR">
  <head>
    <?php cabecaPagina($meus ? 'Meus anúncios' : 'Anúncios', 'Compre e venda cartas Pokémon TCG com outros colecionadores.'); ?>
  </head>
  <body class="profile-page">
    <?php cabecalhoSite('anuncios'); ?>

    <main class="profile-container">
      <section class="profile-hero ads-hero">
        <div>
          <span class="profile-kicker">Anúncios</span>
          <h1><?= $meus ? 'Meus anúncios.' : 'Cartas à venda.' ?></h1>
          <p><?= $meus
              ? 'Acompanhe, edite ou encerre os anúncios que você publicou.'
              : 'Encontre cartas anunciadas por outros colecionadores ou anuncie as suas.' ?></p>
        </div>
        <a class="button button--primary" href="<?= $usuarioId !== null ? 'anunciar.php' : 'login.php' ?>">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14" /></svg>
          Anunciar uma carta
        </a>
      </section>

      <?php if ($flash): ?>
        <div class="profile-alert profile-alert--<?= e($flash['tipo']) ?>" role="status"><?= e($flash['mensagem']) ?></div>
      <?php endif; ?>

      <?php if ($usuarioId !== null): ?>
        <nav class="ads-tabs" aria-label="Filtro de anúncios">
          <a class="<?= $meus ? '' : 'is-active' ?>" href="anuncios.php">Todos os anúncios</a>
          <a class="<?= $meus ? 'is-active' : '' ?>" href="anuncios.php?meus=1">Meus anúncios</a>
        </nav>
      <?php endif; ?>

      <form class="ads-filters" method="get" action="anuncios.php" role="search">
        <?php if ($meus): ?><input type="hidden" name="meus" value="1" /><?php endif; ?>
        <label class="search-box">
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-4-4" /></svg>
          <input type="search" name="q" value="<?= e($busca) ?>" maxlength="60" placeholder="Buscar carta, coleção ou vendedor..." aria-label="Buscar anúncios" />
        </label>
        <label class="profile-field">
          <span class="visually-hidden">Condição</span>
          <select name="condicao" aria-label="Condição">
            <option value="">Todas as condições</option>
            <?php foreach (ANUNCIO_CONDICOES as $codigo => $nome): ?>
              <option value="<?= e($codigo) ?>" <?= $codigo === $condicao ? 'selected' : '' ?>><?= e($nome) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="profile-field">
          <span class="visually-hidden">Ordenar</span>
          <select name="ordem" aria-label="Ordenar por">
            <option value="recentes" <?= $ordem === 'recentes' ? 'selected' : '' ?>>Mais recentes</option>
            <option value="menor" <?= $ordem === 'menor' ? 'selected' : '' ?>>Menor preço</option>
            <option value="maior" <?= $ordem === 'maior' ? 'selected' : '' ?>>Maior preço</option>
          </select>
        </label>
        <button class="button button--outline" type="submit">Filtrar</button>
      </form>

      <section class="community-section" aria-labelledby="ads-title">
        <div class="profile-section-heading profile-section-heading--row">
          <div>
            <span><?= $meus ? 'Seus anúncios' : 'Mercado' ?></span>
            <h2 id="ads-title"><?= $filtrando ? 'Resultados' : ($meus ? 'Publicados por você' : 'Anúncios ativos') ?></h2>
          </div>
          <strong><?= count($anuncios) ?> <?= count($anuncios) === 1 ? 'anúncio' : 'anúncios' ?></strong>
        </div>

        <?php if ($anuncios === []): ?>
          <div class="profile-empty">
            <span aria-hidden="true">R$</span>
            <h3><?= $filtrando ? 'Nenhum anúncio encontrado.' : ($meus ? 'Você ainda não anunciou nenhuma carta.' : 'Ainda não há anúncios.') ?></h3>
            <p><?= $filtrando ? 'Tente outro nome ou limpe os filtros.' : 'Clique em “Anunciar uma carta” para publicar o primeiro.' ?></p>
          </div>
        <?php else: ?>
          <div class="ad-grid">
            <?php foreach ($anuncios as $anuncio): ?>
              <?php renderCartaoAnuncio($anuncio, $meus); ?>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    </main>
  </body>
</html>
