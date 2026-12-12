<?php
require_once __DIR__ . "/../../bootstrap.php";

exigirLogin();
$utilizador = utilizadorActual();

if ($utilizador["tipo"] === "administrador") {
    redirecionar("../admin/pendentes.php");
}
if ($utilizador["tipo"] === "apoiador") {
    redirecionar("minhas-doacoes.php");
}

$campanhasController = new CampanhaController();
$doacoesController = new DoacaoController();
$idCriador = (int) $utilizador["idPapel"];

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["acao"] ?? "") === "encerrar") {
    $idCampanha = (int) ($_POST["id"] ?? 0);
    $campanha = $campanhasController->buscarPorId($idCampanha);

    if ($campanha !== null
        && (int) $campanha->getIdCriador() === $idCriador
        && $campanha->getEstado() === "aprovada") {
        if ($campanhasController->encerrar($idCampanha)) {
            flash("success", "A campanha «" . $campanha->getTitulo() . "» foi encerrada.");
        } else {
            flash("danger", "Não foi possível encerrar a campanha.");
        }
    } else {
        flash("danger", "Campanha inválida ou sem permissão para encerrar.");
    }
    redirecionar("painel.php");
}

$campanhas = $campanhasController->porCriador($idCriador);

$totalArrecadado = $doacoesController->totalPorCriador($idCriador);
$totalApoiadores = $doacoesController->contarApoiadoresPorCriador($idCriador);
$activas = 0;
$pendentes = 0;
foreach ($campanhas as $campanha) {
    if ($campanha->getEstado() === "aprovada") {
        $activas++;
    }
    if ($campanha->getEstado() === "pendente") {
        $pendentes++;
    }
}

$activo = "painel";
$crumbs = "Painel / <b>Visão geral</b>";
?>
<!DOCTYPE html>
<html lang="pt-MZ">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Painel do criador — Apoia</title>
<link rel="stylesheet" href="../../public/css/estilo.css">
</head>
<body data-page="painel">

<div class="app-shell">
  <?php require __DIR__ . "/../layout/sidebar.php"; ?>

  <div class="app-main">
    <?php require __DIR__ . "/../layout/topbar.php"; ?>

    <main class="page">
      <div class="page-head">
        <div>
          <h1>Olá, <?= e($utilizador["nome"]) ?></h1>
          <p>Acompanhe o desempenho das suas campanhas e o valor arrecadado.</p>
        </div>
        <a class="btn btn-primary" href="nova-campanha.php">
          <?= icone("plus") ?> Nova campanha
        </a>
      </div>

      <?php mostrarFlash(); ?>

      <div class="stat-grid">
        <div class="stat">
          <div class="stat-label">Total arrecadado</div>
          <div class="stat-value"><?= mt($totalArrecadado) ?></div>
          <div class="stat-note">Todas as campanhas</div>
          <span class="stat-icon"><?= icone("wallet") ?></span>
        </div>
        <div class="stat">
          <div class="stat-label">Campanhas</div>
          <div class="stat-value"><?= count($campanhas) ?></div>
          <div class="stat-note"><?= $pendentes ?> à espera de validação</div>
          <span class="stat-icon blue"><?= icone("file") ?></span>
        </div>
        <div class="stat">
          <div class="stat-label">Activas</div>
          <div class="stat-value"><?= $activas ?></div>
          <div class="stat-note">A receber doações</div>
          <span class="stat-icon amber"><?= icone("target") ?></span>
        </div>
        <div class="stat">
          <div class="stat-label">Apoiadores</div>
          <div class="stat-value"><?= number_format($totalApoiadores, 0, ",", " ") ?></div>
          <div class="stat-note">Contribuições únicas</div>
          <span class="stat-icon rose"><?= icone("users") ?></span>
        </div>
      </div>

      <div class="card mt-24">
        <div class="card-head">
          <div>
            <h3>As minhas campanhas</h3>
            <p class="text-sm text-muted mb-0">Estado actual, progresso e acções rápidas.</p>
          </div>
          <a class="btn btn-sm btn-outline" href="../publico/explorar.php">Ver catálogo público</a>
        </div>

        <div class="card-body" style="padding-bottom:0">
          <div class="tabs" style="margin-bottom:0">
            <button class="tab is-active" type="button" data-filtro="todas">Todas</button>
            <button class="tab" type="button" data-filtro="aprovada">Aprovadas</button>
            <button class="tab" type="button" data-filtro="pendente">Pendentes</button>
            <button class="tab" type="button" data-filtro="rejeitada">Rejeitadas</button>
          </div>
        </div>

        <div class="table-wrap" style="border:0;border-radius:0">
          <table class="table">
            <thead>
              <tr>
                <th>Campanha</th>
                <th>Estado</th>
                <th style="min-width:180px">Progresso</th>
                <th>Apoiadores</th>
                <th class="text-right">Acções</th>
              </tr>
            </thead>
            <tbody id="tabela-minhas">
              <?php if (count($campanhas) === 0): ?>
                <tr>
                  <td colspan="5">
                    <div class="empty"><b>Ainda não criou campanhas</b>Submeta a primeira campanha para validação.</div>
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($campanhas as $campanha): ?>
                  <?php
                    $percentagem = pct($campanha->getValorArrecadado(), $campanha->getMetaFinanceira());
                    $apoiadores = $doacoesController->contarApoiadoresPorCampanha($campanha->getIdCampanha());
                  ?>
                  <tr data-estado="<?= e($campanha->getEstado()) ?>">
                    <td>
                      <b><a href="../publico/campanha.php?id=<?= (int) $campanha->getIdCampanha() ?>"><?= e($campanha->getTitulo()) ?></a></b>
                      <div class="text-sm text-muted"><?= e(resumoCampanha($campanha->getDescricao(), 70)) ?></div>
                    </td>
                    <td><?= badgeEstado($campanha->getEstado()) ?></td>
                    <td>
                      <div class="progress-row"><span class="text-sm"><?= mt($campanha->getValorArrecadado()) ?></span><b><?= $percentagem ?>%</b></div>
                      <div class="progress thin"><span style="width:<?= $percentagem ?>%"></span></div>
                      <div class="text-xs text-muted mt-8">de <?= mt($campanha->getMetaFinanceira()) ?></div>
                    </td>
                    <td><?= number_format($apoiadores, 0, ",", " ") ?></td>
                    <td class="text-right">
                      <div class="flex gap-8" style="justify-content:flex-end;flex-wrap:wrap">
                        <a class="btn btn-sm btn-outline" href="../publico/campanha.php?id=<?= (int) $campanha->getIdCampanha() ?>"><?= icone("eye") ?>Ver</a>
                        <a class="btn btn-sm btn-outline" href="prestacao-contas.php?campanha=<?= (int) $campanha->getIdCampanha() ?>"><?= icone("file") ?>Contas</a>
                        <?php if ($campanha->getEstado() === "aprovada"): ?>
                          <form method="post" action="painel.php" data-confirmar="Encerrar esta campanha? Deixa de receber doações.">
                            <input type="hidden" name="acao" value="encerrar">
                            <input type="hidden" name="id" value="<?= (int) $campanha->getIdCampanha() ?>">
                            <button class="btn btn-sm btn-outline" type="submit"><?= icone("lock") ?>Encerrar</button>
                          </form>
                        <?php endif; ?>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="grid grid-2 mt-24">
        <div class="card card-soft card-pad">
          <div class="attention">
            <?= icone("shield", "icon-lg") ?>
            <div>
              <b>Validação antes da publicação</b>
              <p class="text-sm mb-0">Campanhas submetidas ficam pendentes até aprovação do administrador. Receberá uma notificação com o resultado.</p>
            </div>
          </div>
        </div>
        <div class="card card-dark card-pad">
          <h4>Dica para arrecadar mais</h4>
          <p class="text-sm mb-0">Campanhas com fotos reais, orçamento detalhado e actualizações regulares têm maior taxa de conclusão.</p>
        </div>
      </div>
    </main>
  </div>
</div>

<script src="../../public/vendor/jquery.min.js"></script>
<script src="../../public/js/app.js"></script>
</body>
</html>
