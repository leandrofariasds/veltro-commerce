<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

if (empty($_SESSION['cliente_id'])) {
    header('Location: ../cliente/login.php', true, 303);
    exit;
}

$pedidoId = (int)($_SESSION['ultimo_pedido_online'] ?? 0);
if ($pedidoId < 1) {
    header('Location: ../cliente/minha-conta.php', true, 303);
    exit;
}

$stmt = $pdo->prepare(
    "SELECT id, nome_cliente, total, situacao, criado_em
     FROM pedidos_online
     WHERE id = ? AND cliente_id = ?
     LIMIT 1"
);
$stmt->execute([$pedidoId, (int)$_SESSION['cliente_id']]);
$pedido = $stmt->fetch();

if (!$pedido) {
    header('Location: ../cliente/minha-conta.php', true, 303);
    exit;
}

unset($_SESSION['ultimo_pedido_online']);
$appName = appConfig('name', 'Veltro Commerce');
?>
<!doctype html>
<html lang="pt-br">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Pedido Recebido | <?= esc($appName) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="../assets/css/style.css?v=1" rel="stylesheet">
  <style>
    body { background: #f8fafc; }
    .confirmacao-topo { background: var(--brand-primary); padding: 20px 0; color: #fff; }
    .confirmacao-topo a { color: #fff; text-decoration: none; font-size: 22px; font-weight: 900; }
    .confirmacao-card { background: #fff; max-width: 650px; margin: 50px auto; border-radius: 16px; padding: 36px; text-align: center; border: 1px solid #e2e8f0; box-shadow: 0 8px 24px rgba(15, 39, 68, 0.06); }
    .confirmacao-icon { color: #16a34a; font-size: 62px; }
    .numero-pedido { color: var(--brand-primary); font-size: 30px; font-weight: 900; }
  </style>
</head>
<body>
<header class="confirmacao-topo">
  <div class="container">
    <a href="../index.php"><?= esc($appName) ?></a>
  </div>
</header>

<main class="container">
  <div class="confirmacao-card">
    <i class="bi bi-check-circle-fill confirmacao-icon"></i>
    <h1 class="h2 fw-bold mt-3">Pedido recebido com sucesso!</h1>
    <p class="text-muted mt-2"><?= esc($pedido['nome_cliente']) ?>, recebemos seu pedido para retirada na loja.</p>

    <div class="numero-pedido my-3">#<?= (int)$pedido['id'] ?></div>
    <p class="mb-1 text-muted">Total do pedido</p>
    <h2 class="fw-bold"><?= dinheiro($pedido['total']) ?></h2>

    <div class="alert alert-warning text-start mt-4">
      <strong><i class="bi bi-clock-history me-1"></i> Aguardando pagamento</strong>
      <p class="mb-0 mt-2">Os produtos foram reservados no estoque. Aguarde a confirmação da equipe da loja antes de comparecer para retirada. Nenhum pagamento foi processado online.</p>
    </div>

    <div class="d-flex flex-wrap justify-content-center gap-2 mt-4">
      <a href="../cliente/minha-conta.php" class="btn btn-brand px-4"><i class="bi bi-person me-1"></i> Minha conta</a>
      <a href="produtos.php" class="btn btn-outline-primary px-4">Continuar comprando</a>
    </div>

    <p class="small text-muted mt-4 mb-0">Comprovante de solicitação sem valor fiscal.</p>
  </div>
</main>
</body>
</html>
