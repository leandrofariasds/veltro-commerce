<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

if (empty($_SESSION['cliente_id'])) {
    header('Location: login.php', true, 303);
    exit;
}

$stmt = $pdo->prepare(
    "SELECT id, tipo_pessoa, nome, documento, email, telefone, criado_em
     FROM clientes
     WHERE id = ? AND ativo = 1
     LIMIT 1"
);
$stmt->execute([(int)$_SESSION['cliente_id']]);
$cliente = $stmt->fetch();

if (!$cliente) {
    unset($_SESSION['cliente_id'], $_SESSION['cliente_nome'], $_SESSION['cliente_email']);
    header('Location: login.php', true, 303);
    exit;
}

$documento = (string)preg_replace('/\D/', '', (string)$cliente['documento']);
$documentoExibido = $cliente['tipo_pessoa'] === 'PF'
    ? '***.***.***-' . substr($documento, -2)
    : '**.***.***/****-' . substr($documento, -2);

$dataCadastro = date('d/m/Y', strtotime((string)$cliente['criado_em']));
$primeiroNome = explode(' ', trim((string)$cliente['nome']))[0];
$appName = appConfig('name', 'Veltro Commerce');
$basePath = '../';
?>
<!doctype html>
<html lang="pt-br">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#1e3a5f">
  <title>Minha Conta | <?= esc($appName) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="../assets/css/style.css?v=1" rel="stylesheet">
</head>
<body class="bg-light">

  <?php require __DIR__ . '/../includes/header.php'; ?>

  <main class="container py-4">
    <div class="rounded-4 p-4 p-md-5 text-white mb-4" style="background: linear-gradient(110deg, var(--brand-dark), var(--brand-primary));">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
          <h1 class="h3 fw-bold mb-1">Olá, <?= esc($primeiroNome) ?>!</h1>
          <p class="mb-0 opacity-75">Gerencie seus dados e acompanhe seus pedidos online.</p>
        </div>
        <div class="d-flex gap-2">
          <a href="meus-pedidos.php" class="btn btn-light btn-sm fw-bold"><i class="bi bi-receipt me-1"></i> Meus pedidos</a>
          <a href="logout.php" class="btn btn-outline-light btn-sm"><i class="bi bi-box-arrow-right me-1"></i> Sair</a>
        </div>
      </div>
    </div>

    <div class="row g-4">
      <div class="col-lg-6">
        <div class="bg-white border rounded-4 p-4 h-100">
          <h2 class="h5 fw-bold mb-3"><i class="bi bi-person-vcard me-2 text-primary"></i>Dados cadastrais</h2>
          <dl class="row mb-0 small">
            <dt class="col-sm-4 text-muted">Nome</dt>
            <dd class="col-sm-8 fw-semibold"><?= esc($cliente['nome']) ?></dd>

            <dt class="col-sm-4 text-muted">Tipo</dt>
            <dd class="col-sm-8"><?= $cliente['tipo_pessoa'] === 'PF' ? 'Pessoa Física' : 'Pessoa Jurídica' ?></dd>

            <dt class="col-sm-4 text-muted">Documento</dt>
            <dd class="col-sm-8"><?= esc($documentoExibido) ?></dd>

            <dt class="col-sm-4 text-muted">E-mail</dt>
            <dd class="col-sm-8"><?= esc($cliente['email']) ?></dd>

            <dt class="col-sm-4 text-muted">Telefone</dt>
            <dd class="col-sm-8"><?= esc($cliente['telefone'] ?: 'Não informado') ?></dd>

            <dt class="col-sm-4 text-muted">Cliente desde</dt>
            <dd class="col-sm-8 mb-0"><?= esc($dataCadastro) ?></dd>
          </dl>
        </div>
      </div>

      <div class="col-lg-6">
        <div class="bg-white border rounded-4 p-4 h-100 d-flex flex-column justify-content-between">
          <div>
            <h2 class="h5 fw-bold mb-3"><i class="bi bi-lightning-charge me-2 text-primary"></i>Atalhos rápidos</h2>
            <p class="text-muted small">Acesse rapidamente o catálogo, seu carrinho ou o histórico completo de pedidos.</p>
          </div>
          <div class="d-grid gap-2">
            <a href="meus-pedidos.php" class="btn btn-brand"><i class="bi bi-bag-check me-1"></i> Acompanhar meus pedidos</a>
            <a href="../loja/produtos.php" class="btn btn-outline-primary"><i class="bi bi-grid me-1"></i> Explorar catálogo</a>
            <a href="../loja/carrinho.php" class="btn btn-outline-secondary"><i class="bi bi-bag me-1"></i> Ir para o carrinho</a>
          </div>
        </div>
      </div>
    </div>
  </main>

  <?php require __DIR__ . '/../includes/footer.php'; ?>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
