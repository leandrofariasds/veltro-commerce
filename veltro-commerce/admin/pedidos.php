<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

if (empty($_SESSION['admin_id'])) {
    header('Location: index.php', true, 303);
    exit;
}

$statusLabels = [
    'AGUARDANDO_PAGAMENTO' => 'Aguardando pagamento',
    'PAGO'                 => 'Pagamento confirmado',
    'CONCLUIDO'            => 'Concluído / retirado',
    'CANCELADO'            => 'Cancelado',
];

$statusClasses = [
    'AGUARDANDO_PAGAMENTO' => 'text-bg-warning',
    'PAGO'                 => 'text-bg-info',
    'CONCLUIDO'            => 'text-bg-success',
    'CANCELADO'            => 'text-bg-secondary',
];

$csrf = csrfToken('csrf_pedidos_admin');
$mensagem = (string)($_SESSION['mensagem_pedidos'] ?? '');
$erro = (string)($_SESSION['erro_pedidos'] ?? '');
unset($_SESSION['mensagem_pedidos'], $_SESSION['erro_pedidos']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!verificarCsrf('csrf_pedidos_admin')) {
            throw new Exception('Sessão expirada. Atualize a página.');
        }

        $pedidoId = filter_var($_POST['pedido_id'] ?? null, FILTER_VALIDATE_INT);
        $acao = (string)($_POST['acao'] ?? '');

        if (!$pedidoId || $pedidoId < 1) {
            throw new Exception('Número do pedido inválido.');
        }
        if (!in_array($acao, ['confirmar_pagamento', 'concluir', 'cancelar'], true)) {
            throw new Exception('Ação não permitida.');
        }

        $pdo->beginTransaction();

        $lock = dbLock($pdo);
        $stmt = $pdo->prepare("SELECT id, situacao FROM pedidos_online WHERE id = ?$lock");
        $stmt->execute([$pedidoId]);
        $pedido = $stmt->fetch();

        if (!$pedido) {
            throw new Exception('Pedido não encontrado.');
        }

        $situacao = $pedido['situacao'];

        if ($acao === 'confirmar_pagamento') {
            if ($situacao !== 'AGUARDANDO_PAGAMENTO') {
                throw new Exception('Somente pedidos aguardando pagamento podem ser marcados como pagos.');
            }
            $pdo->prepare("UPDATE pedidos_online SET situacao = 'PAGO' WHERE id = ?")->execute([$pedidoId]);
            $mensagemOperacao = "Pagamento do pedido #$pedidoId confirmado.";
        } else {
            if (!in_array($situacao, ['AGUARDANDO_PAGAMENTO', 'PAGO'], true)) {
                throw new Exception('Este pedido já foi finalizado ou cancelado.');
            }

            $stmtItens = $pdo->prepare("SELECT produto_id, quantidade FROM pedido_online_itens WHERE pedido_id = ?");
            $stmtItens->execute([$pedidoId]);
            $itensPedido = $stmtItens->fetchAll();

            $lockProd = $pdo->prepare("SELECT id, estoque, estoque_reservado FROM produtos WHERE id = ?$lock");

            foreach ($itensPedido as $it) {
                $pid = (int)$it['produto_id'];
                $qtd = (float)$it['quantidade'];
                $lockProd->execute([$pid]);
                $prod = $lockProd->fetch();
                if (!$prod) {
                    continue;
                }

                $estoqueAtual = (float)$prod['estoque'];
                $reservadoAtual = (float)$prod['estoque_reservado'];
                $novoReservado = max(0, $reservadoAtual - $qtd);

                if ($acao === 'concluir') {
                    $novoEstoque = max(0, $estoqueAtual - $qtd);
                    $pdo->prepare("UPDATE produtos SET estoque = ?, estoque_reservado = ? WHERE id = ?")
                        ->execute([number_format($novoEstoque, 3, '.', ''), number_format($novoReservado, 3, '.', ''), $pid]);

                    $pdo->prepare(
                        "INSERT INTO movimentacoes_estoque (
                            produto_id, tipo, quantidade_anterior, quantidade_movimentada,
                            quantidade_final, origem, referencia, observacao
                        ) VALUES (?, 'SAIDA', ?, ?, ?, 'ONLINE', ?, ?)"
                    )->execute([
                        $pid,
                        number_format($estoqueAtual, 3, '.', ''),
                        number_format(-$qtd, 3, '.', ''),
                        number_format($novoEstoque, 3, '.', ''),
                        'PEDIDO-' . $pedidoId,
                        'Baixa por conclusão de pedido online',
                    ]);
                } else {
                    $pdo->prepare("UPDATE produtos SET estoque_reservado = ? WHERE id = ?")
                        ->execute([number_format($novoReservado, 3, '.', ''), $pid]);
                }
            }

            $novoStatus = $acao === 'concluir' ? 'CONCLUIDO' : 'CANCELADO';
            $pdo->prepare("UPDATE pedidos_online SET situacao = ? WHERE id = ?")->execute([$novoStatus, $pedidoId]);
            $mensagemOperacao = $acao === 'concluir'
                ? "Pedido #$pedidoId concluído e estoque baixado."
                : "Pedido #$pedidoId cancelado e reserva liberada.";
        }

        $pdo->commit();
        $_SESSION['mensagem_pedidos'] = $mensagemOperacao;
        header('Location: pedidos.php', true, 303);
        exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['erro_pedidos'] = $e instanceof PDOException ? 'Erro ao atualizar pedido.' : $e->getMessage();
        header('Location: pedidos.php', true, 303);
        exit;
    }
}

$filtroStatus = (string)($_GET['situacao'] ?? '');
$where = [];
$params = [];
if (array_key_exists($filtroStatus, $statusLabels)) {
    $where[] = 'situacao = ?';
    $params[] = $filtroStatus;
}
$sql = "SELECT * FROM pedidos_online " . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . " ORDER BY id DESC LIMIT 100";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$pedidos = $stmt->fetchAll();

$appName = appConfig('name', 'Veltro Commerce');
?>
<!doctype html>
<html lang="pt-br">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Pedidos Online | <?= esc($appName) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="../assets/css/style.css?v=1" rel="stylesheet">
</head>
<body class="bg-light">

<header class="py-3 text-white" style="background: var(--brand-dark);">
  <div class="container d-flex justify-content-between align-items-center flex-wrap gap-2">
    <a href="index.php" class="text-white text-decoration-none fw-bold fs-5">
      <i class="bi bi-arrow-left me-2"></i><?= esc($appName) ?> | Pedidos Online
    </a>
    <a href="index.php" class="btn btn-outline-light btn-sm">Voltar ao painel</a>
  </div>
</header>

<main class="container py-4">
  <?php if ($mensagem): ?><div class="alert alert-success"><?= esc($mensagem) ?></div><?php endif; ?>
  <?php if ($erro): ?><div class="alert alert-danger"><?= esc($erro) ?></div><?php endif; ?>

  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h1 class="h4 fw-bold mb-0">Gestão de Pedidos Online</h1>
    <form method="get" class="d-flex gap-2">
      <select name="situacao" class="form-select form-select-sm" onchange="this.form.submit()">
        <option value="">Todos os status</option>
        <?php foreach ($statusLabels as $k => $v): ?>
          <option value="<?= esc($k) ?>" <?= $filtroStatus === $k ? 'selected' : '' ?>><?= esc($v) ?></option>
        <?php endforeach; ?>
      </select>
    </form>
  </div>

  <div class="bg-white border rounded-4 p-3">
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead>
          <tr>
            <th>#</th>
            <th>Cliente</th>
            <th>Data</th>
            <th>Situação</th>
            <th class="text-end">Total</th>
            <th class="text-end">Ações</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($pedidos as $p):
            $badge = $statusClasses[$p['situacao']] ?? 'text-bg-secondary';
            $rotulo = $statusLabels[$p['situacao']] ?? $p['situacao'];
          ?>
            <tr>
              <td class="fw-bold">#<?= (int)$p['id'] ?></td>
              <td>
                <div class="fw-semibold"><?= esc($p['nome_cliente']) ?></div>
                <small class="text-muted"><?= esc($p['email']) ?> • <?= esc($p['telefone']) ?></small>
              </td>
              <td class="small"><?= esc(dataBr($p['criado_em'])) ?></td>
              <td><span class="badge <?= esc($badge) ?>"><?= esc($rotulo) ?></span></td>
              <td class="text-end fw-bold"><?= dinheiro($p['total']) ?></td>
              <td class="text-end">
                <div class="d-inline-flex gap-1">
                  <?php if ($p['situacao'] === 'AGUARDANDO_PAGAMENTO'): ?>
                    <form method="post" class="m-0">
                      <input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
                      <input type="hidden" name="pedido_id" value="<?= (int)$p['id'] ?>">
                      <input type="hidden" name="acao" value="confirmar_pagamento">
                      <button type="submit" class="btn btn-outline-info btn-sm">Confirmar Pag.</button>
                    </form>
                  <?php endif; ?>
                  <?php if (in_array($p['situacao'], ['AGUARDANDO_PAGAMENTO', 'PAGO'], true)): ?>
                    <form method="post" class="m-0">
                      <input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
                      <input type="hidden" name="pedido_id" value="<?= (int)$p['id'] ?>">
                      <input type="hidden" name="acao" value="concluir">
                      <button type="submit" class="btn btn-success btn-sm">Concluir</button>
                    </form>
                    <form method="post" class="m-0">
                      <input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
                      <input type="hidden" name="pedido_id" value="<?= (int)$p['id'] ?>">
                      <input type="hidden" name="acao" value="cancelar">
                      <button type="submit" class="btn btn-outline-danger btn-sm">Cancelar</button>
                    </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$pedidos): ?>
            <tr><td colspan="6" class="text-center text-muted py-4">Nenhum pedido encontrado.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
