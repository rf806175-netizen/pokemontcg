<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/anuncios.php';
require_once __DIR__ . '/includes/tcgdex.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método não permitido.');
}

$usuarioId = exigeLogin();
$pdo = db();

function redirecionaAnuncio(string $destino): never
{
    header('Location: ' . $destino, true, 303);
    exit;
}

function anuncioDoUsuario(PDO $pdo, int $anuncioId, int $usuarioId): ?array
{
    $anuncio = buscarAnuncio($pdo, $anuncioId);

    return $anuncio !== null && (int) $anuncio['usuario_id'] === $usuarioId ? $anuncio : null;
}

/** Grava (ou troca) a carta do anúncio com os dados atuais da TCGdex. */
function salvarCartaAnuncio(PDO $pdo, int $anuncioId, array $card): void
{
    $dados = json_encode($card['raw'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

    $pdo->prepare('DELETE FROM carta WHERE anuncio_id = :anuncio_id')->execute([':anuncio_id' => $anuncioId]);
    $pdo->prepare(
        'INSERT INTO carta (
            carta_nome, carta_slot, carta_titulo, carta_imagem, carta_raridade,
            carta_colecao, carta_numero, carta_dados, fichario_id, anuncio_id
        ) VALUES (
            :api_id, 0, :titulo, :imagem, :raridade, :colecao, :numero, :dados, NULL, :anuncio_id
        )'
    )->execute([
        ':api_id' => $card['id'],
        ':titulo' => $card['name'],
        ':imagem' => $card['image'],
        ':raridade' => $card['rarity'],
        ':colecao' => $card['set'],
        ':numero' => $card['localId'],
        ':dados' => $dados,
        ':anuncio_id' => $anuncioId,
    ]);
}

if (!csrfValido($_POST['csrf_token'] ?? null)) {
    defineMensagem('erro', 'A sessão expirou. Atualize a página e tente novamente.');
    redirecionaAnuncio('anuncios.php');
}

$action = (string) ($_POST['action'] ?? '');
$anuncioId = filter_input(INPUT_POST, 'anuncio_id', FILTER_VALIDATE_INT) ?: null;
$voltarPara = 'anuncios.php';

try {
    if ($action === 'create' || $action === 'update') {
        $anuncio = null;

        if ($action === 'update') {
            $anuncio = $anuncioId ? anuncioDoUsuario($pdo, $anuncioId, $usuarioId) : null;

            if ($anuncio === null) {
                throw new InvalidArgumentException('Anúncio não encontrado ou sem permissão de acesso.');
            }

            $voltarPara = 'anunciar.php?editar=' . $anuncioId;
        } else {
            $voltarPara = 'anunciar.php';
        }

        $apiId = trim((string) ($_POST['carta_api_id'] ?? ''));
        $titulo = trim((string) ($_POST['anuncio_titulo'] ?? ''));
        $descricao = trim(str_replace("\r\n", "\n", (string) ($_POST['anuncio_descricao'] ?? '')));
        $valor = lerValorAnuncio($_POST['anuncio_valor'] ?? '');
        $condicao = (string) ($_POST['anuncio_condicao'] ?? '');

        if ($apiId === '') {
            throw new InvalidArgumentException('Escolha a carta que você quer anunciar.');
        }

        if ($valor === null) {
            throw new InvalidArgumentException('Informe um preço válido entre R$ 0,01 e ' . formatarPreco(ANUNCIO_VALOR_MAXIMO) . '.');
        }

        if (!array_key_exists($condicao, ANUNCIO_CONDICOES)) {
            throw new InvalidArgumentException('Escolha a condição da carta.');
        }

        if (mb_strlen($descricao, 'UTF-8') > 400) {
            throw new InvalidArgumentException('A descrição deve ter até 400 caracteres.');
        }

        // Só consulta a TCGdex se a carta for nova ou tiver sido trocada.
        $card = null;

        if ($anuncio === null || $anuncio['carta_nome'] !== $apiId) {
            $card = buscarCartaTcgdex($apiId);

            if ($card === null) {
                throw new InvalidArgumentException('A carta escolhida não foi encontrada na TCGdex.');
            }
        }

        if ($titulo === '') {
            $titulo = (string) ($card['name'] ?? $anuncio['carta_titulo'] ?? 'Carta Pokémon');
        }

        $titulo = mb_substr($titulo, 0, 60, 'UTF-8');

        $pdo->beginTransaction();

        if ($anuncio === null) {
            $pdo->prepare(
                'INSERT INTO anuncio (anuncio_titulo, anuncio_descricao, anuncio_valor, anuncio_condicao, anuncio_ativo, usuario_id)
                 VALUES (:titulo, :descricao, :valor, :condicao, 1, :usuario_id)'
            )->execute([
                ':titulo' => $titulo,
                ':descricao' => $descricao,
                ':valor' => number_format($valor, 2, '.', ''),
                ':condicao' => $condicao,
                ':usuario_id' => $usuarioId,
            ]);
            $anuncioId = (int) $pdo->lastInsertId();
        } else {
            $pdo->prepare(
                'UPDATE anuncio
                 SET anuncio_titulo = :titulo, anuncio_descricao = :descricao,
                     anuncio_valor = :valor, anuncio_condicao = :condicao
                 WHERE anuncio_id = :id AND usuario_id = :usuario_id'
            )->execute([
                ':titulo' => $titulo,
                ':descricao' => $descricao,
                ':valor' => number_format($valor, 2, '.', ''),
                ':condicao' => $condicao,
                ':id' => $anuncioId,
                ':usuario_id' => $usuarioId,
            ]);
        }

        if ($card !== null) {
            salvarCartaAnuncio($pdo, (int) $anuncioId, $card);
        }

        $pdo->commit();

        defineMensagem('sucesso', $action === 'create' ? 'Anúncio publicado!' : 'Anúncio atualizado.');
        redirecionaAnuncio('anuncio.php?id=' . $anuncioId);
    }

    $anuncio = $anuncioId ? anuncioDoUsuario($pdo, $anuncioId, $usuarioId) : null;

    if ($anuncio === null) {
        throw new InvalidArgumentException('Anúncio não encontrado ou sem permissão de acesso.');
    }

    if ($action === 'toggle') {
        $novoStatus = (int) $anuncio['anuncio_ativo'] === 1 ? 0 : 1;
        $pdo->prepare('UPDATE anuncio SET anuncio_ativo = :ativo WHERE anuncio_id = :id AND usuario_id = :usuario_id')
            ->execute([':ativo' => $novoStatus, ':id' => $anuncioId, ':usuario_id' => $usuarioId]);

        defineMensagem('sucesso', $novoStatus ? 'Anúncio reativado.' : 'Anúncio marcado como vendido e encerrado.');
        redirecionaAnuncio('anuncio.php?id=' . $anuncioId);
    }

    if ($action === 'delete') {
        $pdo->beginTransaction();
        $pdo->prepare('DELETE FROM carta WHERE anuncio_id = :id')->execute([':id' => $anuncioId]);
        $pdo->prepare('DELETE FROM anuncio WHERE anuncio_id = :id AND usuario_id = :usuario_id')
            ->execute([':id' => $anuncioId, ':usuario_id' => $usuarioId]);
        $pdo->commit();

        defineMensagem('sucesso', 'Anúncio excluído.');
        redirecionaAnuncio('anuncios.php?meus=1');
    }

    throw new InvalidArgumentException('Ação inválida.');
} catch (InvalidArgumentException $exception) {
    defineMensagem('erro', $exception->getMessage());
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Erro nos anúncios: ' . $exception->getMessage());
    defineMensagem('erro', 'Não foi possível concluir a operação. Verifique o banco de dados e a conexão com a TCGdex.');
}

// Em caso de erro no formulário, devolve o que o usuário tinha digitado.
if ($action === 'create' || $action === 'update') {
    $_SESSION['anuncio_form'] = [
        'carta_api_id' => (string) ($_POST['carta_api_id'] ?? ''),
        'anuncio_titulo' => mb_substr((string) ($_POST['anuncio_titulo'] ?? ''), 0, 60, 'UTF-8'),
        'anuncio_valor' => mb_substr((string) ($_POST['anuncio_valor'] ?? ''), 0, 20, 'UTF-8'),
        'anuncio_condicao' => (string) ($_POST['anuncio_condicao'] ?? 'NM'),
        'anuncio_descricao' => mb_substr((string) ($_POST['anuncio_descricao'] ?? ''), 0, 400, 'UTF-8'),
    ];
} elseif ($anuncioId) {
    $voltarPara = 'anuncio.php?id=' . $anuncioId;
}

redirecionaAnuncio($voltarPara);
