<?php
require_once __DIR__ . "/../../bootstrap.php";

exigirLogin();
$utilizador = utilizadorActual();
$utilizadoresController = new UtilizadorController();
$campanhasController = new CampanhaController();
$doacoesController = new DoacaoController();
$notificacoesController = new NotificacaoController();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $acao = $_POST["acao"] ?? "";

    if ($acao === "perfil") {
        $nome = trim($_POST["nome"] ?? "");
        $email = trim($_POST["email"] ?? "");
        try {
            $resultado = $utilizadoresController->editarPerfil((int) $utilizador["id"], $nome, $email);
            if ($resultado === false) {
                flash("danger", "Verifique o nome e o e-mail indicados.");
            } else {
                $conta = $utilizadoresController->buscarPorId((int) $utilizador["id"]);
                if ($conta !== null) {
                    actualizarSessao($conta);
                }
                flash("success", "Perfil actualizado com sucesso.");
            }
        } catch (Exception $ex) {
            flash("danger", $ex->getMessage());
        }
        redirecionar("perfil.php");
    }

    if ($acao === "password") {
        $actual = $_POST["passwordActual"] ?? "";
        $nova = $_POST["passwordNova"] ?? "";
        $confirma = $_POST["passwordConfirma"] ?? "";

        if ($nova !== $confirma) {
            flash("danger", "A nova password e a confirmação não coincidem.");
        } else {
            try {
                $resultado = $utilizadoresController->alterarPassword((int) $utilizador["id"], $actual, $nova);
                if ($resultado === false) {
                    flash("danger", "A nova password deve ter pelo menos 6 caracteres.");
                } else {
                    flash("success", "Password alterada com sucesso.");
                }
            } catch (Exception $ex) {
                flash("danger", $ex->getMessage());
            }
        }
        redirecionar("perfil.php");
    }
}

$conta = $utilizadoresController->buscarPorId((int) $utilizador["id"]);
$campanhasDoUtilizador = $utilizador["tipo"] === "criador"
    ? $campanhasController->porCriador((int) $utilizador["idPapel"])
    : [];
$doacoesDoUtilizador = $utilizador["tipo"] === "apoiador"
    ? $doacoesController->listarPorApoiador((int) $utilizador["idPapel"])
    : [];
$notificacoes = array_slice($notificacoesController->listarPorUtilizador((int) $utilizador["id"]), 0, 5);

$perfilTexto = [
    "administrador" => "Administrador",
    "criador" => "Criador",
    "apoiador" => "Apoiador",
][$utilizador["tipo"]];

$activo = "perfil";
$crumbs = "Conta / <b>O meu perfil</b>";
?>
<!DOCTYPE html>
<html lang="pt-MZ">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>O meu perfil — Apoia</title>
<link rel="stylesheet" href="../../public/css/estilo.css">
</head>
<body data-page="perfil">

<div class="app-shell">
  <?php require __DIR__ . "/../layout/sidebar.php"; ?>

  <div class="app-main">
    <?php require __DIR__ . "/../layout/topbar.php"; ?>

    <main class="page">
      <div class="page-head">
        <div>
          <h1>O meu perfil</h1>
          <p>Actualize os seus dados pessoais e a segurança da conta.</p>
        </div>
      </div>

      <?php mostrarFlash(); ?>

      <div class="grid" style="grid-template-columns:.8fr 1.7fr;align-items:start">
        <div class="card card-pad text-center">
          <span class="avatar<?= $utilizador["tipo"] === "administrador" ? " amber" : "" ?>" style="width:84px;height:84px;font-size:1.6rem;margin:0 auto 14px"><?= e($utilizador["iniciais"]) ?></span>
          <h3 class="mb-0"><?= e($utilizador["nome"]) ?></h3>
          <p class="text-sm text-muted"><?= e($utilizador["email"]) ?></p>
          <span class="badge badge-primary"><?= e($perfilTexto) ?></span>
          <hr>
          <div class="flex-between text-sm mb-8"><span class="text-muted">Membro desde</span><b><?= dataLonga($utilizador["dataRegisto"]) ?></b></div>
          <div class="flex-between text-sm mb-8"><span class="text-muted">Campanhas</span><b><?= count($campanhasDoUtilizador) ?></b></div>
          <div class="flex-between text-sm"><span class="text-muted">Doações</span><b><?= count($doacoesDoUtilizador) ?></b></div>
        </div>

        <div class="grid">
          <form class="card" method="post" action="perfil.php">
            <input type="hidden" name="acao" value="perfil">
            <div class="card-head"><h3>Dados pessoais</h3></div>
            <div class="card-body">
              <div class="form-grid">
                <div class="field">
                  <label for="perfil-nome">Nome completo</label>
                  <input class="input" id="perfil-nome" name="nome" type="text" maxlength="100" value="<?= e($conta === null ? $utilizador["nome"] : $conta->getNome()) ?>" required>
                </div>
                <div class="field">
                  <label for="perfil-email">E-mail</label>
                  <input class="input" id="perfil-email" name="email" type="email" value="<?= e($conta === null ? $utilizador["email"] : $conta->getEmail()) ?>" required>
                </div>
                <div class="field">
                  <label for="perfil-estado">Estado da conta</label>
                  <input class="input" id="perfil-estado" type="text" value="<?= e(ucfirst($utilizador["estado"])) ?>" disabled>
                </div>
                <div class="field">
                  <label for="perfil-tipo">Perfil</label>
                  <input class="input" id="perfil-tipo" type="text" value="<?= e($perfilTexto) ?>" disabled>
                </div>
              </div>
            </div>
            <div class="card-foot text-right">
              <button class="btn btn-primary" type="submit">Guardar alterações</button>
            </div>
          </form>

          <form class="card" method="post" action="perfil.php">
            <input type="hidden" name="acao" value="password">
            <div class="card-head"><h3>Segurança</h3></div>
            <div class="card-body">
              <div class="form-grid">
                <div class="field span-2">
                  <label for="pass-atual">Password actual</label>
                  <input class="input" id="pass-atual" name="passwordActual" type="password" placeholder="••••••••" autocomplete="current-password" required>
                </div>
                <div class="field">
                  <label for="pass-nova">Nova password</label>
                  <input class="input" id="pass-nova" name="passwordNova" type="password" placeholder="Mínimo 6 caracteres" autocomplete="new-password" minlength="6" required>
                </div>
                <div class="field">
                  <label for="pass-confirma">Confirmar password</label>
                  <input class="input" id="pass-confirma" name="passwordConfirma" type="password" placeholder="Repita a nova password" autocomplete="new-password" minlength="6" required>
                </div>
              </div>
            </div>
            <div class="card-foot text-right">
              <button class="btn btn-outline" type="submit">Alterar password</button>
            </div>
          </form>

          <div class="card" id="notificacoes">
            <div class="card-head"><h3>Notificações</h3></div>
            <div class="card-body">
              <?php if (count($notificacoes) === 0): ?>
                <p class="text-sm text-muted mb-0">Sem notificações por agora.</p>
              <?php else: ?>
                <?php foreach ($notificacoes as $notificacao): ?>
                  <div class="flex-between gap-12" style="padding:10px 0;border-bottom:1px solid var(--line)">
                    <div>
                      <b class="text-sm"><?= e($notificacao->getMensagem()) ?></b>
                      <div class="text-xs text-muted"><?= dataCurta($notificacao->getData()) ?> · <?= e($notificacao->getTipo()) ?></div>
                    </div>
                    <?= $notificacao->getLida() ? '<span class="badge badge-dark">Lida</span>' : '<span class="badge badge-warning">Nova</span>' ?>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </main>
  </div>
</div>

<script src="../../public/vendor/jquery.min.js"></script>
<script src="../../public/js/app.js"></script>
</body>
</html>
