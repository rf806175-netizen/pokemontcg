<?php

declare(strict_types=1);

/**
 * Partes de layout compartilhadas pelas páginas PHP.
 */

/** <head> padrão. $scripts: arquivos JS adicionais (carregados com defer). */
function cabecaPagina(string $titulo, string $descricao, array $scripts = []): void
{
    ?>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="description" content="<?= e($descricao) ?>" />
    <meta name="theme-color" content="#17131d" />
    <title><?= e($titulo) ?> — DexFolio</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="styles.css" />
    <link rel="stylesheet" href="fichario.css" />
    <link rel="stylesheet" href="anuncios.css" />
    <link rel="stylesheet" href="perfil.css" />
    <link rel="stylesheet" href="chat.css" />
    <?php foreach ($scripts as $script): ?>
      <script src="<?= e($script) ?>" defer></script>
    <?php endforeach; ?>
    <?php
}

/** Cabeçalho com a barra de pesquisa de usuários. $ativo: comunidade | anuncios | perfil | conta | mensagens. */
function cabecalhoSite(string $ativo = ''): void
{
    require_once __DIR__ . '/perfil.php';
    require_once __DIR__ . '/chat.php';

    $usuarioId = usuarioLogadoId();
    $logado = $usuarioId !== null;
    $usuarioCabecalho = null;
    $naoLidas = 0;

    if ($logado) {
        $statement = db()->prepare('SELECT usuario_username, usuario_primnome, usuario_foto FROM usuario WHERE usuario_id = :id LIMIT 1');
        $statement->execute([':id' => $usuarioId]);
        $usuarioCabecalho = $statement->fetch() ?: null;
        $naoLidas = totalNaoLidas(db(), $usuarioId);
    }

    $busca = $ativo === 'comunidade' ? trim((string) ($_GET['q'] ?? '')) : '';
    ?>
    <header class="site-header">
      <div class="header-inner header-inner--app">
        <a class="brand" href="index.html" aria-label="DexFolio — página inicial">
          <span class="brand-ball" aria-hidden="true"><span class="brand-ball__half"></span><span class="brand-ball__line"></span><span class="brand-ball__button"></span></span>
          <span class="brand-copy"><strong>DexFolio</strong><small>Seu fichário de cartas</small></span>
        </a>

        <form class="header-search" action="usuarios.php" method="get" role="search">
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-4-4" /></svg>
          <input type="search" name="q" value="<?= e($busca) ?>" maxlength="60" placeholder="Buscar colecionadores ou fichários..." aria-label="Buscar colecionadores ou fichários" autocomplete="off" />
        </form>

        <nav class="profile-nav" aria-label="Navegação da conta">
          <a class="<?= $ativo === 'comunidade' ? 'is-active' : '' ?>" href="usuarios.php">Comunidade</a>
          <a class="<?= $ativo === 'anuncios' ? 'is-active' : '' ?>" href="anuncios.php">Anúncios</a>
          <?php if ($logado): ?>
            <a class="<?= $ativo === 'perfil' ? 'is-active' : '' ?>" href="perfil.php"><span class="nav-long">Meus fichários</span><span class="nav-short">Fichários</span></a>
            <a class="profile-nav__messages<?= $ativo === 'mensagens' ? ' is-active' : '' ?>" href="conversas.php" aria-label="Mensagens">
              <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v11H9l-5 4z" /></svg>
              <span class="nav-label">Mensagens</span>
              <b class="chat-badge" data-unread-badge <?= $naoLidas > 0 ? '' : 'hidden' ?> aria-label="mensagens não lidas"><?= $naoLidas > 99 ? '99+' : $naoLidas ?></b>
            </a>
            <a class="profile-nav__me<?= $ativo === 'conta' ? ' is-active' : '' ?>" href="editar-perfil.php" title="Meu perfil">
              <?php renderAvatar($usuarioCabecalho ?? [], 'user-avatar--tiny'); ?>
              <span>Perfil</span>
            </a>
            <a href="logout.php">Sair</a>
          <?php else: ?>
            <a href="login.php">Entrar</a>
            <a class="button button--primary profile-nav__cta" href="cadastro.php">Criar conta</a>
          <?php endif; ?>
        </nav>
      </div>
    </header>
    <?php
}
