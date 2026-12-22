<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

function somenteNumeros($valor): string
{
    return (string)preg_replace('/\D/', '', (string)$valor);
}

function cpfValido(string $cpf): bool
{
    if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
        return false;
    }
    for ($t = 9; $t < 11; $t++) {
        $soma = 0;
        for ($i = 0; $i < $t; $i++) {
            $soma += (int)$cpf[$i] * ($t + 1 - $i);
        }
        $digito = ($soma * 10) % 11;
        if ($digito === 10) {
            $digito = 0;
        }
        if ($digito !== (int)$cpf[$t]) {
            return false;
        }
    }
    return true;
}

function cnpjValido(string $cnpj): bool
{
    if (strlen($cnpj) !== 14 || preg_match('/^(\d)\1{13}$/', $cnpj)) {
        return false;
    }
    $pesos1 = [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
    $pesos2 = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
    foreach ([$pesos1, $pesos2] as $pos => $pesos) {
        $soma = 0;
        foreach ($pesos as $i => $peso) {
            $soma += (int)$cnpj[$i] * $peso;
        }
        $resto = $soma % 11;
        $digito = $resto < 2 ? 0 : 11 - $resto;
        if ($digito !== (int)$cnpj[12 + $pos]) {
            return false;
        }
    }
    return true;
}

$csrfCliente = csrfToken('csrf_cliente');
$erro = '';
$cadastroConcluido = !empty($_SESSION['cadastro_cliente_sucesso']);
unset($_SESSION['cadastro_cliente_sucesso']);

$dados = [
    'tipo_pessoa' => 'PF',
    'nome'        => '',
    'documento'   => '',
    'email'       => '',
    'telefone'    => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!verificarCsrf('csrf_cliente')) {
            throw new Exception('Sessão expirada. Atualize a página.');
        }

        $dados['tipo_pessoa'] = (string)($_POST['tipo_pessoa'] ?? '');
        $dados['nome']        = trim((string)($_POST['nome'] ?? ''));
        $dados['documento']   = somenteNumeros($_POST['documento'] ?? '');
        $dados['email']       = trim((string)($_POST['email'] ?? ''));
        $dados['telefone']    = somenteNumeros($_POST['telefone'] ?? '');

        $senha = (string)($_POST['senha'] ?? '');
        $confirmacao = (string)($_POST['confirmar_senha'] ?? '');

        if (!in_array($dados['tipo_pessoa'], ['PF', 'PJ'], true)) {
            throw new Exception('Selecione o tipo de pessoa.');
        }
        if (mb_strlen($dados['nome']) < 3 || mb_strlen($dados['nome']) > 150) {
            throw new Exception('Informe um nome válido (3 a 150 caracteres).');
        }
        if ($dados['tipo_pessoa'] === 'PF' && !cpfValido($dados['documento'])) {
            throw new Exception('CPF inválido.');
        }
        if ($dados['tipo_pessoa'] === 'PJ' && !cnpjValido($dados['documento'])) {
            throw new Exception('CNPJ inválido.');
        }
        if (!filter_var($dados['email'], FILTER_VALIDATE_EMAIL) || strlen($dados['email']) > 190) {
            throw new Exception('E-mail inválido.');
        }
        if ($dados['telefone'] !== '' && (strlen($dados['telefone']) < 10 || strlen($dados['telefone']) > 11)) {
            throw new Exception('Telefone inválido. Informe DDD + número.');
        }
        if (strlen($senha) < 8 || strlen($senha) > 128) {
            throw new Exception('A senha deve ter pelo menos 8 caracteres.');
        }
        if ($senha !== $confirmacao) {
            throw new Exception('A confirmação de senha não confere.');
        }

        $stmt = $pdo->prepare('SELECT id FROM clientes WHERE email = ? OR documento = ? LIMIT 1');
        $stmt->execute([$dados['email'], $dados['documento']]);
        if ($stmt->fetch()) {
            throw new Exception('Já existe um cadastro com este e-mail ou documento.');
        }

        $stmt = $pdo->prepare(
            "INSERT INTO clientes (tipo_pessoa, nome, documento, email, telefone, senha_hash, ativo)
             VALUES (?, ?, ?, ?, ?, ?, 1)"
        );
        $stmt->execute([
            $dados['tipo_pessoa'],
            $dados['nome'],
            $dados['documento'],
            $dados['email'],
            $dados['telefone'] ?: null,
            password_hash($senha, PASSWORD_DEFAULT),
        ]);

        $_SESSION['cadastro_cliente_sucesso'] = true;
        header('Location: cadastro.php', true, 303);
        exit;
    } catch (Throwable $e) {
        if ($e instanceof PDOException) {
            error_log($e->getMessage());
            $erro = 'Não foi possível concluir o cadastro.';
        } else {
            $erro = $e->getMessage();
        }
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
  <title>Cadastro de Cliente | <?= esc($appName) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="../assets/css/style.css?v=1" rel="stylesheet">
</head>
<body class="bg-light">

  <?php require __DIR__ . '/../includes/header.php'; ?>

  <main class="container py-5">
    <div class="row justify-content-center">
      <div class="col-md-9 col-lg-6">
        <div class="bg-white border rounded-4 p-4 p-md-5 shadow-sm">
          <h1 class="h3 fw-bold mb-2 text-center">Criar Conta</h1>
          <p class="text-muted small text-center mb-4">Cadastre-se para fazer pedidos online e acompanhar o status.</p>

          <?php if ($cadastroConcluido): ?>
            <div class="alert alert-success">
              <strong>Cadastro realizado!</strong> Agora você já pode acessar sua conta.
              <div class="mt-2"><a href="login.php" class="btn btn-brand btn-sm">Ir para o login</a></div>
            </div>
          <?php endif; ?>

          <?php if ($erro): ?>
            <div class="alert alert-danger"><?= esc($erro) ?></div>
          <?php endif; ?>

          <form method="post" class="row g-3">
            <input type="hidden" name="csrf" value="<?= esc($csrfCliente) ?>">

            <div class="col-md-4">
              <label for="tipo_pessoa" class="form-label fw-bold small">Tipo</label>
              <select id="tipo_pessoa" name="tipo_pessoa" class="form-select">
                <option value="PF" <?= $dados['tipo_pessoa'] === 'PF' ? 'selected' : '' ?>>Pessoa Física</option>
                <option value="PJ" <?= $dados['tipo_pessoa'] === 'PJ' ? 'selected' : '' ?>>Pessoa Jurídica</option>
              </select>
            </div>

            <div class="col-md-8">
              <label for="nome" class="form-label fw-bold small">Nome completo / Razão social</label>
              <input id="nome" name="nome" class="form-control" value="<?= esc($dados['nome']) ?>" required>
            </div>

            <div class="col-md-6">
              <label for="documento" class="form-label fw-bold small">CPF ou CNPJ (somente números)</label>
              <input id="documento" name="documento" class="form-control" value="<?= esc($dados['documento']) ?>" required>
            </div>

            <div class="col-md-6">
              <label for="telefone" class="form-label fw-bold small">Telefone / WhatsApp</label>
              <input id="telefone" name="telefone" class="form-control" value="<?= esc($dados['telefone']) ?>" placeholder="DDD + número">
            </div>

            <div class="col-12">
              <label for="email" class="form-label fw-bold small">E-mail</label>
              <input id="email" name="email" type="email" class="form-control" value="<?= esc($dados['email']) ?>" required>
            </div>

            <div class="col-md-6">
              <label for="senha" class="form-label fw-bold small">Senha (mín. 8 caracteres)</label>
              <input id="senha" name="senha" type="password" class="form-control" minlength="8" required>
            </div>

            <div class="col-md-6">
              <label for="confirmar_senha" class="form-label fw-bold small">Confirmar senha</label>
              <input id="confirmar_senha" name="confirmar_senha" type="password" class="form-control" minlength="8" required>
            </div>

            <div class="col-12 mt-3">
              <button type="submit" class="btn btn-brand w-100 py-2">Concluir cadastro</button>
            </div>
          </form>

          <hr class="my-4">
          <div class="text-center small">
            Já possui cadastro? <a href="login.php" class="fw-bold text-decoration-none">Entrar na conta</a>
          </div>
        </div>
      </div>
    </div>
  </main>

  <?php require __DIR__ . '/../includes/footer.php'; ?>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
