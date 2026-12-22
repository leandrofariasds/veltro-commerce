<?php

declare(strict_types=1);

/**
 * Shared application helpers for Veltro Commerce.
 */

function appConfig(?string $chave = null, $padrao = null)
{
    static $config = null;
    if ($config === null) {
        $config = require dirname(__DIR__) . '/config/app.php';
    }
    if ($chave === null) {
        return $config;
    }
    return $config[$chave] ?? $padrao;
}

function esc($valor): string
{
    return htmlspecialchars((string)($valor ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function h($valor): string
{
    return esc($valor);
}

function dinheiro($valor): string
{
    return 'R$ ' . number_format((float)$valor, 2, ',', '.');
}

function dinheiroCentavos(int $centavos): string
{
    return 'R$ ' . number_format($centavos / 100, 2, ',', '.');
}

function qtdBr($valor): string
{
    return number_format((float)$valor, 3, ',', '.');
}

function dataBr(?string $valor): string
{
    if (!$valor) {
        return '-';
    }
    $ts = strtotime($valor);
    return $ts ? date('d/m/Y H:i', $ts) : '-';
}

function imagemProduto($caminho, string $prefix = ''): ?string
{
    if (!$caminho) {
        return null;
    }
    $arquivo = basename(str_replace('\\', '/', trim((string)$caminho)));
    if (!preg_match('/^[a-zA-Z0-9][a-zA-Z0-9._-]*\.(jpg|jpeg|png|webp|svg)$/i', $arquivo)) {
        return null;
    }
    $local = dirname(__DIR__) . '/assets/img/produtos/' . $arquivo;
    if (!is_file($local)) {
        return null;
    }
    return $prefix . 'assets/img/produtos/' . rawurlencode($arquivo);
}

function csrfToken(string $chave = 'csrf'): string
{
    if (empty($_SESSION[$chave])) {
        $_SESSION[$chave] = bin2hex(random_bytes(32));
    }
    return (string)$_SESSION[$chave];
}

function verificarCsrf(string $chave = 'csrf', ?string $recebido = null): bool
{
    $token = $recebido ?? (string)($_POST['csrf'] ?? '');
    return !empty($_SESSION[$chave]) && hash_equals((string)$_SESSION[$chave], $token);
}

function whatsappUrl(?string $mensagem = null): ?string
{
    $numero = (string)appConfig('whatsapp_number', '');
    if ($numero === '') {
        return null;
    }
    $url = 'https://wa.me/' . $numero;
    if ($mensagem !== null && $mensagem !== '') {
        $url .= '?text=' . rawurlencode($mensagem);
    }
    return $url;
}

function contarItensCarrinho(): int
{
    $carrinho = $_SESSION['carrinho'] ?? [];
    if (!is_array($carrinho)) {
        return 0;
    }
    $total = 0;
    foreach ($carrinho as $qtd) {
        $total += max(0, (int)$qtd);
    }
    return $total;
}

function dbLock(PDO $pdo): string
{
    return $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite' ? '' : ' FOR UPDATE';
}

function dbNextDayExpr(PDO $pdo): string
{
    return $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite'
        ? "datetime(?, '+1 day')"
        : 'DATE_ADD(?, INTERVAL 1 DAY)';
}
