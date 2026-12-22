<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

if (empty($_SESSION['admin_id'])) {
    header('Location: ../admin/index.php', true, 303);
    exit;
}

function dataValida($valor): bool
{
    $data = DateTimeImmutable::createFromFormat('!Y-m-d', (string)$valor);
    return $data !== false && $data->format('Y-m-d') === $valor;
}

$hoje = date('Y-m-d');
$inicio = (string)($_GET['inicio'] ?? date('Y-m-01'));
$fim = (string)($_GET['fim'] ?? $hoje);
$pagamento = (string)($_GET['pagamento'] ?? '');
$busca = trim((string)($_GET['busca'] ?? ''));
$erro = '';

if (!dataValida($inicio) || !dataValida($fim) || $inicio > $fim) {
    $erro = 'Período inválido. Exibindo o mês atual.';
    $inicio = date('Y-m-01');
    $fim = $hoje;
}

$formas = [
    'DINHEIRO' => 'Dinheiro',
    'PIX'      => 'Pix',
    'CARTAO'   => 'Cartão',
    'OUTRO'    => 'Outro',
];

$nextDayExpr = dbNextDayExpr($pdo);
$where = [
    "v.origem = 'BALCAO'",
    "v.criada_em >= ?",
    "v.criada_em < $nextDayExpr",
];
$params = [$inicio, $fim];

if (isset($formas[$pagamento])) {
    $where[] = "v.forma_pagamento = ?";
    $params[] = $pagamento;
}
if ($busca !== '') {
    if (ctype_digit($busca) && (int)$busca > 0) {
        $where[] = "v.id = ?";
        $params[] = (int)$busca;
    } else {
        $where[] = "a.nome LIKE ?";
        $params[] = '%' . $busca . '%';
    }
}

$filtroSql = implode(' AND ', $where);
$stmt = $pdo->prepare(
    "SELECT COUNT(*) AS quantidade, COALESCE(SUM(v.total), 0) AS total, COALESCE(AVG(v.total), 0) AS ticket
     FROM vendas v
     JOIN administradores a ON a.id = v.administrador_id
     WHERE $filtroSql"
);
$stmt->execute($params);
$resumo = $stmt->fetch();

$porPagina = 20;
$pagina = filter_var($_GET['pagina'] ?? 1, FILTER_VALIDATE_INT);
$pagina = ($pagina && $pagina >= 1) ? $pagina : 1;
$totalRegistros = (int)$resumo['quantidade'];
$totalPaginas = max(1, (int)ceil($totalRegistros / $porPagina));
$pagina = min($pagina, $totalPaginas);
$offset = ($pagina - 1) * $porPagina;

$sql = "SELECT v.id, v.total, v.forma_pagamento, v.criada_em, a.nome AS operador
        FROM vendas v
        JOIN administradores a ON a.id = v.administrador_id
        WHERE $filtroSql
        ORDER BY v.id DESC
        LIMIT $porPagina OFFSET $offset";
$stmtVendas = $pdo->prepare($sql);
$stmtVendas->execute($params);
$vendas = $stmtVendas->fetchAll();

$appName = appConfig('name', 'Veltro Commerce');
?>
<!doctype html>
<html lang="pt-br">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Histórico de Vendas | <?= esc($appName) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="../assets/css/style.css?v=1" rel="stylesheet">
</head>
<body class="bg-light">

<header class="py-3 text-white" style="background: var(--brand-dark);">
  <div class="container d-flex justify-content-between align-items-center flex-wrap gap-2">
    <a href="index.php" class="text-white text-decoration-none fw-bold fs-5">
      <i class="bi bi-graph-up me-2"></i><?= esc($appName) ?> | Vendas Balcão
    </a>
    <a href="index.php" class="btn btn-outline-light btn-sm">Voltar ao PDV</a>
  </div>
</header>

<main class="container py-4">
  <?php if ($erro): ?><div class="alert alert-warning"><?= esc($erro) ?></div><?php endif; ?>

  <div class="row g-3 mb-4">
    <div class="col-md-4"><div class="bg-white border rounded-4 p-3"><small class="text-muted">Vendas no período</small><div class="fs-4 fw-bold"><?= (int)$resumo['quantidade'] ?></div></div></div>
    <div class="col-md-4"><div class="bg-white border rounded-4 p-3"><small class="text-muted">Faturamento</small><div class="fs-4 fw-bold text-success"><?= dinheiro($resumo['total']) ?></div></div></div>
    <div class="col-md-4"><div class="bg-white border rounded-4 p-3"><small class="text-muted">Ticket médio</small><div class="fs-4 fw-bold text-primary"><?= dinheiro($resumo['ticket']) ?></div></div></div>
  </div>

  <form method="get" class="bg-white border rounded-4 p-3 mb-4 row g-2 align-items-end">
    <div class="col-md-3">
      <label class="form-label small fw-bold">Início</label>
      <input type="date" name="inicio" class="form-control form-control-sm" value="<?= esc($inicio) ?>">
    </div>
    <div class="col-md-3">
      <label class="form-label small fw-bold">Fim</label>
      <input type="date" name="fim" class="form-control form-control-sm" value="<?= esc($fim) ?>">
    </div>
    <div class="col-md-2">
      <label class="form-label small fw-bold">Pagamento</label>
      <select name="pagamento" class="form-select form-select-sm">
        <option value="">Todos</option>
        <?php foreach ($formas as $k => $v): ?>
          <option value="<?= esc($k) ?>" <?= $pagamento === $k ? 'selected' : '' ?>><?= esc($v) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2">
      <label class="form-label small fw-bold">ID ou Operador</label>
      <input name="busca" class="form-control form-control-sm" value="<?= esc($busca) ?>">
    </div>
    <div class="col-md-2 d-grid">
      <button type="submit" class="btn btn-brand btn-sm">Filtrar</button>
    </div>
  </form>

  <div class="bg-white border rounded-4 p-3">
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead>
          <tr>
            <th>#</th>
            <th>Data</th>
            <th>Operador</th>
            <th>Pagamento</th>
            <th class="text-end">Total</th>
            <th class="text-end">Cupom</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($vendas as $v): ?>
            <tr>
              <td class="fw-bold">#<?= (int)$v['id'] ?></td>
              <td class="small"><?= esc(dataBr($v['criada_em'])) ?></td>
              <td><?= esc($v['operador']) ?></td>
              <td><span class="badge text-bg-light"><?= esc($formas[$v['forma_pagamento']] ?? $v['forma_pagamento']) ?></span></td>
              <td class="text-end fw-bold"><?= dinheiro($v['total']) ?></td>
              <td class="text-end"><a href="cupom.php?id=<?= (int)$v['id'] ?>" target="_blank" class="btn btn-outline-primary btn-sm">Imprimir</a></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$vendas): ?>
            <tr><td colspan="6" class="text-center text-muted py-4">Nenhuma venda registrada no período.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>
</body>
</html>
