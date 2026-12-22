<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

if (!isset($_SESSION['carrinho']) || !is_array($_SESSION['carrinho'])) {
    $_SESSION['carrinho'] = [];
}

$csrfCarrinho = csrfToken('csrf_carrinho');
$erro = '';
$aviso = (string)($_SESSION['aviso_carrinho'] ?? '');
unset($_SESSION['aviso_carrinho']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!verificarCsrf('csrf_carrinho')) {
            throw new Exception('Sessão inválida. Atualize a página.');
        }

        $acao = (string)($_POST['acao'] ?? '');

        if ($acao === 'limpar') {
            $_SESSION['carrinho'] = [];
            $_SESSION['aviso_carrinho'] = 'Carrinho esvaziado.';
        } elseif (in_array($acao, ['adicionar', 'atualizar', 'remover'], true)) {
            $id = filter_var($_POST['produto_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$id || $id < 1) {
                throw new Exception('Produto inválido.');
            }

            if ($acao === 'remover') {
                unset($_SESSION['carrinho'][$id]);
                $_SESSION['aviso_carrinho'] = 'Produto removido.';
            } else {
                $qtd = filter_var($_POST['quantidade'] ?? null, FILTER_VALIDATE_INT);
                if ($qtd === false || $qtd < 1 || $qtd > 100000) {
                    throw new Exception('Informe uma quantidade inteira válida.');
                }

                $stmt = $pdo->prepare(
                    "SELECT id, nome, estoque, estoque_reservado, ativo
                     FROM produtos
                     WHERE id = ?"
                );
                $stmt->execute([$id]);
                $produto = $stmt->fetch();

                if (!$produto || !(int)$produto['ativo']) {
                    throw new Exception('Produto indisponível.');
                }

                $disponivel = max(0, (int)floor((float)$produto['estoque'] - (float)$produto['estoque_reservado']));
                $atual = (int)($_SESSION['carrinho'][$id] ?? 0);
                $nova = $acao === 'adicionar' ? $atual + $qtd : $qtd;

                if ($nova > 100000 || $nova > $disponivel) {
                    throw new Exception('Quantidade indisponível para ' . $produto['nome'] . '. Disponível: ' . $disponivel);
                }

                $_SESSION['carrinho'][$id] = $nova;
                $_SESSION['aviso_carrinho'] = 'Carrinho atualizado!';
            }
        } else {
            throw new Exception('Operação inválida.');
        }

        header('Location: carrinho.php', true, 303);
        exit;
    } catch (Throwable $e) {
        if ($e instanceof PDOException) {
            error_log($e->getMessage());
            $erro = 'Não foi possível atualizar o carrinho.';
        } else {
            $erro = $e->getMessage();
        }
    }
}

$itens = [];
$totalCentavos = 0;

if ($_SESSION['carrinho']) {
    $ids = array_values(array_unique(array_map('intval', array_keys($_SESSION['carrinho']))));
    $ids = array_filter($ids, fn($v) => $v > 0);

    if ($ids) {
        $marcadores = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare(
            "SELECT id, nome, sku, preco_venda, estoque, estoque_reservado, imagem, ativo
             FROM produtos
             WHERE id IN ($marcadores)"
        );
        $stmt->execute($ids);

        foreach ($stmt->fetchAll() as $p) {
            $id = (int)$p['id'];
            $qtd = (int)($_SESSION['carrinho'][$id] ?? 0);
            if ($qtd < 1 || (int)$p['ativo'] !== 1) {
                unset($_SESSION['carrinho'][$id]);
                continue;
            }
            $disponivel = max(0, (int)floor((float)$p['estoque'] - (float)$p['estoque_reservado']));
            $precoCentavos = (int)round((float)$p['preco_venda'] * 100);
            $subtotalCentavos = $precoCentavos * $qtd;
            $totalCentavos += $subtotalCentavos;

            $itens[] = [
                'id' => $id,
                'nome' => $p['nome'],
                'sku' => $p['sku'],
                'imagem' => imagemProduto($p['imagem'] ?? null, '../'),
                'preco_centavos' => $precoCentavos,
                'quantidade' => $qtd,
                'disponivel' => $disponivel,
                'subtotal_centavos' => $subtotalCentavos,
            ];
        }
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
  <title>Meu Carrinho | <?= esc($appName) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="../assets/css/style.css?v=1" rel="stylesheet">
</head>
<body class="bg-light">

  <?php require __DIR__ . '/../includes/header.php'; ?>

  <nav class="department-nav navbar navbar-expand-lg">
    <div class="container">
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuCarrinho">
        <i class="bi bi-list"></i> Menu
      </button>
      <div class="collapse navbar-collapse" id="menuCarrinho">
        <ul class="navbar-nav w-100">
          <li class="nav-item"><a class="nav-link" href="../index.php">Início</a></li>
          <li class="nav-item"><a class="nav-link" href="produtos.php">Todos os produtos</a></li>
          <li class="nav-item"><a class="nav-link active" href="carrinho.php">Meu carrinho</a></li>
        </ul>
      </div>
    </div>
  </nav>

  <main class="container py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
      <h1 class="h3 fw-bold mb-0"><i class="bi bi-bag me-2"></i>Meu Carrinho</h1>
      <?php if ($itens): ?>
        <form method="post" class="m-0">
          <input type="hidden" name="csrf" value="<?= esc($csrfCarrinho) ?>">
          <input type="hidden" name="acao" value="limpar">
          <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash me-1"></i> Esvaziar carrinho</button>
        </form>
      <?php endif; ?>
    </div>

    <?php if ($aviso): ?>
      <div class="alert alert-success"><?= esc($aviso) ?></div>
    <?php endif; ?>
    <?php if ($erro): ?>
      <div class="alert alert-danger"><?= esc($erro) ?></div>
    <?php endif; ?>

    <?php if (!$itens): ?>
      <div class="bg-white border rounded-4 p-5 text-center">
        <i class="bi bi-bag-x display-3 text-secondary"></i>
        <h2 class="h4 mt-3">Seu carrinho está vazio</h2>
        <p class="text-muted">Adicione produtos do catálogo para continuar.</p>
        <a href="produtos.php" class="btn btn-brand px-4">Explorar catálogo</a>
      </div>
    <?php else: ?>
      <div class="row g-4">
        <div class="col-lg-8">
          <div class="bg-white border rounded-4 p-3 vstack gap-3">
            <?php foreach ($itens as $item): ?>
              <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 border-bottom pb-3">
                <div class="d-flex align-items-center gap-3">
                  <div style="width:70px;height:70px;background:#f8fafc;border-radius:10px;display:flex;align-items:center;justify-content:center;padding:6px;">
                    <?php if ($item['imagem']): ?>
                      <img src="<?= esc($item['imagem']) ?>" alt="<?= esc($item['nome']) ?>" style="max-width:100%;max-height:100%;object-fit:contain;">
                    <?php else: ?>
                      <i class="bi bi-box-seam fs-3 text-secondary"></i>
                    <?php endif; ?>
                  </div>
                  <div>
                    <a href="produto.php?id=<?= $item['id'] ?>" class="fw-bold text-decoration-none text-dark"><?= esc($item['nome']) ?></a>
                    <div class="small text-muted">SKU: <?= esc($item['sku']) ?> • Unitário: <?= dinheiroCentavos($item['preco_centavos']) ?></div>
                    <div class="small text-muted">Disponível: <?= $item['disponivel'] ?></div>
                  </div>
                </div>

                <div class="d-flex align-items-center gap-2">
                  <form method="post" class="d-flex align-items-center gap-2 m-0">
                    <input type="hidden" name="csrf" value="<?= esc($csrfCarrinho) ?>">
                    <input type="hidden" name="acao" value="atualizar">
                    <input type="hidden" name="produto_id" value="<?= $item['id'] ?>">
                    <input type="number" name="quantidade" class="form-control form-control-sm" style="width:80px" min="1" max="<?= max(1, $item['disponivel']) ?>" value="<?= $item['quantidade'] ?>" required>
                    <button type="submit" class="btn btn-outline-primary btn-sm">Atualizar</button>
                  </form>

                  <form method="post" class="m-0">
                    <input type="hidden" name="csrf" value="<?= esc($csrfCarrinho) ?>">
                    <input type="hidden" name="acao" value="remover">
                    <input type="hidden" name="produto_id" value="<?= $item['id'] ?>">
                    <button type="submit" class="btn btn-outline-danger btn-sm" aria-label="Remover"><i class="bi bi-x-lg"></i></button>
                  </form>
                </div>

                <div class="fw-bold text-primary">
                  <?= dinheiroCentavos($item['subtotal_centavos']) ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="col-lg-4">
          <div class="bg-white border rounded-4 p-4">
            <h2 class="h5 fw-bold mb-3">Resumo do pedido</h2>
            <div class="d-flex justify-content-between mb-2">
              <span class="text-muted">Subtotal</span>
              <strong><?= dinheiroCentavos($totalCentavos) ?></strong>
            </div>
            <div class="d-flex justify-content-between mb-3">
              <span class="text-muted">Entrega</span>
              <span class="badge text-bg-light">Retirada na loja</span>
            </div>
            <hr>
            <div class="d-flex justify-content-between fs-5 fw-bold mb-4">
              <span>Total</span>
              <span><?= dinheiroCentavos($totalCentavos) ?></span>
            </div>
            <div class="d-grid gap-2">
              <a href="finalizar.php" class="btn btn-brand py-2">Finalizar pedido <i class="bi bi-arrow-right ms-1"></i></a>
              <a href="produtos.php" class="btn btn-outline-secondary">Continuar comprando</a>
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
