<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

if (empty($_SESSION['admin_id'])) {
    header('Location: ../admin/index.php', true, 303);
    exit;
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit('Número de venda inválido.');
}

$consulta = $pdo->prepare(
    "SELECT v.*, a.nome AS operador
     FROM vendas v
     JOIN administradores a ON a.id = v.administrador_id
     WHERE v.id = ? AND v.origem = 'BALCAO'"
);
$consulta->execute([$id]);
$venda = $consulta->fetch();

if (!$venda) {
    http_response_code(404);
    exit('Venda não encontrada.');
}

$consultaItens = $pdo->prepare("SELECT * FROM venda_itens WHERE venda_id = ? ORDER BY id");
$consultaItens->execute([$id]);
$itens = $consultaItens->fetchAll();

$pagamentos = [
    'DINHEIRO' => 'Dinheiro',
    'PIX'      => 'Pix',
    'CARTAO'   => 'Cartão',
    'OUTRO'    => 'Outro',
];

$appName = appConfig('name', 'Veltro Commerce');
$appTagline = appConfig('tagline', 'Ferramentas, Materiais & Equipamentos');
$storePhone = appConfig('store_phone', '(00) 90000-0000');
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Cupom não fiscal #<?= (int)$id ?> | <?= esc($appName) ?></title>
  <style>
    * { box-sizing: border-box; }
    body { margin: 0; background: #e2e8f0; font-family: Arial, sans-serif; color: #111; }
    .cupom { width: 80mm; max-width: 100%; background: #fff; margin: 25px auto; padding: 5mm; box-shadow: 0 3px 20px rgba(0,0,0,0.12); font-size: 11px; }
    .centro { text-align: center; }
    .titulo { font-weight: 900; font-size: 18px; }
    .nao-fiscal { font-weight: bold; font-size: 12px; border: 1px solid #111; padding: 7px 4px; margin: 12px 0; }
    .linha { border-top: 1px dashed #555; margin: 12px 0; }
    .item { margin: 10px 0; }
    .item-nome { font-weight: bold; word-break: break-word; }
    .item-valores, .total { display: flex; justify-content: space-between; gap: 8px; }
    .total { font-size: 16px; font-weight: bold; }
    .acoes { text-align: center; margin: 20px; }
    .acoes button, .acoes a { display: inline-block; background: #1e3a5f; color: #fff; padding: 10px 16px; border: none; border-radius: 6px; font-weight: bold; text-decoration: none; cursor: pointer; }
    @media print {
      @page { size: 80mm auto; margin: 0; }
      body { background: #fff; }
      .cupom { width: 80mm; box-shadow: none; margin: 0; padding: 4mm; }
      .acoes { display: none; }
    }
  </style>
</head>
<body>

<div class="acoes">
  <button onclick="window.print()">Imprimir comprovante</button>
  <a href="index.php">Voltar ao balcão</a>
</div>

<div class="cupom">
  <div class="centro">
    <div class="titulo"><?= esc(mb_strtoupper($appName)) ?></div>
    <div><?= esc($appTagline) ?></div>
    <div>Atendimento: <?= esc($storePhone) ?></div>
  </div>

  <div class="nao-fiscal centro">
    COMPROVANTE NÃO FISCAL<br>NÃO É DOCUMENTO FISCAL
  </div>

  <div><strong>Pedido:</strong> #<?= (int)$venda['id'] ?></div>
  <div><strong>Data:</strong> <?= esc(dataBr($venda['criada_em'])) ?></div>
  <div><strong>Operador:</strong> <?= esc($venda['operador']) ?></div>

  <div class="linha"></div>
  <strong>DESCRIÇÃO DOS PRODUTOS</strong>

  <?php foreach ($itens as $item): ?>
    <div class="item">
      <div class="item-nome"><?= esc($item['descricao']) ?></div>
      <small>Cód.: <?= esc($item['sku']) ?></small>
      <div class="item-valores">
        <span><?= esc(number_format((float)$item['quantidade'], 0, ',', '.')) ?> x <?= dinheiro($item['preco_unitario']) ?></span>
        <strong><?= dinheiro($item['total']) ?></strong>
      </div>
    </div>
  <?php endforeach; ?>

  <div class="linha"></div>
  <div class="total">
    <span>TOTAL</span>
    <span><?= dinheiro($venda['total']) ?></span>
  </div>
  <div class="linha"></div>

  <div><strong>Pagamento informado:</strong> <?= esc($pagamentos[$venda['forma_pagamento']] ?? $venda['forma_pagamento']) ?></div>
  <div class="linha"></div>

  <div class="centro">
    Obrigado pela preferência!<br><br>
    <?= esc(mb_strtoupper($appName)) ?><br>
    Documento de controle interno.<br>
    Não substitui nota fiscal ou NFC-e.
  </div>
</div>

</body>
</html>
