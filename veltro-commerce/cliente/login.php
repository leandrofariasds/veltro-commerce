<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

if (!empty($_SESSION['cliente_id'])) {
    header('Location: ../index.php', true, 303);
    exit;
}

$csrfLogin = csrfToken('csrf_login_cliente');
$erro = '';
$email = '';

if (!isset($_SESSION['tentativas_login_cliente'])) {
    $_SESSION['tentativas_login_cliente'] = 0;
    $_SESSION['inicio_tentativas_cliente'] = time();
}

if (time() - (int)$_SESSION['inicio_tentativas_cliente'] > 900) {
    $_SESSION['tentativas_login_cliente'] = 0;
    $_SESSION['inicio_tentativas_cliente'] = time();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!verificarCsrf('csrf_login_cliente')) {
            throw new Exception('Sessão expirada. Atualize a página.');
        }

        if ($_SESSION['tentativas_login_cliente'] >= 5) {
            throw new Exception('Muitas tentativas. Aguarde 15 minutos e tente novamente.');
        }

        $email = trim((string)($_POST['email'] ?? ''));
        $senha = (string)($_POST['senha'] ?? '');

        if (strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL) || $senha === '' || strlen($senha) > 128) {
            throw new Exception('E-mail ou senha incorretos.');
        }

        $consulta = $pdo->prepare(
            "SELECT id, nome, email, senha_hash, ativo
             FROM clientes
             WHERE email = ?
             LIMIT 1"
        );
        $consulta->execute([$email]);
        $cliente = $consulta->fetch(PDO::FETCH_ASSOC);

        if (!$cliente || (int)$cliente['ativo'] !== 1 || !password_verify($senha, (string)$cliente['senha_hash'])) {
            $_SESSION['tentativas_login_cliente']++;
            throw new Exception('E-mail ou senha incorretos.');
        }

        session_regenerate_id(true);
        $_SESSION['cliente_id'] = (int)$cliente['id'];
        $_SESSION['cliente_nome'] = $cliente['nome'];
        $_SESSION['cliente_email'] = $cliente['email'];
        $_SESSION['tentativas_login_cliente'] = 0;
        $_SESSION['inicio_tentativas_cliente'] = time();

        $destino = !empty($_SESSION['carrinho']) ? '../loja/finalizar.php' : 'minha-conta.php';
        header('Location: ' . $destino, true, 303);
        exit;
    } catch (Throwable $e) {
        if ($e instanceof PDOException) {
            error_log($e->getMessage());
            $erro = 'Não foi possível validar seu acesso.';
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
  <title>Entrar | <?= esc($appName) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="../assets/css/style.css?v=1" rel="stylesheet">
</head>
<body class="bg-light">

  <?php require __DIR__ . '/../includes/header.php'; ?>

  <main class="container py-5">
    <div class="row justify-content-center">
      <div class="col-md-7 col-lg-5">
        <div class="bg-white border rounded-4 p-4 p-md-5 shadow-sm">
          <h1 class="h3 fw-bold mb-2 text-center">Acessar sua conta</h1>
          <p class="text-muted small text-center mb-4">Entre para acompanhar seus pedidos ou finalizar compras.</p>

          <?php if ($erro): ?>
            <div class="alert alert-danger"><?= esc($erro) ?></div>
          <?php endif; ?>

          <form method="post" class="vstack gap-3">
            <input type="hidden" name="csrf" value="<?= esc($csrfLogin) ?>">

            <div>
              <label for="email" class="form-label fw-bold small">E-mail</label>
              <input id="email" name="email" type="email" class="form-control" value="<?= esc($email) ?>" autocomplete="username" required>
            </div>

            <div>
              <label for="senha" class="form-label fw-bold small">Senha</label>
              <input id="senha" name="senha" type="password" class="form-control" autocomplete="current-password" required>
            </div>

            <button type="submit" class="btn btn-brand py-2 mt-2">Entrar</button>
          </form>

          <hr class="my-4">

          <div class="text-center small">
            Não tem conta ainda?
            <a href="cadastro.php" class="fw-bold text-decoration-none">Cadastre-se gratuitamente</a>
          </div>
        </div>
      </div>
    </div>
  </main>

  <?php require __DIR__ . '/../includes/footer.php'; ?>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
