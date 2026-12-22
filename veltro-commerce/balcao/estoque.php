<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

if (empty($_SESSION['admin_id'])) {
    header('Location: ../admin/index.php', true, 303);
    exit;
}

function quantidadeValida($valor): ?string
{
    $valor = str_replace(',', '.', trim((string)$valor));
    if (!preg_match('/^\d{1,9}(\.\d{1,3})?$/', $valor) || (float)$valor > 999999999) {
        return null;
    }
    return number_format((float)$valor, 3, '.', '');
}

$csrf = csrfToken('csrf_estoque');
$erro = '';
$mensagem = (string)($_SESSION['estoque_mensagem'] ?? '');
unset($_SESSION['estoque_mensagem']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!verificarCsrf('csrf_estoque')) {
            throw new Exception('Sessão expirada. Atualize a página.');
        }

        $produtoId = filter_var($_POST['produto_id'] ?? null, FILTER_VALIDATE_INT);
        $tipo = (string)($_POST['tipo'] ?? '');
        $valor = quantidadeValida($_POST['quantidade'] ?? '');
        $motivo = trim((string)($_POST['motivo'] ?? ''));

        if (!$produtoId || $produtoId < 1) {
            throw new Exception('Selecione um produto válido.');
        }
        if (!in_array($tipo, ['ENTRADA', 'SAIDA', 'AJUSTE'], true)) {
            throw new Exception('Tipo de movimentação inválido.');
        }
        if ($valor === null) {
            throw new Exception('Quantidade inválida.');
        }
        if ($motivo === '' || mb_strlen($motivo) > 500) {
            throw new Exception('Informe um motivo de até 500 caracteres.');
        }
        if ($tipo !== 'AJUSTE' && (float)$valor <= 0) {
            throw new Exception('A quantidade deve ser maior que zero.');
        }

        $pdo->beginTransaction();

        $lock = dbLock($pdo);
        $consulta = $pdo->prepare("SELECT id, nome, estoque, estoque_reservado FROM produtos WHERE id = ?$lock");
        $consulta->execute([$produtoId]);
        $produto = $consulta->fetch();

        if (!$produto) {
            throw new Exception('Produto não encontrado.');
        }

        $anterior = (float)$produto['estoque'];
        $reservado = (float)$produto['estoque_reservado'];
        $quantidade = (float)$valor;

        $novo = match ($tipo) {
            'ENTRADA' => $anterior + $quantidade,
            'SAIDA'   => $anterior - $quantidade,
            default   => $quantidade,
        };
        $novo = round($novo, 3);
        $diferenca = round($novo - $anterior, 3);

        if ($novo < 0) {
            throw new Exception('Estoque não pode ficar negativo.');
        }
        if ($novo < $reservado) {
            throw new Exception('O saldo final não pode ser menor que o estoque reservado.');
        }
        if (abs($diferenca) < 0.0001) {
            throw new Exception('A movimentação não altera o saldo.');
        }

        $pdo->prepare("UPDATE produtos SET estoque = ? WHERE id = ?")
            ->execute([number_format($novo, 3, '.', ''), $produtoId]);

        $pdo->prepare(
            "INSERT INTO movimentacoes_estoque (
                produto_id, tipo, quantidade_anterior, quantidade_movimentada,
                quantidade_final, origem, referencia, observacao
            ) VALUES (?, ?, ?, ?, ?, 'BALCAO', ?, ?)"
        )->execute([
            $produtoId,
            $tipo,
            number_format($anterior, 3, '.', ''),
            number_format($diferenca, 3, '.', ''),
            number_format($novo, 3, '.', ''),
            'OPERADOR-' . (int)$_SESSION['admin_id'],
            $motivo,
        ]);

        $pdo->commit();
        $_SESSION['estoque_mensagem'] = 'Movimentação registrada com sucesso.';
        header('Location: estoque.php', true, 303);
        exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $erro = $e instanceof PDOException ? 'Erro ao atualizar estoque.' : $e->getMessage();
    }
}

$produtos = $pdo->query("SELECT id, sku, nome, estoque, estoque_reservado FROM produtos ORDER BY nome ASC")->fetchAll();
$movimentacoes = $pdo->query(
    "SELECT m.*, p.nome AS produto_nome, p.sku
     FROM movimentacoes_estoque m
     JOIN produtos p ON p.id = m.produto_id
     ORDER BY m.id DESC
     LIMIT 50"
)->fetchAll();

$appName = appConfig('name', 'Veltro Commerce');
?>
<!doctype html>
<html lang="pt-br">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Controle de Estoque | <?= esc($appName) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="../assets/css/style.css?v=1" rel="stylesheet">
</head>
<body class="bg-light">

<header class="py-3 text-white" style="background: var(--brand-dark);">
  <div class="container d-flex justify-content-between align-items-center flex-wrap gap-2">
    <a href="index.php" class="text-white text-decoration-none fw-bold fs-5">
      <i class="bi bi-boxes me-2"></i><?= esc($appName) ?> | Controle de Estoque
    </a>
    <a href="index.php" class="btn btn-outline-light btn-sm">Voltar ao PDV</a>
  </div>
</header>

<main class="container py-4">
  <?php if ($mensagem): ?><div class="alert alert-success"><?= esc($mensagem) ?></div><?php endif; ?>
  <?php if ($erro): ?><div class="alert alert-danger"><?= esc($erro) ?></div><?php endif; ?>

  <div class="row g-4">
    <div class="col-lg-4">
      <div class="bg-white border rounded-4 p-4">
        <h1 class="h5 fw-bold mb-3">Nova Movimentação</h1>
        <form method="post" class="vstack gap-3">
          <input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
          <div>
            <label class="form-label small fw-bold">Produto</label>
            <select name="produto_id" class="form-select form-select-sm" required>
              <option value="">Selecione...</option>
              <?php foreach ($produtos as $p): ?>
                <option value="<?= (int)$p['id'] ?>">
                  <?= esc($p['sku']) ?> — <?= esc($p['nome']) ?> (Saldo: <?= qtdBr($p['estoque']) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label class="form-label small fw-bold">Tipo</label>
            <select name="tipo" class="form-select form-select-sm" required>
              <option value="ENTRADA">Entrada (+)</option>
              <option value="SAIDA">Saída (-)</option>
              <option value="AJUSTE">Ajuste (novo saldo)</option>
            </select>
          </div>
          <div>
            <label class="form-label small fw-bold">Quantidade</label>
            <input name="quantidade" class="form-control form-control-sm" placeholder="Ex.: 10" required>
          </div>
          <div>
            <label class="form-label small fw-bold">Motivo</label>
            <input name="motivo" class="form-control form-control-sm" placeholder="Ex.: Reposição de fornecedor" required>
          </div>
          <button type="submit" class="btn btn-brand">Registrar movimentação</button>
        </form>
      </div>
    </div>

    <div class="col-lg-8">
      <div class="bg-white border rounded-4 p-4">
        <h2 class="h5 fw-bold mb-3">Últimas Movimentações</h2>
        <div class="table-responsive">
          <table class="table table-sm align-middle mb-0">
            <thead>
              <tr>
                <th>Data</th>
                <th>Produto</th>
                <th>Tipo</th>
                <th class="text-end">Mov.</th>
                <th class="text-end">Saldo final</th>
                <th>Motivo</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($movimentacoes as $m): ?>
                <tr>
                  <td class="small"><?= esc(dataBr($m['criado_em'])) ?></td>
                  <td>
                    <div class="fw-semibold small"><?= esc($m['produto_nome']) ?></div>
                    <small class="text-muted"><?= esc($m['sku']) ?></small>
                  </td>
                  <td><span class="badge text-bg-light"><?= esc($m['tipo']) ?></span></td>
                  <td class="text-end small"><?= qtdBr($m['quantidade_movimentada']) ?></td>
                  <td class="text-end fw-semibold small"><?= qtdBr($m['quantidade_final']) ?></td>
                  <td class="small text-muted"><?= esc((string)$m['observacao']) ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$movimentacoes): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">Nenhuma movimentação registrada.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</main>
</body>
</html>
