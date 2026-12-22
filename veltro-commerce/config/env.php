<?php

declare(strict_types=1);

/**
 * Lightweight zero-dependency .env file loader.
 */
function carregarEnv(string $caminho): void
{
    if (!is_file($caminho)) {
        return;
    }

    $linhas = @file($caminho, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($linhas === false) {
        return;
    }

    foreach ($linhas as $linha) {
        $linha = trim($linha);
        if ($linha === '' || str_starts_with($linha, '#')) {
            continue;
        }

        $pos = strpos($linha, '=');
        if ($pos === false) {
            continue;
        }

        $chave = trim(substr($linha, 0, $pos));
        $valor = trim(substr($linha, $pos + 1));

        if ($chave === '') {
            continue;
        }

        if (
            (str_starts_with($valor, '"') && str_ends_with($valor, '"')) ||
            (str_starts_with($valor, "'") && str_ends_with($valor, "'"))
        ) {
            $valor = substr($valor, 1, -1);
        }

        if (getenv($chave) === false) {
            putenv("$chave=$valor");
            $_ENV[$chave] = $valor;
            $_SERVER[$chave] = $valor;
        }
    }
}

function env(string $chave, string $padrao = ''): string
{
    $valor = getenv($chave);
    if ($valor === false) {
        return $_ENV[$chave] ?? $padrao;
    }
    return (string)$valor;
}

carregarEnv(dirname(__DIR__) . '/.env');
