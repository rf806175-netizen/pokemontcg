<?php

declare(strict_types=1);

/**
 * Perfil do usuário: foto, avatar e dados públicos.
 */

const PERFIL_COR_PADRAO = '#9b5de5';
const PERFIL_FOTO_PASTA = 'uploads/avatars';
const PERFIL_FOTO_TAMANHO_MAXIMO = 3 * 1024 * 1024; // 3 MB

/** Tipos de imagem aceitos => extensão do arquivo salvo. */
const PERFIL_FOTO_TIPOS = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
];

function corPerfil(array $usuario): string
{
    $cor = strtolower(trim((string) ($usuario['usuario_cor'] ?? '')));

    return preg_match('/^#[0-9a-f]{6}$/', $cor) === 1 ? $cor : PERFIL_COR_PADRAO;
}

/** Caminho da foto apenas se ela estiver dentro da pasta de avatares. */
function fotoPerfil(array $usuario): ?string
{
    $foto = (string) ($usuario['usuario_foto'] ?? '');

    return preg_match('#^uploads/avatars/[A-Za-z0-9_-]+\.(jpg|png|webp)$#', $foto) === 1 ? $foto : null;
}

/**
 * Avatar: foto do usuário ou a inicial do nome sobre uma cor.
 * $usuario precisa de usuario_username e, se houver, usuario_primnome/usuario_foto.
 */
function renderAvatar(array $usuario, string $classes = ''): void
{
    $username = (string) ($usuario['usuario_username'] ?? '');
    $nome = (string) ($usuario['usuario_primnome'] ?? '') ?: $username;
    $inicial = mb_strtoupper(mb_substr($nome, 0, 1, 'UTF-8'), 'UTF-8');
    $foto = fotoPerfil($usuario);
    $cor = sprintf('hsl(%d 55%% 42%%)', crc32(strtolower($username)) % 360);
    ?>
    <span class="user-avatar <?= e($classes) ?><?= $foto ? ' has-photo' : '' ?>" style="--avatar: <?= e($cor) ?>" aria-hidden="true"><?php if ($foto): ?><img src="<?= e($foto) ?>" alt="" loading="lazy" decoding="async" /><?php else: ?><?= e($inicial) ?><?php endif; ?></span>
    <?php
}

/**
 * Valida e grava a foto enviada. Retorna o caminho relativo salvo.
 * A imagem já chega recortada e reduzida pelo navegador (editar-perfil.js);
 * aqui o servidor confere tipo, tamanho e dimensões antes de aceitar.
 */
function salvarFotoPerfil(array $arquivo, int $usuarioId): string
{
    $erro = (int) ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE);

    if ($erro === UPLOAD_ERR_INI_SIZE || $erro === UPLOAD_ERR_FORM_SIZE) {
        throw new InvalidArgumentException('A foto deve ter no máximo 3 MB.');
    }

    if ($erro !== UPLOAD_ERR_OK || !is_uploaded_file((string) $arquivo['tmp_name'])) {
        throw new InvalidArgumentException('Não foi possível receber a foto. Tente novamente.');
    }

    if ((int) $arquivo['size'] > PERFIL_FOTO_TAMANHO_MAXIMO) {
        throw new InvalidArgumentException('A foto deve ter no máximo 3 MB.');
    }

    // O tipo é descoberto pelo conteúdo do arquivo, não pelo nome enviado.
    $tipo = (new finfo(FILEINFO_MIME_TYPE))->file((string) $arquivo['tmp_name']);
    $dimensoes = @getimagesize((string) $arquivo['tmp_name']);

    if (!isset(PERFIL_FOTO_TIPOS[$tipo]) || $dimensoes === false) {
        throw new InvalidArgumentException('Envie uma imagem JPG, PNG ou WebP.');
    }

    [$largura, $altura] = $dimensoes;

    if ($largura < 32 || $altura < 32 || $largura > 5000 || $altura > 5000) {
        throw new InvalidArgumentException('A foto deve ter entre 32 e 5000 pixels de largura e altura.');
    }

    $pasta = __DIR__ . '/../' . PERFIL_FOTO_PASTA;

    if (!is_dir($pasta) && !mkdir($pasta, 0775, true) && !is_dir($pasta)) {
        throw new RuntimeException('Não foi possível criar a pasta de fotos.');
    }

    $nomeArquivo = sprintf('u%d-%s.%s', $usuarioId, bin2hex(random_bytes(8)), PERFIL_FOTO_TIPOS[$tipo]);

    if (!move_uploaded_file((string) $arquivo['tmp_name'], $pasta . '/' . $nomeArquivo)) {
        throw new RuntimeException('Não foi possível salvar a foto.');
    }

    return PERFIL_FOTO_PASTA . '/' . $nomeArquivo;
}

/** Apaga do disco uma foto antiga (somente dentro da pasta de avatares). */
function removerArquivoFotoPerfil(?string $caminho): void
{
    if ($caminho === null || fotoPerfil(['usuario_foto' => $caminho]) === null) {
        return;
    }

    $arquivo = __DIR__ . '/../' . $caminho;

    if (is_file($arquivo)) {
        @unlink($arquivo);
    }
}

/** Link clicável para o contato público, quando for Instagram, site ou e-mail. */
function linkContato(string $contato): ?string
{
    $contato = trim($contato);

    if (preg_match('/^@([A-Za-z0-9._]{1,30})$/', $contato, $m) === 1) {
        return 'https://instagram.com/' . $m[1];
    }

    if (preg_match('#^https?://[^\s<>"]+$#i', $contato) === 1) {
        return $contato;
    }

    if (filter_var($contato, FILTER_VALIDATE_EMAIL)) {
        return 'mailto:' . $contato;
    }

    return null;
}
