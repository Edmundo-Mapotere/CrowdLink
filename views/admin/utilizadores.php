<?php
require_once __DIR__ . "/../../bootstrap.php";

exigirTipo(["administrador"]);
$utilizador = utilizadorActual();
$utilizadoresController = new UtilizadorController();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $acao = $_POST["acao"] ?? "";
    $id = (int) ($_POST["id"] ?? 0);

    if ($id <= 0 || $id === (int) $utilizador["id"]) {
        flash("danger", "Não pode alterar a sua própria conta por esta via.");
    } elseif ($acao === "bloquear") {
        $resultado = $utilizadoresController->bloquear($id);
        flash($resultado ? "success" : "danger", $resultado ? "Conta bloqueada." : "Não foi possível bloquear a conta.");
    } elseif ($acao === "activar") {
        $resultado = $utilizadoresController->activar($id);
        flash($resultado ? "success" : "danger", $resultado ? "Conta activada." : "Não foi possível activar a conta.");
    } elseif ($acao === "apagar") {
        try {
            $resultado = $utilizadoresController->apagarUtilizador($id);
            flash($resultado ? "success" : "danger", $resultado ? "Conta removida." : "Não foi possível remover a conta.");
        } catch (Exception $ex) {
            flash("danger", $ex->getMessage());
        }
    }
    redirecionar("utilizadores.php");
}

$utilizadores = $utilizadoresController->listar();
$totalCriadores = 0;
$totalApoiadores = 0;
$totalBloqueados = 0;

foreach ($utilizadores as $conta) {
    if ($conta instanceof Criador) {
        $totalCriadores++;
    } elseif ($conta instanceof Apoiador) {
        $totalApoiadores++;
    }
    if ($conta->getEstado() !== "activo") {
        $totalBloqueados++;
    }
}

function papelDaConta(Utilizador $conta) {
    if ($conta instanceof Administrador) {
        return ["chave" => "administrador", "nome" => "Administrador"];
    }
    if ($conta instanceof Criador) {
        return ["chave" => "criador", "nome" => "Criador"];
    }
    return ["chave" => "apoiador", "nome" => "Apoiador"];
}

$activo = "utilizadores";
$crumbs = "Administração / <b>Utilizadores</b>";
?>
<!DOCTYPE html>
<html lang="pt-MZ">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Utilizadores — Apoia</title>
<link rel="stylesheet" href="../../public/css/estilo.css">
</head>
<body data-page="admin-utilizadores">

<div class="app-shell">
  <?php require __DIR__ . "/../layout/sidebar.php"; ?>

  <div class="app-main">
    <?php require __DIR__ . "/../layout/topbar.php"; ?>

    <main class="page">
      <div class="page-head">
        <div>
          <h1>Utilizadores</h1>
          <p>Active, bloqueie ou remova contas da plataforma.</p>
        </div>
        <a class="btn btn-outline" href="relatorios.php">
          <?= icone("chart") ?> Ver relatórios
        </a>
      </div>

      <?php mostrarFlash(); ?>

      <div class="grid grid-4">
        <div class="stat">
          <div class="stat-label">Total</div>
          <div class="stat-value"><?= count($utilizadores) ?></div>
          <div class="stat-note">Contas registadas</div>
          <span class="stat-icon"><?= icone("users") ?></span>
        </div>
        <div class="stat">
          <div class="stat-label">Criadores</div>
          <div class="stat-value"><?= $totalCriadores ?></div>
          <div class="stat-note">Publicam campanhas</div>
          <span class="stat-icon blue"><?= icone("file") ?></span>
        </div>
        <div class="stat">
          <div class="stat-label">Apoiadores</div>
          <div class="stat-value"><?= $totalApoiadores ?></div>
          <div class="stat-note">Contribuem</div>
          <span class="stat-icon amber"><?= icone("heart") ?></span>
        </div>
        <div class="stat">
          <div class="stat-label">Bloqueados</div>
          <div class="stat-value"><?= $totalBloqueados ?></div>
          <div class="stat-note">Sem acesso</div>
          <span class="stat-icon rose"><?= icone("lock") ?></span>
        </div>
      </div>

      <div class="card mt-24">
        <div class="card-head">
          <div class="flex gap-12 flex-wrap">
            <div class="input-group" style="min-width:260px">
              <input class="input" id="pesquisa-utilizador" type="search" placeholder="Pesquisar nome ou e-mail">
              <span class="addon"><?= icone("search") ?></span>
            </div>
            <select class="select" id="filtro-perfil" style="width:auto">
              <option value="todos">Todos os perfis</option>
              <option value="criador">Criadores</option>
              <option value="apoiador">Apoiadores</option>
              <option value="administrador">Administradores</option>
            </select>
          </div>
          <span class="text-sm text-muted"><b id="utilizadores-total"><?= count($utilizadores) ?></b> resultados</span>
        </div>

        <div class="table-wrap" style="border:0;border-radius:0">
          <table class="table">
            <thead>
              <tr>
                <th>Utilizador</th>
                <th>Perfil</th>
                <th>E-mail</th>
                <th>Estado</th>
                <th>Registo</th>
                <th class="text-right">Acções</th>
              </tr>
            </thead>
            <tbody id="tabela-utilizadores">
              <?php foreach ($utilizadores as $conta): ?>
                <?php
                  $papel = papelDaConta($conta);
                  $proprio = (int) $conta->getIdUtilizador() === (int) $utilizador["id"];
                ?>
                <tr data-perfil="<?= e($papel["chave"]) ?>" data-texto="<?= e($conta->getNome() . " " . $conta->getEmail()) ?>">
                  <td>
                    <div class="creator-row">
                      <span class="avatar sm<?= $papel["chave"] === "administrador" ? " amber" : "" ?>"><?= e(iniciais($conta->getNome())) ?></span>
                      <div>
                        <b><?= e($conta->getNome()) ?><?= $proprio ? ' <span class="text-xs text-muted">(eu)</span>' : "" ?></b>
                        <div class="text-sm text-muted"><?= e($conta->getEmail()) ?></div>
                      </div>
                    </div>
                  </td>
                  <td><?= e($papel["nome"]) ?></td>
                  <td><?= e($conta->getEmail()) ?></td>
                  <td>
                    <?= $conta->getEstado() === "activo"
                      ? '<span class="badge badge-success"><span class="dot"></span>Activo</span>'
                      : '<span class="badge badge-danger"><span class="dot"></span>Bloqueado</span>' ?>
                  </td>
                  <td><?= dataCurta($conta->getDataRegisto()) ?></td>
                  <td class="text-right">
                    <?php if (!$proprio): ?>
                      <div class="flex gap-8" style="justify-content:flex-end;flex-wrap:wrap">
                        <form method="post" action="utilizadores.php">
                          <input type="hidden" name="id" value="<?= (int) $conta->getIdUtilizador() ?>">
                          <input type="hidden" name="acao" value="<?= $conta->getEstado() === "activo" ? "bloquear" : "activar" ?>">
                          <button class="btn btn-sm btn-outline" type="submit">
                            <?= icone($conta->getEstado() === "activo" ? "lock" : "check") ?>
                            <?= $conta->getEstado() === "activo" ? "Bloquear" : "Activar" ?>
                          </button>
                        </form>
                        <form method="post" action="utilizadores.php" data-confirmar="Remover definitivamente esta conta?">
                          <input type="hidden" name="id" value="<?= (int) $conta->getIdUtilizador() ?>">
                          <input type="hidden" name="acao" value="apagar">
                          <button class="btn btn-sm btn-outline" type="submit"><?= icone("trash") ?>Remover</button>
                        </form>
                      </div>
                    <?php else: ?>
                      <span class="text-sm text-muted">Sessão actual</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="alert alert-warning mt-24">
        <?= icone("alert") ?>
        <div>
          <b>Remoção de contas</b>
          Só é possível remover contas sem campanhas, doações ou decisões de validação associadas. Nesses casos, bloqueie a conta para preservar o histórico.
        </div>
      </div>
    </main>
  </div>
</div>

<script src="../../public/vendor/jquery.min.js"></script>
<script src="../../public/js/app.js"></script>
</body>
</html>
