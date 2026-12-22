<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/includes/helpers.php';

$categorias = [
    ['Parafusos e Fixadores', 'bi-nut', 'parafusos'],
    ['Ferramentas Manuais', 'bi-tools', 'manuais'],
    ['Ferramentas Elétricas', 'bi-lightning-charge', 'eletricas'],
    ['Materiais Elétricos', 'bi-plug', 'materiais-eletricos'],
    ['Materiais Hidráulicos', 'bi-droplet', 'hidraulicos'],
    ['Equipamentos e Acessórios', 'bi-gear-wide-connected', 'equipamentos'],
];

$produtos = [];
$bancoDisponivel = false;
$arquivoBanco = __DIR__ . '/config/database.php';

if (is_file($arquivoBanco)) {
    try {
        $veltroPermitirSemBanco = true;
        ob_start();
        require_once $arquivoBanco;
        ob_end_clean();

        if (isset($pdo) && $pdo instanceof PDO) {
            $bancoDisponivel = true;
            $consulta = $pdo->query(
                'SELECT id, sku, nome, preco_venda, estoque, estoque_reservado, imagem
                 FROM produtos
                 WHERE ativo = 1
                 ORDER BY id DESC
                 LIMIT 8'
            );
            $produtos = $consulta->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (Throwable $erro) {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        error_log('Veltro Commerce - vitrine: ' . $erro->getMessage());
    }
}

$appName = appConfig('name', 'Veltro Commerce');
$appTagline = appConfig('tagline', 'Ferramentas, Materiais & Equipamentos');
$storeCity = appConfig('store_city', 'Cidade Exemplo, UF');
$mapsUrl = (string)appConfig('maps_url', '');
$whatsUrl = whatsappUrl('Olá! Gostaria de solicitar um orçamento.');
$basePath = '';
?>
<!doctype html>
<html lang="pt-br">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#1e3a5f">
  <meta name="description" content="<?= esc($appName) ?>: <?= esc($appTagline) ?>. Plataforma open-source de loja virtual e PDV.">
  <title><?= esc($appName) ?> | <?= esc($appTagline) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css?v=1">
</head>
<body>

  <?php require __DIR__ . '/includes/header.php'; ?>

  <nav class="department-nav navbar navbar-expand-lg" aria-label="Menu principal">
    <div class="container">
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navPrincipal" aria-controls="navPrincipal" aria-expanded="false" aria-label="Abrir departamentos">
        <i class="bi bi-list"></i> Departamentos
      </button>
      <div class="collapse navbar-collapse" id="navPrincipal">
        <ul class="navbar-nav w-100 align-items-lg-center">
          <li class="nav-item nav-departments dropdown">
            <button class="nav-link dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
              <i class="bi bi-grid-3x3-gap-fill me-2"></i> Todos os departamentos
            </button>
            <ul class="dropdown-menu">
              <?php foreach ($categorias as $c): ?>
                <li><a class="dropdown-item" href="loja/produtos.php?categoria=<?= rawurlencode($c[2]) ?>"><?= esc($c[0]) ?></a></li>
              <?php endforeach; ?>
            </ul>
          </li>
          <li class="nav-item"><a class="nav-link" href="index.php">Início</a></li>
          <li class="nav-item"><a class="nav-link" href="loja/produtos.php">Catálogo completo</a></li>
          <li class="nav-item"><a class="nav-link" href="#categorias">Categorias</a></li>
          <li class="nav-item"><a class="nav-link" href="#vitrine">Destaques</a></li>
          <li class="nav-item ms-lg-auto">
            <a class="nav-link nav-highlight" href="admin/index.php"><i class="bi bi-speedometer2 me-1"></i> Painel Admin</a>
          </li>
        </ul>
      </div>
    </div>
  </nav>

  <main>
    <section class="hero-section">
      <div class="container">
        <div class="row g-3 align-items-stretch">
          <div class="col-lg-8">
            <div class="hero-main">
              <div class="hero-content">
                <span class="eyebrow"><span class="eyebrow-dot"></span> <?= esc($appName) ?></span>
                <h1>Tudo o que seu projeto precisa, <em>em um só lugar.</em></h1>
                <p>Catálogo online integrado com reserva de estoque, área do cliente, painel administrativo e frente de caixa (PDV).</p>
                <div class="hero-buttons">
                  <a href="loja/produtos.php" class="btn-hero">Explorar catálogo <i class="bi bi-arrow-right"></i></a>
                  <a href="#categorias" class="btn-hero-light">Ver departamentos</a>
                </div>
              </div>
              <div class="hero-icon" aria-hidden="true"><i class="bi bi-tools"></i></div>
            </div>
          </div>

          <div class="col-lg-4">
            <div class="hero-side side-top">
              <div>
                <span class="side-tag">BUSCA INTELIGENTE</span>
                <h2>Encontre pelo SKU</h2>
                <p>Pesquise por nome, marca ou código</p>
                <a href="loja/produtos.php">Ver catálogo <i class="bi bi-arrow-up-right"></i></a>
              </div>
              <i class="bi bi-search side-art" aria-hidden="true"></i>
            </div>
            <div class="hero-side side-bottom">
              <div>
                <span class="side-tag">RETIRADA NA LOJA</span>
                <h2>Pedido com reserva</h2>
                <p>Separe seus itens online em segundos</p>
                <?php if ($whatsUrl): ?>
                  <a href="<?= esc($whatsUrl) ?>" target="_blank" rel="noopener noreferrer">Falar no WhatsApp <i class="bi bi-arrow-up-right"></i></a>
                <?php else: ?>
                  <a href="cliente/cadastro.php">Criar minha conta <i class="bi bi-arrow-up-right"></i></a>
                <?php endif; ?>
              </div>
              <i class="bi bi-bag-check side-art" aria-hidden="true"></i>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="benefits container" aria-label="Facilidades">
      <div class="row g-0 benefits-inner">
        <div class="col-6 col-lg-3 benefit"><i class="bi bi-shop-window"></i><span><strong>Retirada rápida</strong><small>Integração loja + balcão</small></span></div>
        <div class="col-6 col-lg-3 benefit"><i class="bi bi-box-seam"></i><span><strong>Estoque em tempo real</strong><small>Controle de disponibilidade</small></span></div>
        <div class="col-6 col-lg-3 benefit"><i class="bi bi-search"></i><span><strong>Filtros e busca</strong><small>Por categoria, marca e SKU</small></span></div>
        <div class="col-6 col-lg-3 benefit"><i class="bi bi-shield-lock"></i><span><strong>Área do cliente</strong><small>Histórico e acompanhamento</small></span></div>
      </div>
    </section>

    <section class="site-section container" id="categorias">
      <div class="section-head">
        <div>
          <span class="section-kicker">DEPARTAMENTOS</span>
          <h2>Navegue por categoria</h2>
          <p>Estrutura demonstrativa pronta para personalização</p>
        </div>
        <a href="loja/produtos.php" class="section-link">Ver todo o catálogo <i class="bi bi-arrow-right"></i></a>
      </div>
      <div class="row g-3">
        <?php foreach ($categorias as $c): ?>
          <div class="col-6 col-md-4 col-lg-2">
            <a class="category-card" href="loja/produtos.php?categoria=<?= rawurlencode($c[2]) ?>">
              <div class="category-icon"><i class="bi <?= esc($c[1]) ?>"></i></div>
              <strong><?= esc($c[0]) ?></strong>
              <span>Explorar <i class="bi bi-arrow-up-right"></i></span>
            </a>
          </div>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="site-section container" id="vitrine">
      <div class="section-head">
        <div>
          <span class="section-kicker">VITRINE</span>
          <h2>Produtos em destaque</h2>
          <p>Itens ativos cadastrados no banco de dados</p>
        </div>
        <a href="loja/produtos.php" class="section-link">Ver todos <i class="bi bi-arrow-right"></i></a>
      </div>

      <?php if (count($produtos) > 0): ?>
        <div class="row g-3">
          <?php foreach ($produtos as $produto):
            $disponivel = max(0, (float)$produto['estoque'] - (float)$produto['estoque_reservado']);
            $imagem = imagemProduto($produto['imagem'] ?? null);
          ?>
            <div class="col-6 col-md-4 col-lg-3">
              <article class="product-card">
                <div class="product-image">
                  <?php if ($imagem): ?>
                    <img src="<?= esc($imagem) ?>" alt="<?= esc($produto['nome']) ?>" loading="lazy">
                  <?php else: ?>
                    <i class="bi bi-box-seam" aria-hidden="true"></i>
                  <?php endif; ?>
                </div>
                <div class="product-info">
                  <span class="product-sku">SKU: <?= esc($produto['sku']) ?></span>
                  <h3><?= esc($produto['nome']) ?></h3>
                  <span class="stock <?= $disponivel > 0 ? 'available' : 'unavailable' ?>">
                    <i class="bi bi-circle-fill"></i><?= $disponivel > 0 ? 'Em estoque' : 'Indisponível' ?>
                  </span>
                  <div class="price"><?= dinheiro($produto['preco_venda']) ?></div>
                  <a class="product-btn" href="loja/produto.php?id=<?= (int)$produto['id'] ?>">Ver detalhes <i class="bi bi-arrow-right"></i></a>
                </div>
              </article>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="alert alert-info d-flex align-items-center justify-content-between flex-wrap gap-3">
          <div>
            <strong>Vitrine aguardando produtos.</strong>
            <div class="small">Importe <code>database/schema.sql</code> e <code>database/seed.sql</code> para popular o catálogo demonstrativo.</div>
          </div>
          <a href="loja/produtos.php" class="btn btn-brand btn-sm">Acessar catálogo</a>
        </div>
      <?php endif; ?>
    </section>

    <section class="container promo-section">
      <div class="promo-block">
        <div>
          <span class="section-kicker">OPERAÇÃO INTEGRADA</span>
          <h2>Loja online e PDV de balcão conectados ao mesmo estoque.</h2>
          <p class="mb-2">Gerencie produtos, especificações técnicas, pedidos online e vendas presenciais em uma única aplicação PHP + MySQL.</p>
          <a href="loja/produtos.php" class="promo-button"><i class="bi bi-grid me-1"></i> Explorar produtos</a>
        </div>
        <div class="promo-symbol d-none d-md-block"><i class="bi bi-clipboard2-check"></i></div>
      </div>
    </section>

    <section class="site-section container" id="sobre">
      <div class="row align-items-center g-4">
        <div class="col-lg-5">
          <div class="store-photo">
            <img src="assets/img/storefront.svg" alt="Ilustração da loja física" loading="lazy">
            <span><i class="bi bi-geo-alt-fill me-1"></i> <?= esc($storeCity) ?></span>
          </div>
        </div>
        <div class="col-lg-7">
          <div class="about-copy">
            <span class="section-kicker">SOBRE A PLATAFORMA</span>
            <h2>Sua loja virtual pronta para personalizar e publicar.</h2>
            <p>O <?= esc($appName) ?> reúne vitrine responsiva, carrinho com validação de estoque, checkout transacional, painel administrativo e módulo de vendas no balcão.</p>
            <p>Todas as informações da loja (nome, cidade, telefone, WhatsApp e link de mapa) são configuráveis via arquivo <code>.env</code>.</p>
            <?php if ($mapsUrl !== ''): ?>
              <a href="<?= esc($mapsUrl) ?>" target="_blank" rel="noopener noreferrer" class="about-link" id="localizacao">
                <i class="bi bi-signpost-2-fill"></i> Ver localização no mapa <i class="bi bi-arrow-up-right"></i>
              </a>
            <?php else: ?>
              <a href="loja/produtos.php" class="about-link" id="localizacao">
                Ir para o catálogo <i class="bi bi-arrow-right"></i>
              </a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </section>
  </main>

  <?php require __DIR__ . '/includes/footer.php'; ?>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
