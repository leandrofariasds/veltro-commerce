<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

if (empty($_SESSION['admin_id'])) {
    header('Location: ../admin/index.php', true, 303);
    exit;
}

$csrf = csrfToken('csrf_balcao');
$erro = '';
$sucesso = $_SESSION['venda_sucesso'] ?? null;
unset($_SESSION['venda_sucesso']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!verificarCsrf('csrf_balcao')) {
            throw new Exception('Sessão inválida. Atualize a página.');
        }

        $itens = json_decode((string)($_POST['itens'] ?? ''), true);
        if (!is_array($itens) || !$itens) {
            throw new Exception('Adicione produtos à venda.');
        }

        $formas = ['DINHEIRO', 'PIX', 'CARTAO', 'OUTRO'];
        $pagamento = (string)($_POST['pagamento'] ?? '');
        if (!in_array($pagamento, $formas, true)) {
            throw new Exception('Forma de pagamento inválida.');
        }

        $quantidades = [];
        foreach ($itens as $item) {
            if (!is_array($item) || !isset($item['id'], $item['quantidade'])) {
                throw new Exception('Item inválido.');
            }
            $id = filter_var($item['id'], FILTER_VALIDATE_INT);
            $qtd = filter_var($item['quantidade'], FILTER_VALIDATE_INT);
            if ($id === false || $id <= 0 || $qtd === false || $qtd <= 0 || $qtd > 100000) {
                throw new Exception('Quantidade inválida.');
            }
            $quantidades[$id] = ($quantidades[$id] ?? 0) + $qtd;
            if ($quantidades[$id] > 100000) {
                throw new Exception('Quantidade muito elevada.');
            }
        }

        ksort($quantidades, SORT_NUMERIC);
        $pdo->beginTransaction();

        $itensConfirmados = [];
        $totalCentavos = 0;

        $lock = dbLock($pdo);
        $consulta = $pdo->prepare(
            "SELECT id, sku, nome, preco_venda, estoque, estoque_reservado, ativo
             FROM produtos
             WHERE id = ?$lock"
        );

        foreach ($quantidades as $id => $qtd) {
            $consulta->execute([$id]);
            $produto = $consulta->fetch();

            if (!$produto || !(int)$produto['ativo']) {
                throw new Exception('Um produto foi removido ou desativado.');
            }

            $disponivel = (float)$produto['estoque'] - (float)$produto['estoque_reservado'];
            if ($disponivel < $qtd) {
                throw new Exception('Estoque insuficiente para: ' . $produto['nome']);
            }

            $preco = (int)round((float)$produto['preco_venda'] * 100);
            $linha = $preco * $qtd;
            $totalCentavos += $linha;

            $itensConfirmados[] = [
                'produto' => $produto,
                'qtd'     => $qtd,
                'preco'   => $preco,
                'linha'   => $linha,
            ];
        }

        $totalDecimal = number_format($totalCentavos / 100, 2, '.', '');
        $stmtVenda = $pdo->prepare(
            "INSERT INTO vendas (administrador_id, origem, forma_pagamento, subtotal, total, observacao)
             VALUES (?, 'BALCAO', ?, ?, ?, 'Venda presencial')"
        );
        $stmtVenda->execute([(int)$_SESSION['admin_id'], $pagamento, $totalDecimal, $totalDecimal]);
        $vendaId = (int)$pdo->lastInsertId();

        $stmtItem = $pdo->prepare(
            "INSERT INTO venda_itens (venda_id, produto_id, sku, descricao, quantidade, preco_unitario, total)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmtBaixa = $pdo->prepare("UPDATE produtos SET estoque = estoque - ? WHERE id = ?");
        $stmtMov = $pdo->prepare(
            "INSERT INTO movimentacoes_estoque (
                produto_id, tipo, quantidade_anterior, quantidade_movimentada,
                quantidade_final, origem, referencia, observacao
            ) VALUES (?, 'SAIDA', ?, ?, ?, 'BALCAO', ?, 'Venda presencial')"
        );

        foreach ($itensConfirmados as $ic) {
            $p = $ic['produto'];
            $qtd = $ic['qtd'];
            $anterior = (float)$p['estoque'];
            $final = max(0, $anterior - $qtd);

            $stmtItem->execute([
                $vendaId,
                (int)$p['id'],
                $p['sku'] ?: '',
                $p['nome'],
                $qtd,
                number_format($ic['preco'] / 100, 2, '.', ''),
                number_format($ic['linha'] / 100, 2, '.', ''),
            ]);

            $stmtBaixa->execute([$qtd, (int)$p['id']]);
            $stmtMov->execute([
                (int)$p['id'],
                number_format($anterior, 3, '.', ''),
                number_format(-$qtd, 3, '.', ''),
                number_format($final, 3, '.', ''),
                'VENDA-' . $vendaId,
            ]);
        }

        $pdo->commit();
        $_SESSION['venda_sucesso'] = $vendaId;
        header('Location: index.php', true, 303);
        exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $erro = $e instanceof PDOException ? 'Erro ao registrar venda.' : $e->getMessage();
    }
}

$produtos = $pdo->query(
    "SELECT id, sku, nome, preco_venda, estoque, estoque_reservado
     FROM produtos
     WHERE ativo = 1 AND estoque > estoque_reservado
     ORDER BY nome ASC"
)->fetchAll();

$appName = appConfig('name', 'Veltro Commerce');
?>
<!doctype html>
<html lang="pt-br">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>PDV Balcão | <?= esc($appName) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="../assets/css/style.css?v=1" rel="stylesheet">
</head>
<body class="bg-light">

<header class="py-3 text-white" style="background: var(--brand-dark);">
  <div class="container d-flex justify-content-between align-items-center flex-wrap gap-2">
    <a href="../admin/index.php" class="text-white text-decoration-none fw-bold fs-5">
      <i class="bi bi-cash-register me-2"></i><?= esc($appName) ?> | PDV Balcão
    </a>
    <div class="d-flex gap-2">
      <a href="vendas.php" class="btn btn-outline-light btn-sm">Histórico de Vendas</a>
      <a href="estoque.php" class="btn btn-outline-light btn-sm">Estoque</a>
      <a href="../admin/index.php" class="btn btn-outline-light btn-sm">Admin</a>
    </div>
  </div>
</header>

<main class="container py-4">
  <?php if ($sucesso): ?>
    <div class="alert alert-success d-flex justify-content-between align-items-center flex-wrap gap-2">
      <span><strong>Venda #<?= (int)$sucesso ?> registrada!</strong> Estoque atualizado.</span>
      <a href="cupom.php?id=<?= (int)$sucesso ?>" target="_blank" class="btn btn-success btn-sm">
        <i class="bi bi-printer me-1"></i> Imprimir Cupom
      </a>
    </div>
  <?php endif; ?>
  <?php if ($erro): ?>
    <div class="alert alert-danger"><?= esc($erro) ?></div>
  <?php endif; ?>

  <div class="row g-4">
    <div class="col-lg-7">
      <div class="bg-white border rounded-4 p-4">
        <h1 class="h5 fw-bold mb-3">Selecionar Produtos</h1>
        <input id="filtro-pdv" type="search" class="form-control mb-3" placeholder="Filtrar por nome ou SKU...">
        <div class="table-responsive" style="max-height:460px;overflow:auto;">
          <table class="table table-sm table-hover align-middle" id="tabela-produtos">
            <thead>
              <tr>
                <th>SKU</th>
                <th>Produto</th>
                <th class="text-end">Disponível</th>
                <th class="text-end">Preço</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($produtos as $p):
                $disp = (int)floor((float)$p['estoque'] - (float)$p['estoque_reservado']);
              ?>
                <tr data-busca="<?= esc(mb_strtolower($p['sku'] . ' ' . $p['nome'])) ?>">
                  <td class="small text-muted"><?= esc($p['sku']) ?></td>
                  <td class="fw-semibold"><?= esc($p['nome']) ?></td>
                  <td class="text-end"><?= $disp ?></td>
                  <td class="text-end"><?= dinheiro($p['preco_venda']) ?></td>
                  <td class="text-end">
                    <button type="button"
                            class="btn btn-brand btn-sm btn-add-pdv"
                            data-id="<?= (int)$p['id'] ?>"
                            data-nome="<?= esc($p['nome']) ?>"
                            data-preco="<?= (float)$p['preco_venda'] ?>"
                            data-max="<?= $disp ?>">
                      <i class="bi bi-plus-lg"></i>
                    </button>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$produtos): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">Nenhum produto disponível para venda.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-lg-5">
      <form method="post" id="form-pdv" class="bg-white border rounded-4 p-4">
        <input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
        <input type="hidden" name="itens" id="input-itens" value="[]">

        <h2 class="h5 fw-bold mb-3">Cupom da Venda</h2>
        <div id="lista-itens" class="vstack gap-2 mb-3">
          <div class="text-muted small text-center py-4">Nenhum item adicionado ainda.</div>
        </div>

        <hr>
        <div class="d-flex justify-content-between fs-4 fw-bold mb-3">
          <span>Total</span>
          <span id="total-pdv">R$ 0,00</span>
        </div>

        <div class="mb-3">
          <label class="form-label fw-bold small">Forma de pagamento</label>
          <select name="pagamento" class="form-select" required>
            <option value="PIX">Pix</option>
            <option value="DINHEIRO">Dinheiro</option>
            <option value="CARTAO">Cartão</option>
            <option value="OUTRO">Outro</option>
          </select>
        </div>

        <button type="submit" class="btn btn-brand w-100 py-2">Finalizar Venda</button>
      </form>
    </div>
  </div>
</main>

<script>
(function () {
  const carrinho = new Map();
  const filtro = document.getElementById('filtro-pdv');
  const lista = document.getElementById('lista-itens');
  const totalEl = document.getElementById('total-pdv');
  const inputItens = document.getElementById('input-itens');

  function formatar(valor) {
    return 'R$ ' + valor.toFixed(2).replace('.', ',');
  }

  function render() {
    lista.innerHTML = '';
    let total = 0;
    const payload = [];

    if (carrinho.size === 0) {
      lista.innerHTML = '<div class="text-muted small text-center py-4">Nenhum item adicionado ainda.</div>';
      totalEl.textContent = 'R$ 0,00';
      inputItens.value = '[]';
      return;
    }

    carrinho.forEach((item) => {
      const sub = item.preco * item.quantidade;
      total += sub;
      payload.push({ id: item.id, quantidade: item.quantidade });

      const row = document.createElement('div');
      row.className = 'd-flex justify-content-between align-items-center border-bottom pb-2 gap-2';
      row.innerHTML = `
        <div>
          <div class="fw-semibold small">${item.nome}</div>
          <small class="text-muted">${item.quantidade} x ${formatar(item.preco)}</small>
        </div>
        <div class="d-flex align-items-center gap-2">
          <strong class="small">${formatar(sub)}</strong>
          <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2" data-rem="${item.id}">&times;</button>
        </div>
      `;
      lista.appendChild(row);
    });

    totalEl.textContent = formatar(total);
    inputItens.value = JSON.stringify(payload);
  }

  document.querySelectorAll('.btn-add-pdv').forEach((btn) => {
    btn.addEventListener('click', () => {
      const id = parseInt(btn.dataset.id, 10);
      const nome = btn.dataset.nome;
      const preco = parseFloat(btn.dataset.preco);
      const max = parseInt(btn.dataset.max, 10);
      const atual = carrinho.get(id) || { id, nome, preco, quantidade: 0 };
      if (atual.quantidade + 1 > max) {
        alert('Quantidade máxima disponível atingida.');
        return;
      }
      atual.quantidade += 1;
      carrinho.set(id, atual);
      render();
    });
  });

  lista.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-rem]');
    if (!btn) return;
    carrinho.delete(parseInt(btn.dataset.rem, 10));
    render();
  });

  filtro.addEventListener('input', () => {
    const termo = filtro.value.trim().toLowerCase();
    document.querySelectorAll('#tabela-produtos tbody tr[data-busca]').forEach((tr) => {
      tr.style.display = tr.dataset.busca.includes(termo) ? '' : 'none';
    });
  });
})();
</script>
</body>
</html>
