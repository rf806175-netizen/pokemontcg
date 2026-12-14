<?php

declare(strict_types=1);

/**
 * Funções compartilhadas dos anúncios de cartas.
 *
 * Cada anúncio tem a sua própria linha na tabela carta (fichario_id NULL e
 * anuncio_id preenchido), com os dados da TCGdex. Assim o anúncio continua
 * existindo mesmo que a carta seja removida de um fichário.
 */

/** Condição da carta, na escala usada no Brasil. */
const ANUNCIO_CONDICOES = [
    'M' => 'Nova (M)',
    'NM' => 'Praticamente nova (NM)',
    'SP' => 'Pouco jogada (SP)',
    'MP' => 'Moderadamente jogada (MP)',
    'HP' => 'Muito jogada (HP)',
    'D' => 'Danificada (D)',
];

const ANUNCIO_VALOR_MAXIMO = 1000000;

function formatarPreco(mixed $valor): string
{
    return 'R$ ' . number_format((float) $valor, 2, ',', '.');
}

function nomeCondicao(string $condicao): string
{
    return ANUNCIO_CONDICOES[$condicao] ?? $condicao;
}

/** Converte "12,50", "12.50" ou "1.234,56" em número; null se inválido. */
function lerValorAnuncio(mixed $valor): ?float
{
    $texto = trim(str_replace(['R$', ' '], '', (string) $valor));

    if (str_contains($texto, ',')) {
        $texto = str_replace(['.', ','], ['', '.'], $texto);
    }

    if (!preg_match('/^\d+(\.\d{1,2})?$/', $texto)) {
        return null;
    }

    $numero = round((float) $texto, 2);

    return $numero > 0 && $numero <= ANUNCIO_VALOR_MAXIMO ? $numero : null;
}

/**
 * SELECT base dos anúncios com a carta e o vendedor.
 * Junta só a primeira carta de cada anúncio.
 */
function sqlAnuncios(): string
{
    return 'SELECT a.anuncio_id, a.anuncio_titulo, a.anuncio_descricao, a.anuncio_valor,
                   a.anuncio_condicao, a.anuncio_ativo, a.anuncio_criado, a.usuario_id,
                   u.usuario_username, u.usuario_primnome, u.usuario_foto, u.usuario_contato,
                   c.carta_nome, c.carta_titulo, c.carta_imagem, c.carta_raridade,
                   c.carta_colecao, c.carta_numero
            FROM anuncio a
            JOIN usuario u ON u.usuario_id = a.usuario_id
            LEFT JOIN carta c ON c.carta_id = (
                SELECT MIN(c2.carta_id) FROM carta c2 WHERE c2.anuncio_id = a.anuncio_id
            )';
}

function buscarAnuncio(PDO $pdo, int $anuncioId): ?array
{
    $statement = $pdo->prepare(sqlAnuncios() . ' WHERE a.anuncio_id = :id LIMIT 1');
    $statement->execute([':id' => $anuncioId]);

    return $statement->fetch() ?: null;
}

/** Cartão de um anúncio para as listagens. */
function renderCartaoAnuncio(array $anuncio, bool $mostrarStatus = false): void
{
    $ativo = (int) $anuncio['anuncio_ativo'] === 1;
    $imagem = (string) ($anuncio['carta_imagem'] ?? '');
    ?>
    <article class="ad-tile<?= $ativo ? '' : ' is-closed' ?>">
      <a class="ad-tile__link" href="anuncio.php?id=<?= (int) $anuncio['anuncio_id'] ?>">
        <div class="ad-tile__media">
          <?php if ($imagem !== ''): ?>
            <img src="<?= e($imagem) ?>" alt="<?= e($anuncio['carta_titulo'] ?? $anuncio['anuncio_titulo']) ?>" loading="lazy" decoding="async" />
          <?php else: ?>
            <span class="ad-tile__noimage">Sem imagem</span>
          <?php endif; ?>
          <span class="ad-badge ad-badge--condition" title="<?= e(nomeCondicao((string) $anuncio['anuncio_condicao'])) ?>"><?= e($anuncio['anuncio_condicao']) ?></span>
          <?php if ($mostrarStatus || !$ativo): ?>
            <span class="ad-badge ad-badge--status<?= $ativo ? ' is-active' : '' ?>"><?= $ativo ? 'Ativo' : 'Encerrado' ?></span>
          <?php endif; ?>
        </div>
        <div class="ad-tile__body">
          <strong class="ad-tile__price"><?= e(formatarPreco($anuncio['anuncio_valor'])) ?></strong>
          <h3><?= e($anuncio['anuncio_titulo']) ?></h3>
          <?php if (!empty($anuncio['carta_colecao'])): ?>
            <p><?= e($anuncio['carta_colecao']) ?><?= !empty($anuncio['carta_numero']) ? ' · #' . e($anuncio['carta_numero']) : '' ?></p>
          <?php endif; ?>
          <small>@<?= e($anuncio['usuario_username']) ?> · <?= e(date('d/m/Y', strtotime((string) $anuncio['anuncio_criado']))) ?></small>
        </div>
      </a>
    </article>
    <?php
}
