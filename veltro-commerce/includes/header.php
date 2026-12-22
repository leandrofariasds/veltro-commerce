<?php
/**
 * Shared Storefront Header
 * Expected optional variables:
 *   $basePath (string, e.g. '' for root or '../' for subdirectories)
 *   $buscaAtual (string)
 */
$base = $basePath ?? '';
$appName = appConfig('name', 'Veltro Commerce');
$appTagline = appConfig('tagline', 'Ferramentas, Materiais & Equipamentos');
$whatsUrl = whatsappUrl('Olá! Gostaria de mais informações sobre um produto.');
$itensCarrinho = contarItensCarrinho();
$clienteLogado = !empty($_SESSION['cliente_id']);
$clienteNome = (string)($_SESSION['cliente_nome'] ?? '');
$primeiroNome = $clienteNome !== '' ? explode(' ', trim($clienteNome))[0] : 'Minha Conta';
?>
<div class="utility-bar">
  <div class="container d-flex justify-content-between align-items-center gap-3">
    <span><i class="bi bi-geo-alt me-1"></i> Retirada na loja física e catálogo online</span>
    <span class="d-none d-md-inline"><i class="bi bi-shield-check me-1"></i> <?= esc($appName) ?> — <?= esc($appTagline) ?></span>
    <?php if ($whatsUrl): ?>
      <a class="utility-contact" href="<?= esc($whatsUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="Fale conosco pelo WhatsApp">
        <i class="bi bi-whatsapp"></i> <span class="d-none d-sm-inline">Fale conosco</span>
      </a>
    <?php else: ?>
      <a class="utility-contact" href="<?= esc($base) ?>index.php#contato">
        <i class="bi bi-envelope"></i> <span class="d-none d-sm-inline">Contato</span>
      </a>
    <?php endif; ?>
  </div>
</div>

<header class="main-header">
  <div class="container header-layout">
    <a class="brand" href="<?= esc($base) ?>index.php" aria-label="<?= esc($appName) ?> - página inicial">
      <span class="brand-mark">
        <span class="brand-bolt"><i class="bi bi-hexagon-fill"></i></span>
        <span class="brand-name">VELTRO</span>
      </span>
      <span class="brand-bottom">COMMERCE <span class="brand-small">OPEN STORE</span></span>
    </a>

    <form class="search-box" action="<?= esc($base) ?>loja/produtos.php" method="get" role="search">
      <label for="busca-global" class="visually-hidden">Buscar produtos</label>
      <input id="busca-global" type="search" name="busca" value="<?= esc($buscaAtual ?? '') ?>" placeholder="Busque por nome, SKU ou categoria..." autocomplete="off">
      <button type="submit" aria-label="Pesquisar"><i class="bi bi-search"></i><span class="d-none d-md-inline">Buscar</span></button>
    </form>

    <div class="header-actions">
      <?php if ($clienteLogado): ?>
        <a class="header-action" href="<?= esc($base) ?>cliente/minha-conta.php">
          <i class="bi bi-person-check-fill"></i>
          <span><small>Olá, <?= esc($primeiroNome) ?></small><strong>Minha conta</strong></span>
        </a>
      <?php else: ?>
        <a class="header-action" href="<?= esc($base) ?>cliente/login.php">
          <i class="bi bi-person-circle"></i>
          <span><small>Bem-vindo(a)</small><strong>Entrar / Cadastrar</strong></span>
        </a>
      <?php endif; ?>

      <a class="header-action cart-action" href="<?= esc($base) ?>loja/carrinho.php">
        <i class="bi bi-bag"></i>
        <span>
          <small>Meu</small>
          <strong>Carrinho<?= $itensCarrinho > 0 ? ' (' . $itensCarrinho . ')' : '' ?></strong>
        </span>
      </a>
    </div>
  </div>
</header>
