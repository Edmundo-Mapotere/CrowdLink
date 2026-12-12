<?php
require_once __DIR__ . "/../../bootstrap.php";

$utilizador = utilizadorActual();
if ($utilizador !== null) {
    redirecionar($utilizador["tipo"] === "administrador" ? "../admin/pendentes.php" : "../painel/painel.php");
}

$nome = "";
$email = "";
$tipo = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nome = trim($_POST["nome"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $tipo = $_POST["tipo"] ?? "";
    $password = $_POST["password"] ?? "";
    $termos = isset($_POST["termos"]);

    try {
        if (!$termos) {
            throw new Exception("Tem de aceitar os termos de utilização para criar a conta.");
        }

        $controller = new UtilizadorController();
        $resultado = $controller->registar($nome, $email, $password, $tipo);
        if ($resultado === false) {
            throw new Exception("Verifique os dados: nome, e-mail válido, password com pelo menos 6 caracteres e tipo de conta.");
        }

        $conta = $controller->login($email, $password);
        iniciarSessao($conta);
        flash("success", "Conta criada com sucesso. Bem-vindo à Apoia, " . $conta->getNome() . ".");

        if ($conta instanceof Criador) {
            redirecionar("../painel/painel.php");
        }
        redirecionar("../painel/minhas-doacoes.php");
    } catch (Exception $ex) {
        flash("danger", $ex->getMessage());
    }
}

$authTitulo = "Junte-se a quem transforma ideias em resultados.";
$authTexto = "Escolha o tipo de conta: criador, para publicar campanhas, ou apoiador, para contribuir e acompanhar causas.";
$authQuote = "A validação das campanhas antes da publicação foi o que me fez confiar na plataforma.";
$authQuoteAutor = "Ana Chissano — apoiadora";
?>
<!DOCTYPE html>
<html lang="pt-MZ">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Criar conta — Apoia</title>
<link rel="stylesheet" href="../../public/css/estilo.css">
</head>
<body data-page="registo">

<div class="auth-wrap">
  <?php require __DIR__ . "/../layout/auth-side.php"; ?>

  <main class="auth-main">
    <div class="auth-card">
      <a class="btn btn-ghost btn-sm" href="../publico/index.php" style="padding-left:0">
        <?= icone("arrow-left") ?> Voltar ao site
      </a>

      <?php mostrarFlash(); ?>

      <h1 class="mt-16">Criar conta</h1>
      <p class="text-muted">Leva menos de dois minutos.</p>

      <form method="post" action="registo.php">
        <div class="field">
          <label for="reg-nome">Nome completo ou organização <span class="req">*</span></label>
          <input class="input" id="reg-nome" name="nome" type="text" value="<?= e($nome) ?>" maxlength="100" placeholder="Ex.: Associação Viva Saúde" required>
        </div>

        <div class="field">
          <label for="reg-email">E-mail <span class="req">*</span></label>
          <input class="input" id="reg-email" name="email" type="email" value="<?= e($email) ?>" placeholder="nome@exemplo.mz" autocomplete="email" required>
        </div>

        <div class="field">
          <label for="reg-tipo">Tipo de conta <span class="req">*</span></label>
          <select class="select" id="reg-tipo" name="tipo" required>
            <option value="">Selecione…</option>
            <option value="apoiador"<?= $tipo === "apoiador" ? " selected" : "" ?>>Apoiador — quero contribuir</option>
            <option value="criador"<?= $tipo === "criador" ? " selected" : "" ?>>Criador — quero publicar campanhas</option>
          </select>
        </div>

        <div class="field">
          <label for="reg-pass">Password <span class="req">*</span></label>
          <input class="input" id="reg-pass" name="password" type="password" placeholder="Mínimo 6 caracteres" autocomplete="new-password" minlength="6" required>
        </div>

        <label class="check mt-8 mb-16">
          <input type="checkbox" name="termos" value="1" required>
          <span>Aceito os termos de utilização e a política de privacidade da plataforma.</span>
        </label>

        <button class="btn btn-primary btn-lg btn-block" type="submit">Criar conta</button>
      </form>

      <p class="auth-alt">Já tem conta? <a href="entrar.php">Entrar</a></p>
    </div>
  </main>
</div>

<script src="../../public/vendor/jquery.min.js"></script>
<script src="../../public/js/app.js"></script>
</body>
</html>
