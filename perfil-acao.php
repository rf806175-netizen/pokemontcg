<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/ficharios.php';
require_once __DIR__ . '/includes/perfil.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método não permitido.');
}

$usuarioId = exigeLogin();
$pdo = db();

function voltarParaPerfil(): never
{
    header('Location: editar-perfil.php', true, 303);
    exit;
}

// Envio maior que post_max_size chega sem nenhum campo, nem o token.
if ($_POST === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    defineMensagem('erro', 'A foto é grande demais. Envie uma imagem de até 3 MB.');
    voltarParaPerfil();
}

if (!csrfValido($_POST['csrf_token'] ?? null)) {
    defineMensagem('erro', 'A sessão expirou. Atualize a página e tente novamente.');
    voltarParaPerfil();
}

$statement = $pdo->prepare('SELECT usuario_foto FROM usuario WHERE usuario_id = :id LIMIT 1');
$statement->execute([':id' => $usuarioId]);
$fotoAtual = $statement->fetchColumn();
$fotoAtual = is_string($fotoAtual) ? $fotoAtual : null;

$action = (string) ($_POST['action'] ?? '');
$novaFoto = null;

try {
    if ($action === 'remove_photo') {
        $pdo->prepare('UPDATE usuario SET usuario_foto = NULL WHERE usuario_id = :id')->execute([':id' => $usuarioId]);
        removerArquivoFotoPerfil($fotoAtual);
        defineMensagem('sucesso', 'Foto removida.');
        voltarParaPerfil();
    }

    if ($action !== 'update') {
        throw new InvalidArgumentException('Ação inválida.');
    }

    $texto = static fn (string $campo): string => trim(str_replace("\r\n", "\n", (string) ($_POST[$campo] ?? '')));
    $tamanho = static fn (string $valor): int => mb_strlen($valor, 'UTF-8');

    $primnome = $texto('usuario_primnome');
    $sobrenome = $texto('usuario_sobrenome');
    $cidade = $texto('usuario_cidade');
    $bio = $texto('usuario_bio');
    $contato = $texto('usuario_contato');
    $telefone = preg_replace('/\D/', '', (string) ($_POST['usuario_telefone'] ?? '')) ?? '';
    $cor = corEnviadaFichario($_POST, 'usuario_cor');

    if ($tamanho($primnome) < 2 || $tamanho($primnome) > 45) {
        throw new InvalidArgumentException('Informe o primeiro nome com entre 2 e 45 caracteres.');
    }

    if ($tamanho($sobrenome) < 2 || $tamanho($sobrenome) > 90) {
        throw new InvalidArgumentException('Informe o sobrenome com entre 2 e 90 caracteres.');
    }

    if ($tamanho($cidade) > 80) {
        throw new InvalidArgumentException('A cidade deve ter até 80 caracteres.');
    }

    if ($tamanho($bio) > 300) {
        throw new InvalidArgumentException('A descrição deve ter até 300 caracteres.');
    }

    if ($tamanho($contato) > 100) {
        throw new InvalidArgumentException('O contato deve ter até 100 caracteres.');
    }

    if ($telefone !== '' && preg_match('/^\d{10,11}$/', $telefone) !== 1) {
        throw new InvalidArgumentException('O telefone deve ter DDD e 10 ou 11 números.');
    }

    if ($cor === null) {
        throw new InvalidArgumentException('Escolha uma cor válida para o perfil.');
    }

    $arquivo = $_FILES['usuario_foto'] ?? null;

    if (is_array($arquivo) && (int) ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $novaFoto = salvarFotoPerfil($arquivo, $usuarioId);
    }

    $pdo->prepare(
        'UPDATE usuario
         SET usuario_primnome = :primnome, usuario_sobrenome = :sobrenome, usuario_cidade = :cidade,
             usuario_bio = :bio, usuario_contato = :contato, usuario_telefone = :telefone,
             usuario_cor = :cor, usuario_foto = :foto
         WHERE usuario_id = :id'
    )->execute([
        ':primnome' => $primnome,
        ':sobrenome' => $sobrenome,
        ':cidade' => $cidade !== '' ? $cidade : null,
        ':bio' => $bio !== '' ? $bio : null,
        ':contato' => $contato !== '' ? $contato : null,
        ':telefone' => $telefone !== '' ? $telefone : null,
        ':cor' => $cor,
        ':foto' => $novaFoto ?? $fotoAtual,
        ':id' => $usuarioId,
    ]);

    if ($novaFoto !== null) {
        removerArquivoFotoPerfil($fotoAtual);
    }

    $_SESSION['usuario_nome'] = $primnome . ' ' . $sobrenome;
    defineMensagem('sucesso', 'Perfil atualizado.');
    voltarParaPerfil();
} catch (InvalidArgumentException $exception) {
    defineMensagem('erro', $exception->getMessage());
} catch (Throwable $exception) {
    error_log('Erro ao salvar o perfil: ' . $exception->getMessage());
    defineMensagem('erro', 'Não foi possível salvar o perfil. Tente novamente.');
}

// Algo falhou: não deixa a foto nova órfã no disco e devolve o que foi digitado.
if ($novaFoto !== null) {
    removerArquivoFotoPerfil($novaFoto);
}

if ($action === 'update') {
    $_SESSION['perfil_form'] = [];

    foreach (['usuario_primnome', 'usuario_sobrenome', 'usuario_cidade', 'usuario_bio', 'usuario_contato', 'usuario_telefone'] as $campo) {
        $_SESSION['perfil_form'][$campo] = mb_substr((string) ($_POST[$campo] ?? ''), 0, 300, 'UTF-8');
    }
}

voltarParaPerfil();
