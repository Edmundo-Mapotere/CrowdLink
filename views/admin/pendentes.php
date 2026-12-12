<?php
require_once __DIR__ . "/../../bootstrap.php";

exigirTipo(["administrador"]);

$campanhasController = new CampanhaController();
$validacoesController = new ValidacaoController();
$categoriasController = new CategoriaController();
$anexosController = new AnexoController();
$utilizadoresDAO = new UtilizadorDAO();

$pendentes = $campanhasController->porEstado("pendente");
$validacoes = $validacoesController->listar();
$todas = $campanhasController->listar();

$nomeCategoria = [];
foreach ($categoriasController->listar() as $categoria) {
    $nomeCategoria[(int) $categoria->getIdCategoria()] = $categoria->getNome();
}

$cacheCriador = [];
$nomeCriador = function ($id) use ($utilizadoresDAO, &$cacheCriador) {
    $id = (int) $id;
    if (!isset($cacheCriador[$id])) {
        $u = $utilizadoresDAO->buscarPorId($id);
        $cacheCriador[$id] = $u === null ? "Criador" : $u->getNome();
    }
    return $cacheCriador[$id];
};

$totalAprovadas = 0;
$totalRejeitadas = 0;
foreach ($validacoes as $validacao) {
    if ($validacao->getDecisao() === "aprovada") {
        $totalAprovadas++;
    } elseif ($validacao->getDecisao() === "rejeitada") {
        $totalRejeitadas++;
    }
}

$publicadas = 0;
foreach ($todas as $campanha) {
    if (in_array($campanha->getEstado(), ["aprovada", "encerrada"], true)) {
        $publicadas++;
    }
}

$activo = "pendentes";
$crumbs = "Administração / <b>Campanhas pendentes</b>";
?>
<!DOCTYPE html>
<html lang="pt-MZ">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Campanhas pendentes — Apoia</title>
<link rel="stylesheet" href="../../public/css/estilo.css">
</head>
<body data-page="admin-pendentes">

<div class="app-shell">
  <?php require __DIR__ . "/../layout/sidebar.php"; ?>

  <div class="app-main">
    <?php require __DIR__ . "/../layout/topbar.php"; ?>

    <main class="page">
      <div class="page-head">
        <div>
          <h1>Campanhas pendentes</h1>
          <p>Analise os documentos e aprove ou rejeite cada campanha submetida.</p>
        </div>
        <span class="badge badge-warning"><span class="dot"></span><?= count($pendentes) ?> por validar</span>
      </div>

      <?php mostrarFlash(); ?>

      <div class="alert alert-warning">
        <?= icone("alert") ?>
        <div>
          <b>Atenção antes de aprovar</b>
          Confirme a identidade do criador, a coerência do orçamento e a existência dos documentos de suporte. Campanhas aprovadas ficam visíveis ao público.
        </div>
      </div>

      <div class="grid grid-4">
        <div class="stat">
          <div class="stat-label">Pendentes</div>
          <div class="stat-value"><?= count($pendentes) ?></div>
          <div class="stat-note">Aguardam análise</div>
          <span class="stat-icon amber"><?= icone("clock") ?></span>
        </div>
        <div class="stat">
          <div class="stat-label">Aprovadas</div>
          <div class="stat-value"><?= $totalAprovadas ?></div>
          <div class="stat-note">Decisões registadas</div>
          <span class="stat-icon"><?= icone("check") ?></span>
        </div>
        <div class="stat">
          <div class="stat-label">Rejeitadas</div>
          <div class="stat-value"><?= $totalRejeitadas ?></div>
          <div class="stat-note">Com justificação</div>
          <span class="stat-icon rose"><?= icone("x") ?></span>
        </div>
        <div class="stat">
          <div class="stat-label">Publicadas</div>
          <div class="stat-value"><?= $publicadas ?></div>
          <div class="stat-note">Aprovadas e encerradas</div>
          <span class="stat-icon blue"><?= icone("target") ?></span>
        </div>
      </div>

      <div class="flex-between gap-16 flex-wrap mt-32 mb-16">
        <div>
          <h2 style="margin:0;font-size:1.2rem">Fila de validação</h2>
          <p class="text-sm text-muted mb-0">Ordenada pela data de início.</p>
        </div>
      </div>

      <div class="grid" id="lista-pendentes" style="gap:16px">
        <?php if (count($pendentes) === 0): ?>
          <div class="empty"><b>Nenhuma campanha pendente</b>Todas as submissões foram analisadas.</div>
        <?php else: ?>
          <?php foreach ($pendentes as $campanha): ?>
            <?php
              $idCategoria = $campanhasController->idCategoria($campanha->getIdCampanha());
              $categoriaNome = $idCategoria === null ? "Campanha" : ($nomeCategoria[$idCategoria] ?? "Campanha");
              $documentos = $anexosController->listarPorCampanha($campanha->getIdCampanha());
            ?>
            <div class="card card-pad">
              <div class="flex-between gap-16 flex-wrap">
                <div style="max-width:52rem">
                  <div class="flex gap-8 flex-wrap mb-8">
                    <span class="badge badge-primary"><?= icone(categoriaIcone($categoriaNome)) ?><?= e($categoriaNome) ?></span>
                    <?= badgeEstado($campanha->getEstado()) ?>
                    <span class="badge badge-dark"><?= icone("file") ?><?= count($documentos) ?> documento<?= count($documentos) === 1 ? "" : "s" ?></span>
                  </div>
                  <h3 style="margin:0 0 4px"><a href="validar.php?id=<?= (int) $campanha->getIdCampanha() ?>"><?= e($campanha->getTitulo()) ?></a></h3>
                  <p class="text-sm text-muted mb-8"><?= e(resumoCampanha($campanha->getDescricao(), 180)) ?></p>
                  <div class="flex gap-16 flex-wrap text-sm text-muted">
                    <span class="flex gap-4"><?= icone("user") ?><?= e($nomeCriador($campanha->getIdCriador())) ?></span>
                    <span class="flex gap-4"><?= icone("wallet") ?>Meta: <?= mt($campanha->getMetaFinanceira()) ?></span>
                    <span class="flex gap-4"><?= icone("calendar") ?>Início: <?= dataCurta($campanha->getDataInicio()) ?></span>
                    <span class="flex gap-4"><?= icone("clock") ?>Limite: <?= dataCurta($campanha->getDataLimite()) ?></span>
                  </div>
                </div>
                <a class="btn btn-primary" href="validar.php?id=<?= (int) $campanha->getIdCampanha() ?>"><?= icone("shield") ?> Analisar</a>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <div class="card mt-32">
        <div class="card-head">
          <h3>Decisões recentes</h3>
          <a class="btn btn-sm btn-outline" href="relatorios.php">Ver relatório</a>
        </div>
        <div class="table-wrap" style="border:0;border-radius:0">
          <table class="table">
            <thead>
              <tr><th>Campanha</th><th>Criador</th><th>Decisão</th><th>Data</th><th>Administrador</th></tr>
            </thead>
            <tbody>
              <?php if (count($validacoes) === 0): ?>
                <tr><td colspan="5"><div class="empty"><b>Sem decisões registadas</b>As validações aparecem aqui.</div></td></tr>
              <?php else: ?>
                <?php foreach (array_slice($validacoes, 0, 8) as $validacao): ?>
                  <?php
                    $campanhaValidada = $campanhasController->buscarPorId($validacao->getIdCampanha());
                    $administrador = $utilizadoresDAO->buscarPorId($validacao->getIdAdministrador());
                  ?>
                  <tr>
                    <td>
                      <?php if ($campanhaValidada !== null): ?>
                        <a href="validar.php?id=<?= (int) $campanhaValidada->getIdCampanha() ?>"><?= e($campanhaValidada->getTitulo()) ?></a>
                      <?php else: ?>
                        Campanha removida
                      <?php endif; ?>
                    </td>
                    <td><?= e($campanhaValidada === null ? "—" : $nomeCriador($campanhaValidada->getIdCriador())) ?></td>
                    <td>
                      <?= $validacao->getDecisao() === "aprovada"
                        ? '<span class="badge badge-success">Aprovada</span>'
                        : '<span class="badge badge-danger">Rejeitada</span>' ?>
                    </td>
                    <td><?= dataCurta($validacao->getData()) ?></td>
                    <td><?= e($administrador === null ? "—" : $administrador->getNome()) ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </main>
  </div>
</div>

<script src="../../public/vendor/jquery.min.js"></script>
<script src="../../public/js/app.js"></script>
</body>
</html>
