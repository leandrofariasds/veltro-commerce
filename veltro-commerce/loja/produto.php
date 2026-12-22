<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

$csrfCarrinho = csrfToken('csrf_carrinho');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(404);
    $produto = false;
} else {
    $stmt = $pdo->prepare(
        'SELECT p.*, c.nome AS categoria
         FROM produtos p
         LEFT JOIN categorias c ON c.id = p.categoria_id
         WHERE p.id = ? AND p.ativo = 1
         LIMIT 1'
    );
    $stmt->execute([$id]);
    $produto = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$produto) {
        http_response_code(404);
    }
}

$especificacoes = [];
if ($produto) {
    $stmt = $pdo->prepare(
        'SELECT caracteristica, valor
         FROM produto_especificacoes
         WHERE produto_id = ?
         ORDER BY ordem ASC, id ASC'
    );
    $stmt->execute([(int)$produto['id']]);
    $especificacoes = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$disponivel = $produto
    ? max(0, (int)floor((float)$produto['estoque'] - (float)$produto['estoque_reservado']))
    : 0;
$imagem = $produto ? imagemProduto($produto['imagem'] ?? null, '../') : null;
$appName = appConfig('name', 'Veltro Commerce');
$basePath = '../';
?>
<!doctype html>
<html lang="pt-br">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#1e3a5f">
  <title><?= $produto ? esc($produto['nome']) . ' | ' . esc($appName) : 'Produto não encontrado | ' . esc($appName) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="../assets/css/style.css?v=1" rel="stylesheet">
  <style>
    .detalhe-card { background:#fff; border:1px solid #e2e8f0; border-radius:14px; padding:26px; margin-bottom:22px; }
    .detalhe-imagem { display:flex; justify-content:center; align-items:center; min-height:340px; background:#f8fafc; border-radius:12px; }
    .detalhe-imagem img { width:100%; max-width:440px; max-height:400px; object-fit:contain; padding:20px; }
    .detalhe-imagem i { font-size:90px; color:#94a3b8; }
    .detalhe-titulo { color:#1e3a5f; font-size:28px; font-weight:800; line-height:1.25; }
    .detalhe-preco { font-size:32px; font-weight:900; color:#1e3a5f; }
    .especificacoes th { width:38%; color:#475569; background:#f8fafc; font-weight:700; }
    .descricao { white-space:pre-line; line-height:1.8; color:#334155; }
  </style>
</head>
<body class="bg-light">

  <?php require __DIR__ . '/../includes/header.php'; ?>

  <nav class="department-nav navbar navbar-expand-lg">
    <div class="container">
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuDetalhe">
        <i class="bi bi-list"></i> Menu
      </button>
      <div class="collapse navbar-collapse" id="menuDetalhe">
        <ul class="navbar-nav w-100">
          <li class="nav-item"><a class="nav-link" href="../index.php">Início</a></li>
          <li class="nav-item"><a class="nav-link" href="produtos.php">Todos os produtos</a></li>
          <li class="nav-item"><a class="nav-link" href="carrinho.php">Meu carrinho</a></li>
        </ul>
      </div>
    </div>
  </nav>

  <main class="container py-4">
    <nav aria-label="Caminho de navegação" class="small mb-4">
      <a href="../index.php">Início</a> <i class="bi bi-chevron-right mx-2"></i>
      <a href="produtos.php">Produtos</a>
      <?php if ($produto): ?>
        <i class="bi bi-chevron-right mx-2"></i><span><?= esc($produto['nome']) ?></span>
      <?php endif; ?>
    </nav>

    <?php if (!$produto): ?>
      <section class="detalhe-card text-center py-5">
        <i class="bi bi-box-seam display-3 text-secondary"></i>
        <h1 class="h3 mt-3">Produto não encontrado</h1>
        <p class="text-muted">O produto pode ter sido removido ou desativado do catálogo.</p>
        <a class="btn btn-brand" href="produtos.php">Voltar ao catálogo</a>
      </section>
    <?php else: ?>
      <section class="detalhe-card">
        <div class="row g-4 align-items-start">
          <div class="col-lg-6">
            <div class="detalhe-imagem">
              <?php if ($imagem): ?>
                <img src="<?= esc($imagem) ?>" alt="<?= esc($produto['nome']) ?>">
              <?php else: ?>
                <i class="bi bi-box-seam" aria-label="Produto sem imagem"></i>
              <?php endif; ?>
            </div>
          </div>

          <div class="col-lg-6">
            <div class="text-primary small fw-bold mb-2"><?= esc($produto['categoria'] ?? 'Produtos') ?></div>
            <h1 class="detalhe-titulo mb-3"><?= esc($produto['nome']) ?></h1>

            <div class="text-muted small mb-3 vstack gap-1">
              <div><strong>Fabricante / Marca:</strong> <?= esc($produto['marca'] ?: 'Não informado') ?></div>
              <div><strong>Código / SKU:</strong> <?= esc($produto['sku'] ?: $produto['codigo']) ?></div>
              <div><strong>Unidade de venda:</strong> <?= esc($produto['unidade'] ?? 'UN') ?></div>
            </div>

            <div class="detalhe-preco mb-2"><?= dinheiro($produto['preco_venda']) ?></div>

            <?php if ($disponivel > 0): ?>
              <p class="text-success fw-bold"><i class="bi bi-check-circle-fill me-1"></i> Disponível para reserva</p>
              <form action="carrinho.php" method="post" class="d-flex flex-wrap gap-2 align-items-end mt-4">
                <input type="hidden" name="csrf" value="<?= esc($csrfCarrinho) ?>">
                <input type="hidden" name="acao" value="adicionar">
                <input type="hidden" name="produto_id" value="<?= (int)$produto['id'] ?>">
                <div>
                  <label for="quantidade" class="form-label fw-bold">Quantidade</label>
                  <input id="quantidade" name="quantidade" type="number" class="form-control" style="width:115px" value="1" min="1" max="<?= $disponivel ?>" step="1" required>
                </div>
                <button type="submit" class="btn btn-brand px-4 py-2"><i class="bi bi-cart-plus me-1"></i> Adicionar ao carrinho</button>
              </form>
              <p class="text-muted small mt-2">Disponíveis: <?= $disponivel ?> unidade(s).</p>
            <?php else: ?>
              <p class="text-danger fw-bold"><i class="bi bi-x-circle me-1"></i> Indisponível no momento</p>
            <?php endif; ?>

            <a href="produtos.php" class="btn btn-outline-secondary mt-3"><i class="bi bi-arrow-left me-1"></i> Continuar comprando</a>
          </div>
        </div>
      </section>

      <section class="detalhe-card">
        <h2 class="h5 fw-bold mb-3"><i class="bi bi-card-text me-2"></i> Descrição do produto</h2>
        <?php if (trim((string)($produto['descricao'] ?? '')) !== ''): ?>
          <div class="descricao"><?= esc($produto['descricao']) ?></div>
        <?php else: ?>
          <p class="text-muted mb-0">Descrição ainda não informada para este produto.</p>
        <?php endif; ?>
      </section>

      <section class="detalhe-card">
        <h2 class="h5 fw-bold mb-3"><i class="bi bi-list-check me-2"></i> Especificações técnicas</h2>
        <div class="table-responsive">
          <table class="table table-bordered align-middle especificacoes mb-0">
            <tbody>
              <tr><th>Fabricante / Marca</th><td><?= esc($produto['marca'] ?: 'Não informado') ?></td></tr>
              <tr><th>SKU</th><td><?= esc($produto['sku'] ?: $produto['codigo']) ?></td></tr>
              <tr><th>Categoria</th><td><?= esc($produto['categoria'] ?? 'Não informada') ?></td></tr>
              <tr><th>Unidade</th><td><?= esc($produto['unidade'] ?? 'UN') ?></td></tr>
              <?php foreach ($especificacoes as $especificacao): ?>
                <tr><th><?= esc($especificacao['caracteristica']) ?></th><td><?= esc($especificacao['valor']) ?></td></tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
    <?php endif; ?>
  </main>

  <?php require __DIR__ . '/../includes/footer.php'; ?>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
