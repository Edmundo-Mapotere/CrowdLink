<?php
require_once __DIR__ . "/../../bootstrap.php";

$utilizador = utilizadorActual();
if ($utilizador !== null) {
    if ($utilizador["tipo"] === "administrador") {
        redirecionar("../admin/pendentes.php");
    }
    if ($utilizador["tipo"] === "criador") {
        redirecionar("../painel/painel.php");
    }
    redirecionar("../painel/minhas-doacoes.php");
}

$email = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    try {
        $controller = new UtilizadorController();
        $conta = $controller->login($email, $password);
        iniciarSessao($conta);
        flash("success", "Sessão iniciada. Bem-vindo de volta, " . $conta->getNome() . ".");

        if ($conta instanceof Administrador) {
            redirecionar("../admin/pendentes.php");
        }
        if ($conta instanceof Criador) {
            redirecionar("../painel/painel.php");
        }
        redirecionar("../painel/minhas-doacoes.php");
    } catch (Exception $ex) {
        flash("danger", $ex->getMessage());
    }
}

$authTitulo = "Volte ao seu projecto e acompanhe cada contribuição.";
$authTexto = "Entre para gerir as suas campanhas, consultar o histórico de doações e receber notificações de validação.";
$authQuote = "Em duas semanas conseguimos mais apoiadores do que em seis meses a pedir porta a porta. O valor arrecadado actualiza sozinho e as contas ficam públicas.";
$authQuoteAutor = "Associação Viva Saúde — criador";
?>
<!DOCTYPE html>
<html lang="pt-MZ">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Entrar — Apoia</title>
<link rel="stylesheet" href="../../public/css/estilo.css">
</head>
<body data-page="entrar">

<div class="auth-wrap">
  <?php require __DIR__ . "/../layout/auth-side.php"; ?>

  <main class="auth-main">
    <div class="auth-card">
      <a class="btn btn-ghost btn-sm" href="../publico/index.php" style="padding-left:0">
        <?= icone("arrow-left") ?> Voltar ao site
      </a>

      <?php mostrarFlash(); ?>

      <h1 class="mt-16">Entrar na plataforma</h1>
      <p class="text-muted">Use o e-mail e a password da sua conta.</p>

      <form method="post" action="entrar.php">
        <div class="field">
          <label for="login-email">E-mail <span class="req">*</span></label>
          <input class="input" id="login-email" name="email" type="email" value="<?= e($email) ?>" placeholder="nome@exemplo.mz" autocomplete="email" required>
        </div>

        <div class="field">
          <label for="login-pass">Password <span class="req">*</span></label>
          <input class="input" id="login-pass" name="password" type="password" placeholder="Mínimo 6 caracteres" autocomplete="current-password" minlength="6" required>
        </div>

        <div class="flex-between gap-12 mt-8 mb-16">
          <label class="check"><input type="checkbox" checked> <span>Manter sessão iniciada</span></label>
          <a class="text-sm" href="#" onclick="return false">Esqueci a password</a>
        </div>

        <button class="btn btn-primary btn-lg btn-block" type="submit">Entrar</button>
      </form>

      <div class="auth-divider">ou</div>

      <a class="btn btn-outline btn-block" href="registo.php">Criar uma conta nova</a>

      <p class="auth-alt">Contas de demonstração: admin@apoia.mz / admin123 · criador@apoia.mz / criador123 · ana@apoia.mz / apoiador123</p>
    </div>
  </main>
</div>

<script src="../../public/vendor/jquery.min.js"></script>
<script src="../../public/js/app.js"></script>
</body>
</html>
