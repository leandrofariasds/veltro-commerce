<?php
$base = $basePath ?? '';
$appName = appConfig('name', 'Veltro Commerce');
$appTagline = appConfig('tagline', 'Ferramentas, Materiais & Equipamentos');
$storePhone = appConfig('store_phone', '(00) 90000-0000');
$storeEmail = appConfig('store_email', 'contato@veltro.example');
$storeCity = appConfig('store_city', 'Cidade Exemplo, UF');
$whatsUrl = whatsappUrl();
?>
<footer class="footer" id="contato">
  <div class="container">
    <div class="row g-4 footer-columns">
      <div class="col-lg-4 col-md-6">
        <div class="footer-brand">VELTRO <small>COMMERCE</small></div>
        <p><?= esc($appTagline) ?>. Plataforma open-source para gestão de catálogo, pedidos online e vendas no balcão.</p>
        <?php if ($whatsUrl): ?>
          <a class="footer-social" href="<?= esc($whatsUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp"><i class="bi bi-whatsapp"></i></a>
        <?php endif; ?>
      </div>

      <div class="col-6 col-md-3 col-lg-2">
        <h3>Institucional</h3>
        <a href="<?= esc($base) ?>index.php">Página inicial</a>
        <a href="<?= esc($base) ?>index.php#sobre">Sobre a loja</a>
        <a href="<?= esc($base) ?>index.php#localizacao">Localização</a>
        <a href="<?= esc($base) ?>admin/index.php">Painel administrativo</a>
      </div>

      <div class="col-6 col-md-3 col-lg-2">
        <h3>Loja &amp; Conta</h3>
        <a href="<?= esc($base) ?>loja/produtos.php">Catálogo</a>
        <a href="<?= esc($base) ?>loja/carrinho.php">Meu carrinho</a>
        <a href="<?= esc($base) ?>cliente/login.php">Entrar / Cadastrar</a>
        <a href="<?= esc($base) ?>cliente/meus-pedidos.php">Meus pedidos</a>
      </div>

      <div class="col-lg-4 col-md-6">
        <h3>Atendimento</h3>
        <p><i class="bi bi-telephone me-2"></i> <?= esc($storePhone) ?></p>
        <p><i class="bi bi-envelope me-2"></i> <?= esc($storeEmail) ?></p>
        <p><i class="bi bi-geo-alt me-2"></i> <?= esc($storeCity) ?></p>
        <p class="footer-note">Retirada na loja física com reserva de estoque em tempo real.</p>
      </div>
    </div>

    <div class="footer-bottom">
      <span>&copy; <?= date('Y') ?> <?= esc($appName) ?>. Projeto Open Source (MIT).</span>
      <span><a href="<?= esc($base) ?>balcao/index.php" class="text-decoration-none text-reset">PDV Balcão</a></span>
    </div>
  </div>
</footer>

<?php if ($whatsUrl): ?>
  <a class="whatsapp-float" href="<?= esc($whatsUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="Falar no WhatsApp">
    <i class="bi bi-whatsapp"></i>
  </a>
<?php endif; ?>
