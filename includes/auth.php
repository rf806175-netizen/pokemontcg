<?php

declare(strict_types=1);

// O XAMPP vem configurado com o fuso de Berlim; o site usa o horário de Brasília.
date_default_timezone_set('America/Sao_Paulo');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $config = require __DIR__ . '/../config/database.php';
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $config['host'],
        $config['port'],
        $config['database']
    );

    $pdo = new PDO($dsn, (string) $config['username'], (string) $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    // Datas do MySQL no mesmo fuso do PHP (Brasília, sem horário de verão).
    $pdo->exec("SET time_zone = '-03:00'");

    return $pdo;
}

function usuarioLogadoId(): ?int
{
    return isset($_SESSION['usuario_id']) ? (int) $_SESSION['usuario_id'] : null;
}

function exigeLogin(): int
{
    $usuarioId = usuarioLogadoId();

    if ($usuarioId === null || $usuarioId < 1) {
        header('Location: login.php');
        exit;
    }

    return $usuarioId;
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION['csrf_token'];
}

function csrfValido(?string $token): bool
{
    return is_string($token)
        && $token !== ''
        && hash_equals(csrfToken(), $token);
}

function defineMensagem(string $tipo, string $mensagem): void
{
    $_SESSION['fichario_flash'] = [
        'tipo' => $tipo,
        'mensagem' => $mensagem,
    ];
}

function consomeMensagem(): ?array
{
    $flash = $_SESSION['fichario_flash'] ?? null;
    unset($_SESSION['fichario_flash']);

    return is_array($flash) ? $flash : null;
}
