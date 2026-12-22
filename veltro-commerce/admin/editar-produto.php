<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

if (empty($_SESSION['admin_id'])) {
    header('Location: index.php', true, 303);
    exit;
}

function valorDecimal($valor, int $casas = 2): string
{
    $valor = str_replace(',', '.', trim((string)$valor));
    if (!is_numeric($valor) || !is_finite((float)$valor)) {
        throw new Exception('Informe um valor numérico válido.');
    }
    $numero = (float)$valor;
    if ($numero < 0) {
        throw new Exception('Os valores não podem ser negativos.');
    }
    return number_format($numero, $casas, '.', '');
}

function prepararNovaImagem(): ?array
{
    if (!isset($_FILES['imagem'])) {
        return null;
    }
    $arquivo = $_FILES['imagem'];
    if (!isset($arquivo['error']) || is_array($arquivo['error'])) {
        throw new Exception('Envio de imagem inválido.');
    }
    if ($arquivo['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($arquivo['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Falha ao receber a imagem.');
    }
    if ((int)$arquivo['size'] < 1 || (int)$arquivo['size'] > 2 * 1024 * 1024) {
        throw new Exception('A imagem deve ter no máximo 2 MB.');
    }
    if (!is_uploaded_file($arquivo['tmp_name'])) {
        throw new Exception('Arquivo inválido.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($arquivo['tmp_name']);
    $tipos = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($tipos[$mime])) {
        throw new Exception('Use imagens JPG, PNG ou WEBP.');
    }

    return [
        'tmp' => $arquivo['tmp_name'],
        'nome' => bin2hex(random_bytes(16)) . '.' . $tipos[$mime],
    ];
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    header('Location: index.php', true, 303);
    exit;
}

$csrf = csrfToken('csrf_editar_produto');
$erro = '';
$mensagem = (string)($_SESSION['editar_produto_msg'] ?? '');
unset($_SESSION['editar_produto_msg']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!verificarCsrf('csrf_editar_produto')) {
            throw new Exception('Sessão expirada. Atualize a página.');
        }

        $acao = (string)($_POST['acao'] ?? 'salvar_produto');

        if ($acao === 'salvar_produto') {
            $sku = strtoupper(trim((string)($_POST['sku'] ?? '')));
            $nome = trim((string)($_POST['nome'] ?? ''));
            $categoriaId = filter_var($_POST['categoria_id'] ?? null, FILTER_VALIDATE_INT);
            $marca = trim((string)($_POST['marca'] ?? ''));
            $unidade = strtoupper(trim((string)($_POST['unidade'] ?? 'UN')));
            $descricao = trim((string)($_POST['descricao'] ?? ''));
            $precoVenda = valorDecimal($_POST['preco_venda'] ?? 0, 2);
            $precoCusto = valorDecimal($_POST['preco_custo'] ?? 0, 2);
            $estoqueMin = valorDecimal($_POST['estoque_minimo'] ?? 0, 3);
            $ativo = isset($_POST['ativo']) ? 1 : 0;

            if ($sku === '' || mb_strlen($nome) < 2 || !$categoriaId) {
                throw new Exception('Preencha os campos obrigatórios.');
            }

            $novaImagem = prepararNovaImagem();
            $caminhoImagem = null;
            if ($novaImagem) {
                $pasta = __DIR__ . '/../assets/img/produtos/';
                if (!is_dir($pasta)) {
                    mkdir($pasta, 0755, true);
                }
                if (!move_uploaded_file($novaImagem['tmp'], $pasta . $novaImagem['nome'])) {
                    throw new Exception('Não foi possível salvar a nova imagem.');
                }
                $caminhoImagem = 'assets/img/produtos/' . $novaImagem['nome'];
            }

            if ($caminhoImagem) {
                $stmt = $pdo->prepare(
                    "UPDATE produtos
                     SET codigo = ?, sku = ?, nome = ?, descricao = ?, categoria_id = ?, marca = ?,
                         preco_venda = ?, preco_custo = ?, estoque_minimo = ?, unidade = ?, imagem = ?, ativo = ?
                     WHERE id = ?"
                );
                $stmt->execute([
                    $sku, $sku, $nome, $descricao ?: null, $categoriaId, $marca ?: null,
                    $precoVenda, $precoCusto, $estoqueMin, $unidade ?: 'UN', $caminhoImagem, $ativo, $id,
                ]);
            } else {
                $stmt = $pdo->prepare(
                    "UPDATE produtos
                     SET codigo = ?, sku = ?, nome = ?, descricao = ?, categoria_id = ?, marca = ?,
                         preco_venda = ?, preco_custo = ?, estoque_minimo = ?, unidade = ?, ativo = ?
                     WHERE id = ?"
                );
                $stmt->execute([
                    $sku, $sku, $nome, $descricao ?: null, $categoriaId, $marca ?: null,
                    $precoVenda, $precoCusto, $estoqueMin, $unidade ?: 'UN', $ativo, $id,
                ]);
            }

            $_SESSION['editar_produto_msg'] = 'Produto atualizado com sucesso.';
            header('Location: editar-produto.php?id=' . $id, true, 303);
            exit;
        }

        if ($acao === 'adicionar_especificacao') {
            $carac = trim((string)($_POST['caracteristica'] ?? ''));
            $valor = trim((string)($_POST['valor'] ?? ''));
            $ordem = (int)($_POST['ordem'] ?? 0);

            if ($carac === '' || $valor === '') {
                throw new Exception('Informe característica e valor.');
            }

            $stmt = $pdo->prepare(
                "INSERT INTO produto_especificacoes (produto_id, caracteristica, valor, ordem)
                 VALUES (?, ?, ?, ?)"
            );
            $stmt->execute([$id, $carac, $valor, $ordem]);
            $_SESSION['editar_produto_msg'] = 'Especificação adicionada.';
            header('Location: editar-produto.php?id=' . $id, true, 303);
            exit;
        }

        if ($acao === 'remover_especificacao') {
            $specId = filter_var($_POST['spec_id'] ?? null, FILTER_VALIDATE_INT);
            if ($specId) {
                $pdo->prepare("DELETE FROM produto_especificacoes WHERE id = ? AND produto_id = ?")
                    ->execute([$specId, $id]);
            }
            $_SESSION['editar_produto_msg'] = 'Especificação removida.';
            header('Location: editar-produto.php?id=' . $id, true, 303);
            exit;
        }
    } catch (Throwable $e) {
        if ($e instanceof PDOException) {
            error_log($e->getMessage());
            $erro = 'Erro ao salvar no banco de dados.';
        } else {
            $erro = $e->getMessage();
        }
    }
}

$stmt = $pdo->prepare("SELECT * FROM produtos WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$produto = $stmt->fetch();

if (!$produto) {
    header('Location: index.php', true, 303);
    exit;
}

$categorias = $pdo->query("SELECT * FROM categorias ORDER BY nome ASC")->fetchAll();
$stmtSpec = $pdo->prepare("SELECT * FROM produto_especificacoes WHERE produto_id = ? ORDER BY ordem ASC, id ASC");
$stmtSpec->execute([$id]);
$especificacoes = $stmtSpec->fetchAll();

$imagemAtual = imagemProduto($produto['imagem'] ?? null, '../');
$appName = appConfig('name', 'Veltro Commerce');
?>
<!doctype html>
<html lang="pt-br">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Editar Produto | <?= esc($appName) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="../assets/css/style.css?v=1" rel="stylesheet">
</head>
<body class="bg-light">

<header class="py-3 text-white" style="background: var(--brand-dark);">
  <div class="container d-flex justify-content-between align-items-center">
    <a href="index.php" class="text-white text-decoration-none fw-bold fs-5">
      <i class="bi bi-arrow-left me-2"></i><?= esc($appName) ?> | Editar Produto
    </a>
    <a href="../loja/produto.php?id=<?= (int)$produto['id'] ?>" target="_blank" class="btn btn-outline-light btn-sm">Ver na loja</a>
  </div>
</header>

<main class="container py-4">
  <?php if ($mensagem): ?>
    <div class="alert alert-success"><?= esc($mensagem) ?></div>
  <?php endif; ?>
  <?php if ($erro): ?>
    <div class="alert alert-danger"><?= esc($erro) ?></div>
  <?php endif; ?>

  <div class="row g-4">
    <div class="col-lg-7">
      <div class="bg-white border rounded-4 p-4">
        <h1 class="h4 fw-bold mb-3">Dados do Produto #<?= (int)$produto['id'] ?></h1>
        <form method="post" enctype="multipart/form-data" class="row g-3">
          <input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
          <input type="hidden" name="acao" value="salvar_produto">

          <div class="col-md-4">
            <label class="form-label small fw-bold">SKU *</label>
            <input name="sku" class="form-control" value="<?= esc($produto['sku'] ?: $produto['codigo']) ?>" required>
          </div>
          <div class="col-md-8">
            <label class="form-label small fw-bold">Nome *</label>
            <input name="nome" class="form-control" value="<?= esc($produto['nome']) ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-bold">Categoria *</label>
            <select name="categoria_id" class="form-select" required>
              <?php foreach ($categorias as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= (int)$produto['categoria_id'] === (int)$c['id'] ? 'selected' : '' ?>>
                  <?= esc($c['nome']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-bold">Marca</label>
            <input name="marca" class="form-control" value="<?= esc((string)$produto['marca']) ?>">
          </div>
          <div class="col-md-2">
            <label class="form-label small fw-bold">Unidade</label>
            <input name="unidade" class="form-control" value="<?= esc($produto['unidade']) ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-bold">Preço de venda *</label>
            <input name="preco_venda" class="form-control" value="<?= number_format((float)$produto['preco_venda'], 2, ',', '') ?>" required>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-bold">Preço de custo</label>
            <input name="preco_custo" class="form-control" value="<?= number_format((float)$produto['preco_custo'], 2, ',', '') ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-bold">Estoque mínimo</label>
            <input name="estoque_minimo" class="form-control" value="<?= number_format((float)$produto['estoque_minimo'], 3, ',', '') ?>">
          </div>
          <div class="col-12">
            <label class="form-label small fw-bold">Descrição</label>
            <textarea name="descricao" rows="4" class="form-control"><?= esc((string)$produto['descricao']) ?></textarea>
          </div>
          <div class="col-md-8">
            <label class="form-label small fw-bold">Substituir imagem (JPG, PNG, WEBP até 2 MB)</label>
            <input name="imagem" type="file" accept=".jpg,.jpeg,.png,.webp" class="form-control">
          </div>
          <div class="col-md-4 d-flex align-items-end">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="ativo" id="ativo" <?= (int)$produto['ativo'] ? 'checked' : '' ?>>
              <label class="form-check-label fw-bold" for="ativo">Produto ativo no catálogo</label>
            </div>
          </div>
          <div class="col-12">
            <button type="submit" class="btn btn-brand px-4">Salvar alterações</button>
          </div>
        </form>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="bg-white border rounded-4 p-4 mb-4 text-center">
        <h2 class="h6 fw-bold text-muted mb-3">Imagem atual</h2>
        <?php if ($imagemAtual): ?>
          <img src="<?= esc($imagemAtual) ?>" alt="<?= esc($produto['nome']) ?>" style="max-height:180px;object-fit:contain;" class="img-fluid">
        <?php else: ?>
          <div class="text-muted py-4">Sem imagem cadastrada</div>
        <?php endif; ?>
      </div>

      <div class="bg-white border rounded-4 p-4">
        <h2 class="h5 fw-bold mb-3">Especificações técnicas</h2>
        <form method="post" class="row g-2 mb-3">
          <input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
          <input type="hidden" name="acao" value="adicionar_especificacao">
          <div class="col-5">
            <input name="caracteristica" class="form-control form-control-sm" placeholder="Ex.: Potência" required>
          </div>
          <div class="col-5">
            <input name="valor" class="form-control form-control-sm" placeholder="Ex.: 650W" required>
          </div>
          <div class="col-2 d-grid">
            <button type="submit" class="btn btn-brand btn-sm">+</button>
          </div>
        </form>

        <table class="table table-sm align-middle mb-0">
          <tbody>
            <?php foreach ($especificacoes as $spec): ?>
              <tr>
                <td class="fw-semibold small"><?= esc($spec['caracteristica']) ?></td>
                <td class="small"><?= esc($spec['valor']) ?></td>
                <td class="text-end">
                  <form method="post" class="m-0">
                    <input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
                    <input type="hidden" name="acao" value="remover_especificacao">
                    <input type="hidden" name="spec_id" value="<?= (int)$spec['id'] ?>">
                    <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2">&times;</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$especificacoes): ?>
              <tr><td colspan="3" class="text-muted small">Nenhuma especificação adicionada.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
