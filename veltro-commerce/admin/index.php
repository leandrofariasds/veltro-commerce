<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

function numeroDecimal($valor): float
{
    $valor = str_replace(',', '.', trim((string)$valor));
    if (!is_numeric($valor) || !is_finite((float)$valor)) {
        throw new Exception('Número inválido.');
    }
    return (float)$valor;
}

function prepararImagem(): ?array
{
    if (!isset($_FILES['imagem'])) {
        return null;
    }
    $img = $_FILES['imagem'];
    if (!isset($img['error']) || is_array($img['error'])) {
        throw new Exception('Envio de imagem inválido.');
    }
    if ($img['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($img['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Erro no envio da imagem.');
    }
    if ((int)$img['size'] <= 0 || (int)$img['size'] > 2 * 1024 * 1024) {
        throw new Exception('A imagem deve ter até 2 MB.');
    }
    if (!is_uploaded_file($img['tmp_name'])) {
        throw new Exception('Arquivo inválido.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($img['tmp_name']);
    $tipos = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($tipos[$mime])) {
        throw new Exception('Use imagens JPG, PNG ou WEBP.');
    }

    $dim = @getimagesize($img['tmp_name']);
    if ($dim === false || $dim[0] < 1 || $dim[1] < 1 || $dim[0] > 6000 || $dim[1] > 6000) {
        throw new Exception('Dimensões de imagem inválidas.');
    }

    return [
        'temporario' => $img['tmp_name'],
        'nome'       => bin2hex(random_bytes(16)) . '.' . $tipos[$mime],
    ];
}

function salvarImagem(array $imagem): string
{
    $pasta = __DIR__ . '/../assets/img/produtos/';
    if (!is_dir($pasta) && !mkdir($pasta, 0755, true) && !is_dir($pasta)) {
        throw new Exception('Não foi possível criar a pasta de imagens.');
    }
    $destino = $pasta . $imagem['nome'];
    if (!move_uploaded_file($imagem['temporario'], $destino)) {
        throw new Exception('Não foi possível salvar a imagem.');
    }
    return 'assets/img/produtos/' . $imagem['nome'];
}

$csrf = csrfToken('csrf_admin');
$erro = '';
$mensagem = (string)($_SESSION['admin_msg'] ?? '');
unset($_SESSION['admin_msg']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!verificarCsrf('csrf_admin')) {
            throw new Exception('Sessão expirada. Atualize a página.');
        }

        $acao = (string)($_POST['acao'] ?? '');

        if ($acao === 'login') {
            $email = trim((string)($_POST['email'] ?? ''));
            $senha = (string)($_POST['senha'] ?? '');

            $stmt = $pdo->prepare("SELECT id, nome, email, senha_hash FROM administradores WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $admin = $stmt->fetch();

            if (!$admin || !password_verify($senha, (string)$admin['senha_hash'])) {
                throw new Exception('E-mail ou senha inválidos.');
            }

            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int)$admin['id'];
            $_SESSION['admin_nome'] = $admin['nome'];
            $_SESSION['admin_email'] = $admin['email'];
            header('Location: index.php', true, 303);
            exit;
        }

        if (empty($_SESSION['admin_id'])) {
            throw new Exception('Faça login como administrador.');
        }

        if ($acao === 'criar_categoria') {
            $nomeCat = trim((string)($_POST['nome_categoria'] ?? ''));
            if (mb_strlen($nomeCat) < 2 || mb_strlen($nomeCat) > 100) {
                throw new Exception('Informe um nome de categoria válido.');
            }
            $stmt = $pdo->prepare("INSERT INTO categorias (nome, ativo) VALUES (?, 1)");
            $stmt->execute([$nomeCat]);
            $_SESSION['admin_msg'] = 'Categoria cadastrada com sucesso.';
            header('Location: index.php', true, 303);
            exit;
        }

        if ($acao === 'alternar_categoria') {
            $catId = filter_var($_POST['categoria_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$catId || $catId < 1) {
                throw new Exception('Categoria inválida.');
            }
            $pdo->prepare("UPDATE categorias SET ativo = 1 - ativo WHERE id = ?")->execute([$catId]);
            $_SESSION['admin_msg'] = 'Status da categoria atualizado.';
            header('Location: index.php', true, 303);
            exit;
        }

        if ($acao === 'criar_produto') {
            $sku = strtoupper(trim((string)($_POST['sku'] ?? '')));
            $nome = trim((string)($_POST['nome'] ?? ''));
            $categoriaId = filter_var($_POST['categoria_id'] ?? null, FILTER_VALIDATE_INT);
            $marca = trim((string)($_POST['marca'] ?? ''));
            $unidade = strtoupper(trim((string)($_POST['unidade'] ?? 'UN')));
            $descricao = trim((string)($_POST['descricao'] ?? ''));
            $precoVenda = numeroDecimal($_POST['preco_venda'] ?? 0);
            $precoCusto = numeroDecimal($_POST['preco_custo'] ?? 0);
            $estoque = numeroDecimal($_POST['estoque'] ?? 0);
            $estoqueMin = numeroDecimal($_POST['estoque_minimo'] ?? 0);

            if ($sku === '' || mb_strlen($sku) > 50) {
                throw new Exception('Informe um SKU válido (até 50 caracteres).');
            }
            if (mb_strlen($nome) < 2 || mb_strlen($nome) > 200) {
                throw new Exception('Informe o nome do produto.');
            }
            if (!$categoriaId || $categoriaId < 1) {
                throw new Exception('Selecione uma categoria.');
            }
            if ($precoVenda < 0 || $precoCusto < 0 || $estoque < 0 || $estoqueMin < 0) {
                throw new Exception('Valores numéricos não podem ser negativos.');
            }

            $imagemInfo = prepararImagem();
            $caminhoImagem = $imagemInfo ? salvarImagem($imagemInfo) : null;

            $stmt = $pdo->prepare(
                "INSERT INTO produtos (
                    codigo, sku, nome, descricao, categoria_id, marca,
                    preco_venda, preco_custo, estoque, estoque_minimo, unidade, imagem, ativo
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)"
            );
            $stmt->execute([
                $sku,
                $sku,
                $nome,
                $descricao ?: null,
                $categoriaId,
                $marca ?: null,
                number_format($precoVenda, 2, '.', ''),
                number_format($precoCusto, 2, '.', ''),
                number_format($estoque, 3, '.', ''),
                number_format($estoqueMin, 3, '.', ''),
                $unidade ?: 'UN',
                $caminhoImagem,
            ]);

            $_SESSION['admin_msg'] = 'Produto cadastrado com sucesso.';
            header('Location: index.php', true, 303);
            exit;
        }

        if ($acao === 'alternar_produto') {
            $prodId = filter_var($_POST['produto_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$prodId || $prodId < 1) {
                throw new Exception('Produto inválido.');
            }
            $pdo->prepare("UPDATE produtos SET ativo = 1 - ativo WHERE id = ?")->execute([$prodId]);
            $_SESSION['admin_msg'] = 'Status do produto atualizado.';
            header('Location: index.php', true, 303);
            exit;
        }

        throw new Exception('Ação desconhecida.');
    } catch (Throwable $e) {
        if ($e instanceof PDOException) {
            error_log($e->getMessage());
            $erro = 'Erro no banco de dados (verifique se o SKU ou categoria já existem).';
        } else {
            $erro = $e->getMessage();
        }
    }
}

$autenticado = !empty($_SESSION['admin_id']);
$appName = appConfig('name', 'Veltro Commerce');
$categorias = [];
$produtos = [];
$stats = ['produtos' => 0, 'categorias' => 0, 'pedidos_pendentes' => 0, 'baixo_estoque' => 0];

if ($autenticado) {
    $categorias = $pdo->query("SELECT * FROM categorias ORDER BY nome ASC")->fetchAll();
    $produtos = $pdo->query(
        "SELECT p.*, c.nome AS categoria
         FROM produtos p
         LEFT JOIN categorias c ON c.id = p.categoria_id
         ORDER BY p.id DESC
         LIMIT 200"
    )->fetchAll();

    $stats['produtos'] = (int)$pdo->query("SELECT COUNT(*) FROM produtos WHERE ativo = 1")->fetchColumn();
    $stats['categorias'] = (int)$pdo->query("SELECT COUNT(*) FROM categorias WHERE ativo = 1")->fetchColumn();
    $stats['pedidos_pendentes'] = (int)$pdo->query("SELECT COUNT(*) FROM pedidos_online WHERE situacao IN ('AGUARDANDO_PAGAMENTO', 'PAGO')")->fetchColumn();
    $stats['baixo_estoque'] = (int)$pdo->query("SELECT COUNT(*) FROM produtos WHERE ativo = 1 AND estoque <= estoque_minimo")->fetchColumn();
}
?>
<!doctype html>
<html lang="pt-br">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Painel Administrativo | <?= esc($appName) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="../assets/css/style.css?v=1" rel="stylesheet">
</head>
<body class="bg-light">

<header class="py-3 text-white" style="background: var(--brand-dark);">
  <div class="container d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div class="d-flex align-items-center gap-3">
      <a href="../index.php" class="text-white text-decoration-none fw-bold fs-5">
        <i class="bi bi-hexagon-fill text-info me-2"></i><?= esc($appName) ?> | Admin
      </a>
    </div>
    <?php if ($autenticado): ?>
      <div class="d-flex flex-wrap gap-2 align-items-center">
        <a href="pedidos.php" class="btn btn-outline-light btn-sm"><i class="bi bi-receipt me-1"></i>Pedidos Online</a>
        <a href="../balcao/index.php" class="btn btn-outline-light btn-sm"><i class="bi bi-cash-register me-1"></i>PDV Balcão</a>
        <a href="../balcao/estoque.php" class="btn btn-outline-light btn-sm"><i class="bi bi-boxes me-1"></i>Estoque</a>
        <a href="../balcao/vendas.php" class="btn btn-outline-light btn-sm"><i class="bi bi-graph-up me-1"></i>Vendas</a>
        <a href="logout.php" class="btn btn-danger btn-sm">Sair</a>
      </div>
    <?php endif; ?>
  </div>
</header>

<main class="container py-4">
  <?php if ($mensagem): ?>
    <div class="alert alert-success"><?= esc($mensagem) ?></div>
  <?php endif; ?>
  <?php if ($erro): ?>
    <div class="alert alert-danger"><?= esc($erro) ?></div>
  <?php endif; ?>

  <?php if (!$autenticado): ?>
    <div class="row justify-content-center py-4">
      <div class="col-md-6 col-lg-4">
        <div class="bg-white border rounded-4 p-4 shadow-sm">
          <h1 class="h4 fw-bold mb-3 text-center">Acesso Administrativo</h1>
          <form method="post" class="vstack gap-3">
            <input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
            <input type="hidden" name="acao" value="login">
            <div>
              <label for="email" class="form-label small fw-bold">E-mail</label>
              <input id="email" name="email" type="email" class="form-control" required>
            </div>
            <div>
              <label for="senha" class="form-label small fw-bold">Senha</label>
              <input id="senha" name="senha" type="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-brand w-100">Entrar no painel</button>
          </form>
          <div class="mt-3 text-center">
            <a href="../index.php" class="small text-decoration-none">Voltar para a loja</a>
          </div>
        </div>
      </div>
    </div>
  <?php else: ?>
    <div class="row g-3 mb-4">
      <div class="col-6 col-lg-3">
        <div class="bg-white border rounded-4 p-3">
          <small class="text-muted">Produtos ativos</small>
          <div class="fs-4 fw-bold"><?= $stats['produtos'] ?></div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="bg-white border rounded-4 p-3">
          <small class="text-muted">Categorias ativas</small>
          <div class="fs-4 fw-bold"><?= $stats['categorias'] ?></div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="bg-white border rounded-4 p-3">
          <small class="text-muted">Pedidos em aberto</small>
          <div class="fs-4 fw-bold text-primary"><?= $stats['pedidos_pendentes'] ?></div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="bg-white border rounded-4 p-3">
          <small class="text-muted">Estoque baixo</small>
          <div class="fs-4 fw-bold text-danger"><?= $stats['baixo_estoque'] ?></div>
        </div>
      </div>
    </div>

    <div class="row g-4">
      <div class="col-lg-4">
        <div class="bg-white border rounded-4 p-4 mb-4">
          <h2 class="h5 fw-bold mb-3">Nova Categoria</h2>
          <form method="post" class="d-flex gap-2">
            <input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
            <input type="hidden" name="acao" value="criar_categoria">
            <input name="nome_categoria" class="form-control form-control-sm" placeholder="Nome da categoria" required>
            <button type="submit" class="btn btn-brand btn-sm">Criar</button>
          </form>

          <hr>
          <div class="vstack gap-2" style="max-height:220px;overflow:auto;">
            <?php foreach ($categorias as $c): ?>
              <div class="d-flex justify-content-between align-items-center small border-bottom pb-1">
                <span class="<?= (int)$c['ativo'] ? '' : 'text-decoration-line-through text-muted' ?>"><?= esc($c['nome']) ?></span>
                <form method="post" class="m-0">
                  <input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
                  <input type="hidden" name="acao" value="alternar_categoria">
                  <input type="hidden" name="categoria_id" value="<?= (int)$c['id'] ?>">
                  <button type="submit" class="btn btn-link btn-sm p-0 text-decoration-none">
                    <?= (int)$c['ativo'] ? 'Desativar' : 'Ativar' ?>
                  </button>
                </form>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="bg-white border rounded-4 p-4">
          <h2 class="h5 fw-bold mb-3">Novo Produto</h2>
          <form method="post" enctype="multipart/form-data" class="vstack gap-2">
            <input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
            <input type="hidden" name="acao" value="criar_produto">

            <div>
              <label class="form-label small fw-bold mb-1">SKU / Código *</label>
              <input name="sku" class="form-control form-control-sm" placeholder="Ex.: PAR002" required>
            </div>
            <div>
              <label class="form-label small fw-bold mb-1">Nome do produto *</label>
              <input name="nome" class="form-control form-control-sm" placeholder="Ex.: Parafuso Sextavado M10" required>
            </div>
            <div>
              <label class="form-label small fw-bold mb-1">Categoria *</label>
              <select name="categoria_id" class="form-select form-select-sm" required>
                <option value="">Selecione...</option>
                <?php foreach ($categorias as $c): ?>
                  <option value="<?= (int)$c['id'] ?>"><?= esc($c['nome']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="row g-2">
              <div class="col-7">
                <label class="form-label small fw-bold mb-1">Marca</label>
                <input name="marca" class="form-control form-control-sm" placeholder="Ex.: VeltroPro">
              </div>
              <div class="col-5">
                <label class="form-label small fw-bold mb-1">Unidade</label>
                <input name="unidade" class="form-control form-control-sm" value="UN">
              </div>
            </div>
            <div class="row g-2">
              <div class="col-6">
                <label class="form-label small fw-bold mb-1">Preço venda *</label>
                <input name="preco_venda" class="form-control form-control-sm" placeholder="0,00" required>
              </div>
              <div class="col-6">
                <label class="form-label small fw-bold mb-1">Preço custo</label>
                <input name="preco_custo" class="form-control form-control-sm" value="0,00">
              </div>
            </div>
            <div class="row g-2">
              <div class="col-6">
                <label class="form-label small fw-bold mb-1">Estoque inicial *</label>
                <input name="estoque" class="form-control form-control-sm" value="0" required>
              </div>
              <div class="col-6">
                <label class="form-label small fw-bold mb-1">Estoque mínimo</label>
                <input name="estoque_minimo" class="form-control form-control-sm" value="5">
              </div>
            </div>
            <div>
              <label class="form-label small fw-bold mb-1">Descrição</label>
              <textarea name="descricao" rows="2" class="form-control form-control-sm"></textarea>
            </div>
            <div>
              <label class="form-label small fw-bold mb-1">Imagem (JPG, PNG, WEBP até 2 MB)</label>
              <input name="imagem" type="file" accept=".jpg,.jpeg,.png,.webp" class="form-control form-control-sm">
            </div>
            <button type="submit" class="btn btn-brand mt-2">Cadastrar produto</button>
          </form>
        </div>
      </div>

      <div class="col-lg-8">
        <div class="bg-white border rounded-4 p-4">
          <h2 class="h5 fw-bold mb-3">Produtos Cadastrados</h2>
          <div class="table-responsive">
            <table class="table table-sm table-hover align-middle">
              <thead>
                <tr>
                  <th>Produto</th>
                  <th>Categoria</th>
                  <th class="text-end">Preço</th>
                  <th class="text-end">Disponível</th>
                  <th>Status</th>
                  <th class="text-end">Ações</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($produtos as $p):
                  $disp = max(0, (float)$p['estoque'] - (float)$p['estoque_reservado']);
                  $img = imagemProduto($p['imagem'] ?? null, '../');
                ?>
                  <tr>
                    <td>
                      <div class="d-flex align-items-center gap-2">
                        <?php if ($img): ?>
                          <img src="<?= esc($img) ?>" alt="" style="width:36px;height:36px;object-fit:contain;" class="border rounded p-1">
                        <?php endif; ?>
                        <div>
                          <div class="fw-semibold"><?= esc($p['nome']) ?></div>
                          <small class="text-muted">SKU: <?= esc($p['sku'] ?: $p['codigo']) ?></small>
                        </div>
                      </div>
                    </td>
                    <td class="small"><?= esc($p['categoria'] ?? '-') ?></td>
                    <td class="text-end fw-semibold"><?= dinheiro($p['preco_venda']) ?></td>
                    <td class="text-end">
                      <span class="<?= $disp <= (float)$p['estoque_minimo'] ? 'text-danger fw-bold' : '' ?>">
                        <?= qtdBr($disp) ?>
                      </span>
                    </td>
                    <td>
                      <span class="badge <?= (int)$p['ativo'] ? 'text-bg-success' : 'text-bg-secondary' ?>">
                        <?= (int)$p['ativo'] ? 'Ativo' : 'Inativo' ?>
                      </span>
                    </td>
                    <td class="text-end">
                      <div class="d-inline-flex gap-1">
                        <a href="editar-produto.php?id=<?= (int)$p['id'] ?>" class="btn btn-outline-primary btn-sm">Editar</a>
                        <form method="post" class="m-0">
                          <input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
                          <input type="hidden" name="acao" value="alternar_produto">
                          <input type="hidden" name="produto_id" value="<?= (int)$p['id'] ?>">
                          <button type="submit" class="btn btn-outline-secondary btn-sm">
                            <?= (int)$p['ativo'] ? 'Desativar' : 'Ativar' ?>
                          </button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
                <?php if (!$produtos): ?>
                  <tr><td colspan="6" class="text-center text-muted py-4">Nenhum produto cadastrado.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  <?php endif; ?>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
