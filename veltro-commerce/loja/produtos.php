<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

$csrfCarrinho = csrfToken('csrf_carrinho');

$categorias = [
    ['Parafusos e Fixadores', 'parafusos'],
    ['Ferramentas Manuais', 'manuais'],
    ['Ferramentas Elétricas', 'eletricas'],
    ['Materiais Elétricos', 'materiais-eletricos'],
    ['Materiais Hidráulicos', 'hidraulicos'],
    ['Equipamentos e Acessórios', 'equipamentos'],
];

$mapa = [
    'parafusos'           => ['Parafusos e Fixadores'],
    'manuais'             => ['Ferramentas Manuais'],
    'eletricas'           => ['Ferramentas Elétricas', 'Ferramentas Eletricas'],
    'materiais-eletricos' => ['Materiais Elétricos', 'Materiais Eletricos'],
    'hidraulicos'         => ['Materiais Hidráulicos', 'Materiais Hidraulicos'],
    'equipamentos'        => ['Equipamentos e Acessórios', 'Equipamentos e Acessorios'],
];

$busca = trim((string)($_GET['busca'] ?? ''));
$categoria = (string)($_GET['categoria'] ?? '');
$marca = trim((string)($_GET['marca'] ?? ''));
$disponibilidade = (string)($_GET['disponibilidade'] ?? '');
$ordenacao = (string)($_GET['ordem'] ?? 'recentes');

$sql = "SELECT p.*, c.nome AS categoria
        FROM produtos p
        LEFT JOIN categorias c ON c.id = p.categoria_id
        WHERE p.ativo = 1";
$parametros = [];

if ($busca !== '') {
    $sql .= " AND (p.nome LIKE ? OR p.sku LIKE ? OR p.marca LIKE ? OR c.nome LIKE ?)";
    $termo = '%' . $busca . '%';
    array_push($parametros, $termo, $termo, $termo, $termo);
}

if (isset($mapa[$categoria])) {
    $nomes = $mapa[$categoria];
    $marcadores = implode(',', array_fill(0, count($nomes), '?'));
    $sql .= " AND c.nome IN ($marcadores)";
    array_push($parametros, ...$nomes);
}

if ($marca !== '') {
    $sql .= " AND p.marca = ?";
    $parametros[] = $marca;
}

if ($disponibilidade === 'estoque') {
    $sql .= " AND p.estoque > p.estoque_reservado";
}

$ordens = [
    'recentes'    => 'p.id DESC',
    'menor-preco' => 'p.preco_venda ASC, p.id DESC',
    'maior-preco' => 'p.preco_venda DESC, p.id DESC',
    'nome'        => 'p.nome ASC',
];

$sql .= " ORDER BY " . ($ordens[$ordenacao] ?? $ordens['recentes']) . " LIMIT 100";

$consulta = $pdo->prepare($sql);
$consulta->execute($parametros);
$produtos = $consulta->fetchAll();

$marcas = $pdo->query(
    "SELECT DISTINCT marca FROM produtos WHERE ativo = 1 AND marca IS NOT NULL AND marca <> '' ORDER BY marca ASC"
)->fetchAll(PDO::FETCH_COLUMN);

$appName = appConfig('name', 'Veltro Commerce');
$basePath = '../';
$buscaAtual = $busca;
?>
<!doctype html>
<html lang="pt-br">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#1e3a5f">
  <title>Catálogo de Produtos | <?= esc($appName) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="../assets/css/style.css?v=1" rel="stylesheet">
</head>
<body class="bg-light">

  <?php require __DIR__ . '/../includes/header.php'; ?>

  <nav class="department-nav navbar navbar-expand-lg">
    <div class="container">
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuCatalogo">
        <i class="bi bi-list"></i> Menu
      </button>
      <div class="collapse navbar-collapse" id="menuCatalogo">
        <ul class="navbar-nav w-100">
          <li class="nav-item"><a class="nav-link" href="../index.php">Início</a></li>
          <li class="nav-item"><a class="nav-link active" href="produtos.php">Todos os produtos</a></li>
          <li class="nav-item"><a class="nav-link" href="carrinho.php">Meu carrinho</a></li>
        </ul>
      </div>
    </div>
  </nav>

  <main class="container py-4">
    <div class="row g-4">
      <aside class="col-lg-3">
        <div class="bg-white border rounded-4 p-3 shadow-sm">
          <h2 class="h6 fw-bold text-uppercase text-muted mb-3">Filtrar catálogo</h2>
          <form method="get" action="produtos.php" class="vstack gap-3">
            <div>
              <label for="filtro-busca" class="form-label small fw-bold">Palavra-chave / SKU</label>
              <input id="filtro-busca" name="busca" type="search" class="form-control form-control-sm" value="<?= esc($busca) ?>" placeholder="Ex.: Furadeira, PAR001">
            </div>

            <div>
              <label for="filtro-categoria" class="form-label small fw-bold">Categoria</label>
              <select id="filtro-categoria" name="categoria" class="form-select form-select-sm">
                <option value="">Todas as categorias</option>
                <?php foreach ($categorias as $cat): ?>
                  <option value="<?= esc($cat[1]) ?>" <?= $categoria === $cat[1] ? 'selected' : '' ?>><?= esc($cat[0]) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div>
              <label for="filtro-marca" class="form-label small fw-bold">Marca</label>
              <select id="filtro-marca" name="marca" class="form-select form-select-sm">
                <option value="">Todas as marcas</option>
                <?php foreach ($marcas as $m): ?>
                  <option value="<?= esc($m) ?>" <?= $marca === $m ? 'selected' : '' ?>><?= esc($m) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div>
              <label for="filtro-disp" class="form-label small fw-bold">Disponibilidade</label>
              <select id="filtro-disp" name="disponibilidade" class="form-select form-select-sm">
                <option value="">Todos</option>
                <option value="estoque" <?= $disponibilidade === 'estoque' ? 'selected' : '' ?>>Somente em estoque</option>
              </select>
            </div>

            <div>
              <label for="filtro-ordem" class="form-label small fw-bold">Ordenar por</label>
              <select id="filtro-ordem" name="ordem" class="form-select form-select-sm">
                <option value="recentes" <?= $ordenacao === 'recentes' ? 'selected' : '' ?>>Mais recentes</option>
                <option value="menor-preco" <?= $ordenacao === 'menor-preco' ? 'selected' : '' ?>>Menor preço</option>
                <option value="maior-preco" <?= $ordenacao === 'maior-preco' ? 'selected' : '' ?>>Maior preço</option>
                <option value="nome" <?= $ordenacao === 'nome' ? 'selected' : '' ?>>Ordem alfabética</option>
              </select>
            </div>

            <div class="d-grid gap-2">
              <button type="submit" class="btn btn-brand btn-sm">Aplicar filtros</button>
              <a href="produtos.php" class="btn btn-outline-secondary btn-sm">Limpar filtros</a>
            </div>
          </form>
        </div>
      </aside>

      <section class="col-lg-9">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
          <div>
            <h1 class="h4 fw-bold mb-0">Catálogo de Produtos</h1>
            <small class="text-muted"><?= count($produtos) ?> item(ns) encontrado(s)</small>
          </div>
        </div>

        <?php if (!$produtos): ?>
          <div class="bg-white border rounded-4 p-5 text-center">
            <i class="bi bi-search display-4 text-secondary"></i>
            <h2 class="h5 mt-3">Nenhum produto encontrado</h2>
            <p class="text-muted">Tente ajustar os termos de busca ou remover alguns filtros.</p>
            <a href="produtos.php" class="btn btn-brand btn-sm">Ver todos os produtos</a>
          </div>
        <?php else: ?>
          <div class="row g-3">
            <?php foreach ($produtos as $produto):
              $disponivel = max(0, (int)floor((float)$produto['estoque'] - (float)$produto['estoque_reservado']));
              $imagem = imagemProduto($produto['imagem'] ?? null, '../');
            ?>
              <div class="col-6 col-md-4">
                <article class="product-card">
                  <div class="product-image">
                    <?php if ($imagem): ?>
                      <img src="<?= esc($imagem) ?>" alt="<?= esc($produto['nome']) ?>" loading="lazy">
                    <?php else: ?>
                      <i class="bi bi-box-seam" aria-hidden="true"></i>
                    <?php endif; ?>
                  </div>
                  <div class="product-info">
                    <span class="product-sku">SKU: <?= esc($produto['sku'] ?: $produto['codigo']) ?></span>
                    <h3>
                      <a href="produto.php?id=<?= (int)$produto['id'] ?>" class="text-decoration-none text-reset">
                        <?= esc($produto['nome']) ?>
                      </a>
                    </h3>
                    <span class="stock <?= $disponivel > 0 ? 'available' : 'unavailable' ?>">
                      <i class="bi bi-circle-fill"></i><?= $disponivel > 0 ? "Em estoque ($disponivel)" : 'Indisponível' ?>
                    </span>
                    <div class="price"><?= dinheiro($produto['preco_venda']) ?></div>

                    <div class="d-grid gap-2">
                      <a class="btn btn-outline-primary btn-sm fw-semibold" href="produto.php?id=<?= (int)$produto['id'] ?>">Detalhes</a>
                      <?php if ($disponivel > 0): ?>
                        <form action="carrinho.php" method="post" class="d-grid">
                          <input type="hidden" name="csrf" value="<?= esc($csrfCarrinho) ?>">
                          <input type="hidden" name="acao" value="adicionar">
                          <input type="hidden" name="produto_id" value="<?= (int)$produto['id'] ?>">
                          <input type="hidden" name="quantidade" value="1">
                          <button type="submit" class="btn btn-brand btn-sm"><i class="bi bi-cart-plus me-1"></i> Adicionar</button>
                        </form>
                      <?php endif; ?>
                    </div>
                  </div>
                </article>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    </div>
  </main>

  <?php require __DIR__ . '/../includes/footer.php'; ?>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
