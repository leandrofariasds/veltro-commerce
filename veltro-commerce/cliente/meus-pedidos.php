<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

if (empty($_SESSION['cliente_id'])) {
    header('Location: login.php', true, 303);
    exit;
}

$stmt = $pdo->prepare("SELECT id, nome, email FROM clientes WHERE id = ? AND ativo = 1 LIMIT 1");
$stmt->execute([(int)$_SESSION['cliente_id']]);
$cliente = $stmt->fetch();

if (!$cliente) {
    unset($_SESSION['cliente_id'], $_SESSION['cliente_nome'], $_SESSION['cliente_email']);
    header('Location: login.php', true, 303);
    exit;
}

$clienteId = (int)$cliente['id'];

$statusNomes = [
    'AGUARDANDO_PAGAMENTO' => 'Aguardando pagamento',
    'PAGO'                 => 'Pagamento confirmado',
    'CANCELADO'            => 'Cancelado',
    'CONCLUIDO'            => 'Concluído',
];

$statusCores = [
    'AGUARDANDO_PAGAMENTO' => 'warning',
    'PAGO'                 => 'info',
    'CANCELADO'            => 'danger',
    'CONCLUIDO'            => 'success',
];

$busca = trim((string)($_GET['busca'] ?? ''));
$situacao = (string)($_GET['situacao'] ?? '');
if (!array_key_exists($situacao, $statusNomes)) {
    $situacao = '';
}

$stmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total,
        COALESCE(SUM(CASE WHEN situacao = 'AGUARDANDO_PAGAMENTO' THEN 1 ELSE 0 END), 0) AS aguardando,
        COALESCE(SUM(CASE WHEN situacao = 'CONCLUIDO' THEN 1 ELSE 0 END), 0) AS concluidos
     FROM pedidos_online
     WHERE cliente_id = ?"
);
$stmt->execute([$clienteId]);
$resumo = $stmt->fetch();

$where = ['cliente_id = :cliente_id'];
$params = ['cliente_id' => $clienteId];

if ($situacao !== '') {
    $where[] = 'situacao = :situacao';
    $params['situacao'] = $situacao;
}

if ($busca !== '') {
    if (ctype_digit($busca) && strlen($busca) <= 18) {
        $where[] = 'id = :pedido_id';
        $params['pedido_id'] = (int)$busca;
    } else {
        $where[] = '1 = 0';
    }
}

$filtroSQL = implode(' AND ', $where);
$porPagina = 10;
$pagina = filter_var($_GET['pagina'] ?? 1, FILTER_VALIDATE_INT);
$pagina = ($pagina && $pagina >= 1) ? $pagina : 1;

$stmt = $pdo->prepare("SELECT COUNT(*) FROM pedidos_online WHERE $filtroSQL");
$stmt->execute($params);
$totalRegistros = (int)$stmt->fetchColumn();
$totalPaginas = max(1, (int)ceil($totalRegistros / $porPagina));
$pagina = min($pagina, $totalPaginas);
$offset = ($pagina - 1) * $porPagina;

$stmt = $pdo->prepare(
    "SELECT id, protocolo, situacao, modalidade_entrega, modalidade_pagamento, total, criado_em
     FROM pedidos_online
     WHERE $filtroSQL
     ORDER BY id DESC
     LIMIT :limite OFFSET :offset"
);
foreach ($params as $k => $v) {
    $stmt->bindValue(':' . $k, $v);
}
$stmt->bindValue(':limite', $porPagina, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$pedidos = $stmt->fetchAll();

$itensPorPedido = [];
if ($pedidos) {
    $ids = array_map(fn($p) => (int)$p['id'], $pedidos);
    $marcadores = implode(',', array_fill(0, count($ids), '?'));
    $stmtItens = $pdo->prepare(
        "SELECT pedido_id, sku, nome_produto, quantidade, preco_unitario, subtotal
         FROM pedido_online_itens
         WHERE pedido_id IN ($marcadores)
         ORDER BY id ASC"
    );
    $stmtItens->execute($ids);
    foreach ($stmtItens->fetchAll() as $it) {
        $itensPorPedido[(int)$it['pedido_id']][] = $it;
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
  <title>Meus Pedidos | <?= esc($appName) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="../assets/css/style.css?v=1" rel="stylesheet">
</head>
<body class="bg-light">

  <?php require __DIR__ . '/../includes/header.php'; ?>

  <main class="container py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
      <div>
        <h1 class="h3 fw-bold mb-0"><i class="bi bi-receipt me-2"></i>Meus Pedidos</h1>
        <small class="text-muted">Histórico de solicitações e reservas</small>
      </div>
      <a href="minha-conta.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Minha conta</a>
    </div>

    <div class="row g-3 mb-4">
      <div class="col-md-4">
        <div class="bg-white border rounded-4 p-3">
          <small class="text-muted">Total de pedidos</small>
          <div class="fs-4 fw-bold"><?= (int)$resumo['total'] ?></div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="bg-white border rounded-4 p-3">
          <small class="text-muted">Aguardando pagamento</small>
          <div class="fs-4 fw-bold text-warning"><?= (int)$resumo['aguardando'] ?></div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="bg-white border rounded-4 p-3">
          <small class="text-muted">Concluídos</small>
          <div class="fs-4 fw-bold text-success"><?= (int)$resumo['concluidos'] ?></div>
        </div>
      </div>
    </div>

    <form method="get" class="bg-white border rounded-4 p-3 mb-4 row g-2 align-items-end">
      <div class="col-md-4">
        <label class="form-label small fw-bold">Número do pedido</label>
        <input name="busca" class="form-control form-control-sm" value="<?= esc($busca) ?>" placeholder="Ex.: 1">
      </div>
      <div class="col-md-4">
        <label class="form-label small fw-bold">Situação</label>
        <select name="situacao" class="form-select form-select-sm">
          <option value="">Todas</option>
          <?php foreach ($statusNomes as $k => $v): ?>
            <option value="<?= esc($k) ?>" <?= $situacao === $k ? 'selected' : '' ?>><?= esc($v) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4 d-flex gap-2">
        <button type="submit" class="btn btn-brand btn-sm">Filtrar</button>
        <a href="meus-pedidos.php" class="btn btn-outline-secondary btn-sm">Limpar</a>
      </div>
    </form>

    <?php if (!$pedidos): ?>
      <div class="bg-white border rounded-4 p-5 text-center">
        <i class="bi bi-inbox display-4 text-secondary"></i>
        <h2 class="h5 mt-3">Nenhum pedido encontrado</h2>
        <a href="../loja/produtos.php" class="btn btn-brand btn-sm mt-2">Explorar produtos</a>
      </div>
    <?php else: ?>
      <div class="vstack gap-3">
        <?php foreach ($pedidos as $p):
          $pid = (int)$p['id'];
          $cor = $statusCores[$p['situacao']] ?? 'secondary';
          $rotulo = $statusNomes[$p['situacao']] ?? $p['situacao'];
        ?>
          <div class="bg-white border rounded-4 p-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
              <div>
                <strong class="fs-5">Pedido #<?= $pid ?></strong>
                <span class="text-muted small ms-2"><?= esc(dataBr($p['criado_em'])) ?></span>
              </div>
              <span class="badge text-bg-<?= esc($cor) ?>"><?= esc($rotulo) ?></span>
            </div>

            <div class="table-responsive">
              <table class="table table-sm align-middle mb-2">
                <thead>
                  <tr>
                    <th>Produto</th>
                    <th>SKU</th>
                    <th class="text-end">Qtd</th>
                    <th class="text-end">Unitário</th>
                    <th class="text-end">Subtotal</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach (($itensPorPedido[$pid] ?? []) as $it): ?>
                    <tr>
                      <td><?= esc($it['nome_produto']) ?></td>
                      <td class="text-muted small"><?= esc($it['sku']) ?></td>
                      <td class="text-end"><?= (int)$it['quantidade'] ?></td>
                      <td class="text-end"><?= dinheiro($it['preco_unitario']) ?></td>
                      <td class="text-end fw-semibold"><?= dinheiro($it['subtotal']) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>

            <div class="d-flex justify-content-between align-items-center pt-2 border-top">
              <small class="text-muted">Retirada na loja • Pagamento na retirada</small>
              <strong class="fs-5">Total: <?= dinheiro($p['total']) ?></strong>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <?php if ($totalPaginas > 1): ?>
        <nav class="mt-4">
          <ul class="pagination justify-content-center">
            <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
              <li class="page-item <?= $i === $pagina ? 'active' : '' ?>">
                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['pagina' => $i])) ?>"><?= $i ?></a>
              </li>
            <?php endfor; ?>
          </ul>
        </nav>
      <?php endif; ?>
    <?php endif; ?>
  </main>

  <?php require __DIR__ . '/../includes/footer.php'; ?>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
