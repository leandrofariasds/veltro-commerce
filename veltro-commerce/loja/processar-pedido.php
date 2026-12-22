<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: carrinho.php', true, 303);
    exit;
}

if (empty($_SESSION['cliente_id'])) {
    header('Location: ../cliente/login.php', true, 303);
    exit;
}

function voltarComErro(string $mensagem): void
{
    $_SESSION['erro_finalizacao'] = $mensagem;
    header('Location: finalizar.php', true, 303);
    exit;
}

function paraCentavos($valor): int
{
    return (int)round((float)$valor * 100);
}

try {
    if (!verificarCsrf('csrf_finalizacao')) {
        throw new Exception('Sessão expirada. Atualize a página.');
    }

    $protocolo = (string)($_POST['protocolo'] ?? '');
    if (empty($_SESSION['protocolo_finalizacao']) || !hash_equals($_SESSION['protocolo_finalizacao'], $protocolo)) {
        throw new Exception('Solicitação inválida ou já processada.');
    }

    $entrega = (string)($_POST['entrega'] ?? '');
    $pagamento = (string)($_POST['pagamento'] ?? '');

    if ($entrega !== 'RETIRADA' || $pagamento !== 'NA_RETIRADA') {
        throw new Exception('Modalidade de compra inválida.');
    }

    $stmt = $pdo->prepare(
        "SELECT id, tipo_pessoa, nome, documento, email, telefone
         FROM clientes
         WHERE id = ? AND ativo = 1"
    );
    $stmt->execute([(int)$_SESSION['cliente_id']]);
    $cliente = $stmt->fetch();

    if (!$cliente) {
        throw new Exception('Cliente não encontrado ou inativo.');
    }

    $carrinho = $_SESSION['carrinho'] ?? [];
    if (!is_array($carrinho) || !$carrinho || count($carrinho) > 100) {
        throw new Exception('Carrinho vazio ou inválido.');
    }

    $quantidades = [];
    foreach ($carrinho as $id => $quantidade) {
        $produtoId = filter_var($id, FILTER_VALIDATE_INT);
        $qtd = filter_var($quantidade, FILTER_VALIDATE_INT);
        if ($produtoId === false || $produtoId < 1 || $qtd === false || $qtd < 1 || $qtd > 100000) {
            throw new Exception('Existe uma quantidade inválida.');
        }
        $quantidades[$produtoId] = $qtd;
    }

    ksort($quantidades, SORT_NUMERIC);
    $pdo->beginTransaction();

    $lock = dbLock($pdo);
    $buscarProduto = $pdo->prepare(
        "SELECT id, sku, nome, preco_venda, estoque, estoque_reservado, ativo
         FROM produtos
         WHERE id = ?$lock"
    );

    $itens = [];
    $totalCentavos = 0;

    foreach ($quantidades as $produtoId => $qtd) {
        $buscarProduto->execute([$produtoId]);
        $produto = $buscarProduto->fetch();

        if (!$produto || (int)$produto['ativo'] !== 1) {
            throw new Exception('Um produto não está mais disponível.');
        }

        $disponivel = (float)$produto['estoque'] - (float)$produto['estoque_reservado'];
        if ($disponivel < $qtd) {
            throw new Exception('Estoque insuficiente para: ' . $produto['nome']);
        }

        $precoCentavos = paraCentavos($produto['preco_venda']);
        if ($precoCentavos <= 0) {
            throw new Exception('Preço inválido para: ' . $produto['nome']);
        }

        $valorItem = $precoCentavos * $qtd;
        $totalCentavos += $valorItem;

        if ($totalCentavos > 999999999999) {
            throw new Exception('Valor do pedido excede o limite.');
        }

        $itens[] = [
            'produto' => $produto,
            'quantidade' => $qtd,
            'preco' => $precoCentavos,
            'total' => $valorItem,
        ];
    }

    if ($totalCentavos <= 0) {
        throw new Exception('O pedido precisa ter valor positivo.');
    }

    $valorTotal = number_format($totalCentavos / 100, 2, '.', '');

    $inserirPedido = $pdo->prepare(
        "INSERT INTO pedidos_online (
            protocolo, cliente_id, nome_cliente, tipo_pessoa, documento,
            email, telefone, modalidade_entrega, modalidade_pagamento,
            situacao, subtotal, frete, total
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?, 'RETIRADA', 'NA_RETIRADA',
            'AGUARDANDO_PAGAMENTO', ?, 0, ?
        )"
    );

    $inserirPedido->execute([
        $protocolo,
        (int)$cliente['id'],
        $cliente['nome'],
        $cliente['tipo_pessoa'],
        $cliente['documento'],
        $cliente['email'],
        $cliente['telefone'] ?? '',
        $valorTotal,
        $valorTotal,
    ]);

    $pedidoId = (int)$pdo->lastInsertId();

    $inserirItem = $pdo->prepare(
        "INSERT INTO pedido_online_itens (
            pedido_id, produto_id, sku, nome_produto, quantidade, preco_unitario, subtotal
        ) VALUES (?, ?, ?, ?, ?, ?, ?)"
    );

    $reservarEstoque = $pdo->prepare(
        "UPDATE produtos
         SET estoque_reservado = estoque_reservado + ?
         WHERE id = ?
           AND ativo = 1
           AND estoque - estoque_reservado >= ?"
    );

    foreach ($itens as $item) {
        $produto = $item['produto'];
        $qtd = $item['quantidade'];

        $inserirItem->execute([
            $pedidoId,
            (int)$produto['id'],
            $produto['sku'] ?: '',
            $produto['nome'],
            $qtd,
            number_format($item['preco'] / 100, 2, '.', ''),
            number_format($item['total'] / 100, 2, '.', ''),
        ]);

        $reservarEstoque->execute([$qtd, (int)$produto['id'], $qtd]);
        if ($reservarEstoque->rowCount() !== 1) {
            throw new Exception('Falha ao reservar o produto: ' . $produto['nome']);
        }
    }

    $pdo->commit();

    $_SESSION['carrinho'] = [];
    $_SESSION['ultimo_pedido_online'] = $pedidoId;
    unset($_SESSION['csrf_finalizacao'], $_SESSION['protocolo_finalizacao']);

    header('Location: pedido-confirmado.php', true, 303);
    exit;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    if ($e instanceof PDOException) {
        error_log($e->getMessage());
        voltarComErro('Não foi possível registrar o pedido. Tente novamente.');
    }

    voltarComErro($e->getMessage());
}
