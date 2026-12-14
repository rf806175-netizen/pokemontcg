<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/anuncios.php';
require_once __DIR__ . '/includes/tcgdex.php';
require_once __DIR__ . '/includes/layout.php';

$usuarioId = exigeLogin();
$pdo = db();

$editarId = filter_input(INPUT_GET, 'editar', FILTER_VALIDATE_INT);
$anuncio = null;

if ($editarId) {
    $anuncio = buscarAnuncio($pdo, (int) $editarId);

    if ($anuncio === null || (int) $anuncio['usuario_id'] !== $usuarioId) {
        http_response_code(404);
        exit('Anúncio não encontrado ou sem permissão de acesso.');
    }
}

// Cartas que o usuário já tem nos fichários, para escolher com um clique.
$statement = $pdo->prepare(
    'SELECT c.carta_nome, MIN(c.carta_titulo) AS carta_titulo, MIN(c.carta_imagem) AS carta_imagem,
            MIN(c.carta_colecao) AS carta_colecao, MIN(c.carta_numero) AS carta_numero
     FROM carta c
     JOIN fichario f ON f.fichario_id = c.fichario_id
     WHERE f.usuario_id = :usuario_id
     GROUP BY c.carta_nome
     ORDER BY carta_titulo
     LIMIT 120'
);
$statement->execute([':usuario_id' => $usuarioId]);
$cartasFicharios = $statement->fetchAll();

// Valores do formulário: tentativa anterior com erro > anúncio em edição > padrão.
$antigo = $_SESSION['anuncio_form'] ?? null;
unset($_SESSION['anuncio_form']);
$antigo = is_array($antigo) ? $antigo : [];

$valores = [
    'carta_api_id' => (string) ($antigo['carta_api_id'] ?? $anuncio['carta_nome'] ?? ''),
    'anuncio_titulo' => (string) ($antigo['anuncio_titulo'] ?? $anuncio['anuncio_titulo'] ?? ''),
    'anuncio_valor' => (string) ($antigo['anuncio_valor'] ?? (isset($anuncio['anuncio_valor']) ? number_format((float) $anuncio['anuncio_valor'], 2, '.', '') : '')),
    'anuncio_condicao' => (string) ($antigo['anuncio_condicao'] ?? $anuncio['anuncio_condicao'] ?? 'NM'),
    'anuncio_descricao' => (string) ($antigo['anuncio_descricao'] ?? $anuncio['anuncio_descricao'] ?? ''),
];

// Vindo do fichário ("Anunciar esta carta"): ?carta=<id TCGdex>.
$cartaPedida = trim((string) ($_GET['carta'] ?? ''));

if ($valores['carta_api_id'] === '' && preg_match('/^[A-Za-z0-9._-]{1,100}$/', $cartaPedida)) {
    $valores['carta_api_id'] = $cartaPedida;
}

// Dados da carta selecionada para a prévia.
$cartaSelecionada = null;

if ($valores['carta_api_id'] !== '') {
    if ($anuncio !== null && $anuncio['carta_nome'] === $valores['carta_api_id']) {
        $cartaSelecionada = [
            'id' => $anuncio['carta_nome'],
            'name' => $anuncio['carta_titulo'],
            'image' => $anuncio['carta_imagem'],
            'set' => $anuncio['carta_colecao'],
            'localId' => $anuncio['carta_numero'],
        ];
    } else {
        foreach ($cartasFicharios as $carta) {
            if ($carta['carta_nome'] === $valores['carta_api_id']) {
                $cartaSelecionada = [
                    'id' => $carta['carta_nome'],
                    'name' => $carta['carta_titulo'],
                    'image' => $carta['carta_imagem'],
                    'set' => $carta['carta_colecao'],
                    'localId' => $carta['carta_numero'],
                ];
                break;
            }
        }
    }

    if ($cartaSelecionada === null) {
        try {
            $cartaSelecionada = buscarCartaTcgdex($valores['carta_api_id']);
        } catch (Throwable $exception) {
            $cartaSelecionada = null;
        }
    }

    if ($cartaSelecionada === null) {
        $valores['carta_api_id'] = '';
    }
}

$flash = consomeMensagem();
$editando = $anuncio !== null;
?>
<!doctype html>
<html lang="pt-BR">
  <head>
    <?php cabecaPagina($editando ? 'Editar anúncio' : 'Anunciar carta', 'Anuncie uma carta Pokémon TCG.', ['anunciar.js']); ?>
  </head>
  <body class="profile-page">
    <?php cabecalhoSite('anuncios'); ?>

    <main class="profile-container">
      <a class="editor-back" href="<?= $editando ? 'anuncio.php?id=' . (int) $anuncio['anuncio_id'] : 'anuncios.php' ?>">← Voltar</a>

      <section class="profile-hero">
        <div>
          <span class="profile-kicker">Anúncios</span>
          <h1><?= $editando ? 'Editar anúncio.' : 'Anunciar uma carta.' ?></h1>
          <p>Escolha a carta, defina o preço e a condição. Use a descrição para contar detalhes e como prefere ser contatado.</p>
        </div>
      </section>

      <?php if ($flash): ?>
        <div class="profile-alert profile-alert--<?= e($flash['tipo']) ?>" role="status"><?= e($flash['mensagem']) ?></div>
      <?php endif; ?>

      <form class="ad-form" method="post" action="anuncio-acao.php" data-ad-form>
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>" />
        <input type="hidden" name="action" value="<?= $editando ? 'update' : 'create' ?>" />
        <?php if ($editando): ?>
          <input type="hidden" name="anuncio_id" value="<?= (int) $anuncio['anuncio_id'] ?>" />
        <?php endif; ?>
        <input type="hidden" name="carta_api_id" value="<?= e($valores['carta_api_id']) ?>" data-ad-card-id />

        <section class="ad-form__card" aria-labelledby="card-step">
          <h2 id="card-step"><span>1</span> Escolha a carta</h2>

          <div class="ad-selected" data-ad-selected<?= $cartaSelecionada ? '' : ' hidden' ?>>
            <img src="<?= e($cartaSelecionada['image'] ?? '') ?>" alt="" data-ad-selected-image />
            <div>
              <small>Carta selecionada</small>
              <strong data-ad-selected-name><?= e($cartaSelecionada['name'] ?? '') ?></strong>
              <span data-ad-selected-meta><?= e(trim(($cartaSelecionada['set'] ?? '') . (!empty($cartaSelecionada['localId']) ? ' · #' . $cartaSelecionada['localId'] : ''), ' ·')) ?></span>
              <button class="text-button" type="button" data-ad-change>Trocar carta</button>
            </div>
          </div>

          <div class="ad-picker" data-ad-picker<?= $cartaSelecionada ? ' hidden' : '' ?>>
            <div class="ads-tabs ads-tabs--small" role="tablist">
              <button class="is-active" type="button" role="tab" aria-selected="true" data-ad-tab="search">Buscar na TCGdex</button>
              <button type="button" role="tab" aria-selected="false" data-ad-tab="binders">Dos meus fichários (<?= count($cartasFicharios) ?>)</button>
            </div>

            <div data-ad-panel="search">
              <div class="card-search">
                <label class="profile-field">
                  <span>Nome da carta</span>
                  <input type="search" minlength="2" placeholder="Ex.: Pikachu, Charizard..." autocomplete="off" data-ad-search />
                </label>
                <button class="button button--primary" type="button" data-ad-search-button>Buscar</button>
              </div>
              <div class="card-search__status" role="status" data-ad-status>Digite pelo menos 2 caracteres.</div>
              <div class="card-results" data-ad-results></div>
            </div>

            <div data-ad-panel="binders" hidden>
              <?php if ($cartasFicharios === []): ?>
                <p class="card-search__status">Você ainda não tem cartas nos seus fichários. Use a busca na TCGdex.</p>
              <?php else: ?>
                <div class="card-results">
                  <?php foreach ($cartasFicharios as $carta): ?>
                    <button
                      class="card-result"
                      type="button"
                      data-ad-option
                      data-id="<?= e($carta['carta_nome']) ?>"
                      data-name="<?= e($carta['carta_titulo']) ?>"
                      data-image="<?= e($carta['carta_imagem'] ?? '') ?>"
                      data-meta="<?= e(trim(($carta['carta_colecao'] ?? '') . (!empty($carta['carta_numero']) ? ' · #' . $carta['carta_numero'] : ''), ' ·')) ?>"
                    >
                      <?php if (!empty($carta['carta_imagem'])): ?>
                        <img src="<?= e($carta['carta_imagem']) ?>" alt="<?= e($carta['carta_titulo']) ?>" loading="lazy" decoding="async" />
                      <?php else: ?>
                        <span class="card-result__placeholder">Sem imagem</span>
                      <?php endif; ?>
                      <span class="card-result__body">
                        <strong><?= e($carta['carta_titulo']) ?></strong>
                        <small><?= e($carta['carta_nome']) ?></small>
                      </span>
                    </button>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </section>

        <section class="ad-form__details" aria-labelledby="details-step">
          <h2 id="details-step"><span>2</span> Detalhes do anúncio</h2>

          <label class="profile-field">
            <span>Título</span>
            <input name="anuncio_titulo" type="text" maxlength="60" value="<?= e($valores['anuncio_titulo']) ?>" placeholder="Se ficar vazio, usamos o nome da carta" data-ad-title />
          </label>

          <div class="create-binder-form__row ad-form__row">
            <label class="profile-field">
              <span>Preço (R$)</span>
              <input name="anuncio_valor" type="number" inputmode="decimal" min="0.01" max="<?= ANUNCIO_VALOR_MAXIMO ?>" step="0.01" value="<?= e($valores['anuncio_valor']) ?>" placeholder="0,00" required />
            </label>

            <label class="profile-field">
              <span>Condição</span>
              <select name="anuncio_condicao" required>
                <?php foreach (ANUNCIO_CONDICOES as $codigo => $nome): ?>
                  <option value="<?= e($codigo) ?>" <?= $codigo === $valores['anuncio_condicao'] ? 'selected' : '' ?>><?= e($nome) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
          </div>

          <label class="profile-field">
            <span>Descrição <small data-ad-counter>0/400</small></span>
            <textarea name="anuncio_descricao" maxlength="400" rows="5" placeholder="Ex.: carta sem marcas, guardada em sleeve. Envio pelos Correios ou entrega em mãos. Contato pelo Instagram @..." data-ad-description><?= e($valores['anuncio_descricao']) ?></textarea>
          </label>

          <div class="ad-form__footer">
            <a class="button button--ghost" href="<?= $editando ? 'anuncio.php?id=' . (int) $anuncio['anuncio_id'] : 'anuncios.php' ?>">Cancelar</a>
            <button class="button button--primary" type="submit"><?= $editando ? 'Salvar alterações' : 'Publicar anúncio' ?></button>
          </div>
        </section>
      </form>
    </main>
  </body>
</html>
