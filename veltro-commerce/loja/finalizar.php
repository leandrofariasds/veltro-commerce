<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

if (empty($_SESSION['cliente_id'])) {
    header('Location: ../cliente/login.php', true, 303);
    exit;
}

$csrfFinalizacao = csrfToken('csrf_finalizacao');
if (empty($_SESSION['protocolo_finalizacao'])) {
    $_SESSION['protocolo_finalizacao'] = bin2hex(random_bytes(24));
}

$erroFinalizacao = (string)($_SESSION['erro_finalizacao'] ?? '');
unset($_SESSION['erro_finalizacao']);

$stmt = $pdo->prepare(
    "SELECT id, nome, email, telefone, documento
     FROM clientes
     WHERE id = ? AND ativo = 1
     LIMIT 1"
);
$stmt->execute([(int)$_SESSION['cliente_id']]);
$cliente = $stmt->fetch();

if (!$cliente) {
    unset($_SESSION['cliente_id'], $_SESSION['cliente_nome'], $_SESSION['cliente_email']);
    header('Location: ../cliente/login.php', true, 303);
    exit;
}

$carrinho = $_SESSION['carrinho'] ?? [];
$produtos = [];
$subtotal = 0.0;
$estoqueOk = true;

if (!is_array($carrinho) || !$carrinho) {
    $carrinho = [];
    $estoqueOk = false;
} else {
    $ids = [];
    foreach ($carrinho as $id => $qtd) {
        $idValido = filter_var($id, FILTER_VALIDATE_INT);
        $qtdValida = filter_var($qtd, FILTER_VALIDATE_INT);
        if ($idValido === false || $idValido < 1 || $qtdValida === false || $qtdValida < 1 || $qtdValida > 100000) {
            $estoqueOk = false;
            continue;
        }
        $ids[] = (int)$idValido;
    }

    $ids = array_values(array_unique($ids));
    if ($ids) {
        $marcadores = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare(
            "SELECT id, nome, sku, preco_venda, estoque, estoque_reservado, ativo
             FROM produtos
             WHERE id IN ($marcadores)"
        );
        $stmt->execute($ids);

        foreach ($stmt->fetchAll() as $p) {
            $id = (int)$p['id'];
            $qtd = (int)$carrinho[$id];
            $disponivel = (float)$p['estoque'] - (float)$p['estoque_reservado'];
            if ((int)$p['ativo'] !== 1 || $disponivel < $qtd || (float)$p['preco_venda'] <= 0) {
                $estoqueOk = false;
            }
            $totalItem = (float)$p['preco_venda'] * $qtd;
            $subtotal += $totalItem;
            $produtos[] = [
                'nome' => $p['nome'],
                'sku' => $p['sku'],
                'quantidade' => $qtd,
                'preco' => $p['preco_venda'],
                'total' => $totalItem,
            ];
        }
    }

    if (count($produtos) !== count($carrinho) || $subtotal <= 0) {
        $estoqueOk = false;
    }
}

$appName = appConfig('name', 'Veltro Commerce');
$basePath = '../';
?>
<!doctype html>
<html lang="pt-br">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#1e3a5f">
  <title>Finalizar Pedido | <?= esc($appName) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="../assets/css/style.css?v=1" rel="stylesheet">
</head>
<body class="bg-light">

  <?php require __DIR__ . '/../includes/header.php'; ?>

  <main class="container py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
      <h1 class="h3 fw-bold mb-0"><i class="bi bi-bag-check me-2"></i>Finalizar Pedido</h1>
      <a href="carrinho.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Voltar ao carrinho</a>
    </div>

    <?php if ($erroFinalizacao): ?>
      <div class="alert alert-danger"><?= esc($erroFinalizacao) ?></div>
    <?php endif; ?>

    <?php if (!$produtos): ?>
      <div class="bg-white border rounded-4 p-5 text-center">
        <i class="bi bi-cart-x display-4 text-secondary"></i>
        <h2 class="h4 mt-3">Seu carrinho está vazio</h2>
        <p class="text-muted">Adicione produtos antes de finalizar o pedido.</p>
        <a href="produtos.php" class="btn btn-brand">Ir para o catálogo</a>
      </div>
    <?php else: ?>
      <div class="row g-4">
        <div class="col-lg-7">
          <div class="bg-white border rounded-4 p-4 mb-4">
            <h2 class="h5 fw-bold mb-3">Dados do cliente</h2>
            <div class="row g-2 small">
              <div class="col-md-6"><strong>Nome:</strong> <?= esc($cliente['nome']) ?></div>
              <div class="col-md-6"><strong>E-mail:</strong> <?= esc($cliente['email']) ?></div>
              <div class="col-md-6"><strong>Documento:</strong> <?= esc($cliente['documento']) ?></div>
              <div class="col-md-6"><strong>Telefone:</strong> <?= esc($cliente['telefone'] ?: 'Não informado') ?></div>
            </div>
          </div>

          <form action="processar-pedido.php" method="post" class="bg-white border rounded-4 p-4">
            <input type="hidden" name="csrf" value="<?= esc($csrfFinalizacao) ?>">
            <input type="hidden" name="protocolo" value="<?= esc((string)$_SESSION['protocolo_finalizacao']) ?>">

            <h2 class="h5 fw-bold mb-3">Modalidade de entrega e pagamento</h2>
            <div class="mb-3">
              <label class="form-label fw-bold">Entrega</label>
              <div class="form-check border rounded-3 p-3">
                <input class="form-check-input ms-0 me-2" type="radio" name="entrega" id="entrega-retirada" value="RETIRADA" checked>
                <label class="form-check-label fw-semibold" for="entrega-retirada">
                  Retirada na loja física
                  <span class="d-block small text-muted fw-normal">Os itens ficam reservados até a confirmação e retirada.</span>
                </label>
              </div>
            </div>

            <div class="mb-4">
              <label class="form-label fw-bold">Pagamento</label>
              <div class="form-check border rounded-3 p-3">
                <input class="form-check-input ms-0 me-2" type="radio" name="pagamento" id="pag-retirada" value="NA_RETIRADA" checked>
                <label class="form-check-label fw-semibold" for="pag-retirada">
                  Pagamento na retirada / atendimento
                  <span class="d-block small text-muted fw-normal">Nenhuma cobrança online é realizada nesta etapa demonstrativa.</span>
                </label>
              </div>
            </div>

            <?php if (!$estoqueOk): ?>
              <div class="alert alert-warning">Algum item do carrinho está indisponível ou sem estoque suficiente. Revise seu carrinho.</div>
              <a href="carrinho.php" class="btn btn-outline-primary w-100">Revisar carrinho</a>
            <?php else: ?>
              <button type="submit" class="btn btn-brand w-100 py-2 fs-6">
                <i class="bi bi-check2-circle me-1"></i> Confirmar pedido e reservar itens
              </button>
            <?php endif; ?>
          </form>
        </div>

        <div class="col-lg-5">
          <div class="bg-white border rounded-4 p-4">
            <h2 class="h5 fw-bold mb-3">Itens do pedido</h2>
            <div class="vstack gap-2 mb-3">
              <?php foreach ($produtos as $p): ?>
                <div class="d-flex justify-content-between align-items-start border-bottom pb-2">
                  <div>
                    <div class="fw-semibold"><?= esc($p['nome']) ?></div>
                    <small class="text-muted"><?= (int)$p['quantidade'] ?> x <?= dinheiro($p['preco']) ?> (SKU: <?= esc($p['sku']) ?>)</small>
                  </div>
                  <strong><?= dinheiro($p['total']) ?></strong>
                </div>
              <?php endforeach; ?>
            </div>
            <div class="d-flex justify-content-between fs-5 fw-bold">
              <span>Total</span>
              <span><?= dinheiro($subtotal) ?></span>
            </div>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </main>

  <?php require __DIR__ . '/../includes/footer.php'; ?>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
