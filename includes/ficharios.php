<?php

declare(strict_types=1);

/**
 * Funções compartilhadas dos fichários: cores, consultas e componentes visuais.
 */

const FICHARIO_COR_PADRAO = '#ed5a2d';
const FICHARIO_CARTAS_POR_PAGINA = 9;

/** Cores prontas oferecidas ao criar ou editar um fichário. */
const FICHARIO_CORES = [
    '#ed5a2d' => 'Laranja',
    '#d93b3b' => 'Vermelho',
    '#e0478f' => 'Rosa',
    '#7b3fd1' => 'Roxo',
    '#2f6fdb' => 'Azul',
    '#1aa3a3' => 'Turquesa',
    '#2e9e5b' => 'Verde',
    '#e8b21a' => 'Amarelo',
    '#8a5a3c' => 'Marrom',
    '#2b2733' => 'Preto',
];

function normalizaCorFichario(mixed $cor): ?string
{
    $cor = strtolower(trim((string) $cor));

    return preg_match('/^#[0-9a-f]{6}$/', $cor) === 1 ? $cor : null;
}

/** Lê a cor enviada pelo formulário (cor pronta ou personalizada). */
function corEnviadaFichario(array $dados, string $campo = 'fichario_cor'): ?string
{
    $escolha = (string) ($dados[$campo] ?? '');

    if ($escolha === 'custom') {
        return normalizaCorFichario($dados[$campo . '_custom'] ?? '');
    }

    return normalizaCorFichario($escolha);
}

function corFichario(array $fichario): string
{
    return normalizaCorFichario($fichario['fichario_cor'] ?? '') ?? FICHARIO_COR_PADRAO;
}

function totalPaginasFichario(int $espacos): int
{
    return (int) ceil(max(1, $espacos) / FICHARIO_CARTAS_POR_PAGINA);
}

/** Cartas do fichário indexadas pelo número do espaço (slot). */
function cartasDoFichario(PDO $pdo, int $ficharioId): array
{
    $statement = $pdo->prepare(
        'SELECT carta_slot, carta_nome, carta_titulo, carta_imagem, carta_raridade, carta_colecao, carta_numero
         FROM carta
         WHERE fichario_id = :fichario_id
         ORDER BY carta_slot ASC'
    );
    $statement->execute([':fichario_id' => $ficharioId]);

    $cartas = [];

    foreach ($statement->fetchAll() as $carta) {
        $cartas[(int) $carta['carta_slot']] = $carta;
    }

    return $cartas;
}

/** Até $limite imagens de cartas por fichário, para as miniaturas das capas. */
function imagensDosFicharios(PDO $pdo, array $ficharioIds, int $limite = 3): array
{
    $ficharioIds = array_values(array_unique(array_map('intval', $ficharioIds)));

    if ($ficharioIds === []) {
        return [];
    }

    $marcadores = implode(',', array_fill(0, count($ficharioIds), '?'));
    $statement = $pdo->prepare(
        "SELECT fichario_id, carta_imagem
         FROM carta
         WHERE fichario_id IN ($marcadores) AND carta_imagem IS NOT NULL AND carta_imagem <> ''
         ORDER BY fichario_id, carta_slot"
    );
    $statement->execute($ficharioIds);

    $imagens = [];

    foreach ($statement->fetchAll() as $linha) {
        $id = (int) $linha['fichario_id'];

        if (count($imagens[$id] ?? []) < $limite) {
            $imagens[$id][] = (string) $linha['carta_imagem'];
        }
    }

    return $imagens;
}

/** Dados enviados ao fichario-viewer.js. */
function dadosViewerFichario(array $fichario, array $cartasPorSlot, string $dono, bool $editavel): array
{
    $cartas = [];

    foreach ($cartasPorSlot as $slot => $carta) {
        $cartas[] = [
            'slot' => (int) $slot,
            'apiId' => (string) $carta['carta_nome'],
            'titulo' => (string) $carta['carta_titulo'],
            'imagem' => (string) ($carta['carta_imagem'] ?? ''),
            'raridade' => (string) ($carta['carta_raridade'] ?? ''),
            'colecao' => (string) ($carta['carta_colecao'] ?? ''),
            'numero' => (string) ($carta['carta_numero'] ?? ''),
        ];
    }

    return [
        'id' => (int) $fichario['fichario_id'],
        'nome' => (string) $fichario['fichario_nome'],
        'cor' => corFichario($fichario),
        'espacos' => (int) $fichario['fichario_espacos'],
        'dono' => $dono,
        'editavel' => $editavel,
        'cartas' => $cartas,
    ];
}

/** Visualizador do fichário com capa, páginas 3×3 e efeito de virar página. */
function renderViewerFichario(array $dados): void
{
    $json = json_encode(
        $dados,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    $hint = $dados['editavel'] ? 'Clique em um espaço para adicionar ou trocar uma carta' : 'Clique em uma carta para ver os detalhes';
    ?>
    <section class="dex-binder" style="--binder-color: <?= e($dados['cor']) ?>" data-binder-viewer aria-label="Fichário <?= e($dados['nome']) ?>">
      <script type="application/json" class="dex-binder__data"><?= $json ?></script>

      <div class="viewer-card">
        <div class="viewer-toolbar">
          <div class="viewer-toolbar__status">
            <span class="live-dot" aria-hidden="true"></span>
            <span data-binder-status>Capa</span>
          </div>

          <div class="view-switch" role="group" aria-label="Modo de visualização">
            <button class="view-switch__button is-active" type="button" data-binder-view="book">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 5.5A3.5 3.5 0 0 1 6.5 2H11v17H6.5A3.5 3.5 0 0 0 3 22V5.5ZM21 5.5A3.5 3.5 0 0 0 17.5 2H13v17h4.5A3.5 3.5 0 0 1 21 22V5.5Z" /></svg>
              <span>Fichário</span>
            </button>
            <button class="view-switch__button" type="button" data-binder-view="page">
              <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="2" width="14" height="20" rx="2" /><path d="M9 6h6M9 10h6M9 14h6M9 18h4" /></svg>
              <span>Página</span>
            </button>
          </div>
        </div>

        <div class="binder-stage" data-binder-stage>
          <div class="binder-stage__halo" aria-hidden="true"></div>

          <button class="page-arrow page-arrow--previous" type="button" data-binder-prev aria-label="Página anterior">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
          </button>

          <div class="book-area">
            <div class="book-pages" data-binder-pages aria-live="polite"></div>
            <div class="page-turn-layer" data-binder-turn aria-hidden="true"></div>
          </div>

          <button class="page-arrow page-arrow--next" type="button" data-binder-next aria-label="Próxima página">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6" /></svg>
          </button>

          <div class="stage-hint">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 7h8M8 12h8M8 17h5M5 3h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z" /></svg>
            <?= e($hint) ?> · use as setas do teclado para virar
          </div>
        </div>

        <div class="viewer-pagination">
          <button class="pagination-button" type="button" data-binder-prev>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
            Anterior
          </button>
          <div class="pagination-status">
            <strong data-binder-page-label>Capa</strong>
            <span><?= totalPaginasFichario((int) $dados['espacos']) ?> páginas · <?= (int) $dados['espacos'] ?> espaços</span>
          </div>
          <button class="pagination-button pagination-button--next" type="button" data-binder-next>
            Próxima
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6" /></svg>
          </button>
        </div>
      </div>
    </section>
    <?php
}

/** Seletor de cor (cores prontas + personalizada). */
function renderSeletorCor(string $corAtual, string $campo = 'fichario_cor', string $legenda = 'Cor do fichário'): void
{
    $corAtual = normalizaCorFichario($corAtual) ?? FICHARIO_COR_PADRAO;
    $personalizada = !array_key_exists($corAtual, FICHARIO_CORES);
    ?>
    <fieldset class="color-picker" data-color-picker>
      <legend><?= e($legenda) ?></legend>
      <div class="color-picker__options">
        <?php foreach (FICHARIO_CORES as $hex => $nome): ?>
          <label class="color-swatch" title="<?= e($nome) ?>">
            <input type="radio" name="<?= e($campo) ?>" value="<?= e($hex) ?>" <?= $hex === $corAtual ? 'checked' : '' ?> />
            <span class="color-swatch__dot" style="--swatch: <?= e($hex) ?>"></span>
            <span class="visually-hidden"><?= e($nome) ?></span>
          </label>
        <?php endforeach; ?>

        <label class="color-swatch color-swatch--custom" title="Escolher outra cor">
          <input type="radio" name="<?= e($campo) ?>" value="custom" <?= $personalizada ? 'checked' : '' ?> data-color-custom-radio />
          <span class="color-swatch__dot" style="--swatch: <?= e($personalizada ? $corAtual : '#ffffff') ?>" data-color-custom-dot>
            <input type="color" name="<?= e($campo) ?>_custom" value="<?= e($personalizada ? $corAtual : '#4a90e2') ?>" aria-label="Escolher outra cor" data-color-custom-input />
          </span>
          <span class="visually-hidden">Personalizada</span>
        </label>
      </div>
    </fieldset>
    <?php
}

/** Miniatura de um fichário (capa colorida + progresso). */
function renderCartaoFichario(array $fichario, array $imagens, string $link, ?string $dono = null, bool $mostrarVisibilidade = false): void
{
    $total = (int) ($fichario['total_cartas'] ?? 0);
    $espacos = max(1, (int) $fichario['fichario_espacos']);
    $progresso = min(100, round($total / $espacos * 100, 1));
    ?>
    <article class="binder-tile" style="--binder-color: <?= e(corFichario($fichario)) ?>">
      <a class="binder-tile__link" href="<?= e($link) ?>">
        <div class="binder-tile__cover" aria-hidden="true">
          <span class="binder-tile__rings"><i></i><i></i><i></i></span>
          <?php if ($imagens !== []): ?>
            <span class="binder-tile__cards binder-tile__cards--<?= count($imagens) ?>">
              <?php foreach ($imagens as $imagem): ?>
                <img src="<?= e($imagem) ?>" alt="" loading="lazy" decoding="async" />
              <?php endforeach; ?>
            </span>
          <?php else: ?>
            <span class="binder-tile__emblem"></span>
          <?php endif; ?>
          <strong class="binder-tile__title"><?= e($fichario['fichario_nome']) ?></strong>
        </div>
        <div class="binder-tile__body">
          <h3><?= e($fichario['fichario_nome']) ?></h3>
          <p><?= $total ?> de <?= $espacos ?> cartas</p>
          <div class="binder-progress" aria-hidden="true"><span style="width: <?= e((string) $progresso) ?>%"></span></div>
          <small>
            <?php if ($dono !== null): ?>@<?= e($dono) ?><?php endif; ?>
            <?php if ($dono !== null && $mostrarVisibilidade): ?> · <?php endif; ?>
            <?php if ($mostrarVisibilidade): ?><?= !empty($fichario['fichario_publico']) ? 'Público' : 'Privado' ?><?php endif; ?>
          </small>
        </div>
      </a>
    </article>
    <?php
}

/** Cor de avatar estável a partir do nome de usuário. */
function corAvatar(string $username): string
{
    return sprintf('hsl(%d 55%% 42%%)', crc32(strtolower($username)) % 360);
}
