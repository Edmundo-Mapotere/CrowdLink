<?php
require_once __DIR__ . "/../../bootstrap.php";

exigirTipo(["administrador"]);

$campanhasController = new CampanhaController();
$doacoesController = new DoacaoController();
$categoriasController = new CategoriaController();
$utilizadoresDAO = new UtilizadorDAO();

$periodo = $_GET["periodo"] ?? "6m";
if (!in_array($periodo, ["6m", "ano", "tudo"], true)) {
    $periodo = "6m";
}

$desde = null;
if ($periodo === "6m") {
    $desde = date("Y-m-01", strtotime("-5 months"));
} elseif ($periodo === "ano") {
    $desde = date("Y-01-01");
}

$campanhas = $campanhasController->listar();

if (isset($_GET["export"]) && $_GET["export"] === "csv") {
    $nomeCategoria = [];
    foreach ($categoriasController->listar() as $categoria) {
        $nomeCategoria[(int) $categoria->getIdCategoria()] = $categoria->getNome();
    }

    header("Content-Type: text/csv; charset=UTF-8");
    header("Content-Disposition: attachment; filename=apoia-relatorio-" . date("Y-m-d") . ".csv");

    $saida = fopen("php://output", "w");
    fwrite($saida, "\xEF\xBB\xBF");
    fputcsv($saida, ["Campanha", "Categoria", "Criador", "Meta (MT)", "Arrecadado (MT)", "Estado", "Apoiadores"], ";");

    foreach ($campanhas as $campanha) {
        $idCat = $campanhasController->idCategoria($campanha->getIdCampanha());
        $criador = $utilizadoresDAO->buscarPorId($campanha->getIdCriador());
        fputcsv($saida, [
            $campanha->getTitulo(),
            $idCat === null ? "" : ($nomeCategoria[$idCat] ?? ""),
            $criador === null ? "" : $criador->getNome(),
            number_format($campanha->getMetaFinanceira(), 2, ",", ""),
            number_format($campanha->getValorArrecadado(), 2, ",", ""),
            nomeEstado($campanha->getEstado()),
            $doacoesController->contarApoiadoresPorCampanha($campanha->getIdCampanha()),
        ], ";");
    }
    fclose($saida);
    exit;
}

$total = $doacoesController->totalGeralDesde($desde);
$contribuicoes = $doacoesController->contarGeralDesde($desde);
$media = $contribuicoes > 0 ? $total / $contribuicoes : 0;

$publicadas = 0;
$comMeta = 0;
foreach ($campanhas as $campanha) {
    if (in_array($campanha->getEstado(), ["aprovada", "encerrada"], true)) {
        $publicadas++;
        if ($campanha->getValorArrecadado() >= $campanha->getMetaFinanceira() && $campanha->getMetaFinanceira() > 0) {
            $comMeta++;
        }
    }
}
$taxaConclusao = $publicadas > 0 ? (int) round(($comMeta / $publicadas) * 100) : 0;

$mensal = array_reverse($doacoesController->porMesDesde($desde, 12));
$maximo = 0;
foreach ($mensal as $mes) {
    $maximo = max($maximo, (float) $mes["valor"]);
}
$mesesAbrev = ["Jan", "Fev", "Mar", "Abr", "Mai", "Jun", "Jul", "Ago", "Set", "Out", "Nov", "Dez"];

$porCategoria = $campanhasController->totalPorCategoria();
$totalCategorias = 0;
foreach ($porCategoria as $linha) {
    $totalCategorias += (float) $linha["total"];
}

$topCategorias = [];
$outras = 0;
foreach ($porCategoria as $linha) {
    if ((float) $linha["total"] <= 0) {
        continue;
    }
    if (count($topCategorias) < 3) {
        $topCategorias[] = $linha;
    } else {
        $outras += (float) $linha["total"];
    }
}

$cores = ["var(--primary)", "var(--accent)", "#38bdf8", "#e2e8f0"];
$segmentos = [];
$legenda = [];
$acumulado = 0;
foreach ($topCategorias as $indice => $linha) {
    $valor = (float) $linha["total"];
    $percentagem = $totalCategorias > 0 ? round(($valor / $totalCategorias) * 100, 1) : 0;
    $proximo = $acumulado + $percentagem;
    $segmentos[] = $cores[$indice] . " " . $acumulado . "% " . $proximo . "%";
    $legenda[] = ["nome" => $linha["nome"], "percentagem" => $percentagem, "cor" => $cores[$indice]];
    $acumulado = $proximo;
}
if ($outras > 0) {
    $percentagemOutras = $totalCategorias > 0 ? round(($outras / $totalCategorias) * 100, 1) : 0;
    $segmentos[] = "#e2e8f0 " . $acumulado . "% 100%";
    $legenda[] = ["nome" => "Outras", "percentagem" => $percentagemOutras, "cor" => "#e2e8f0"];
}
if (count($segmentos) === 0) {
    $segmentos[] = "#e2e8f0 0% 100%";
}

$topCampanhas = array_values(array_filter($campanhas, function ($c) {
    return $c->getValorArrecadado() > 0;
}));
usort($topCampanhas, function ($a, $b) {
    return $b->getValorArrecadado() <=> $a->getValorArrecadado();
});
$topCampanhas = array_slice($topCampanhas, 0, 5);

$nomeCategoria = [];
foreach ($categoriasController->listar() as $categoria) {
    $nomeCategoria[(int) $categoria->getIdCategoria()] = $categoria->getNome();
}

$activo = "relatorios";
$crumbs = "Administração / <b>Relatórios</b>";
?>
<!DOCTYPE html>
<html lang="pt-MZ">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Relatórios — Apoia</title>
<link rel="stylesheet" href="../../public/css/estilo.css">
</head>
<body data-page="admin-relatorios">

<div class="app-shell">
  <?php require __DIR__ . "/../layout/sidebar.php"; ?>

  <div class="app-main">
    <?php require __DIR__ . "/../layout/topbar.php"; ?>

    <main class="page">
      <div class="page-head">
        <div>
          <h1>Relatórios de arrecadação</h1>
          <p>Valores recolhidos, contribuições e desempenho das campanhas.</p>
        </div>
        <div class="flex gap-8">
          <form method="get" action="relatorios.php">
            <select class="select" name="periodo" style="width:auto" onchange="this.form.submit()">
              <option value="6m"<?= $periodo === "6m" ? " selected" : "" ?>>Últimos 6 meses</option>
              <option value="ano"<?= $periodo === "ano" ? " selected" : "" ?>>Este ano</option>
              <option value="tudo"<?= $periodo === "tudo" ? " selected" : "" ?>>Todo o período</option>
            </select>
          </form>
          <a class="btn btn-primary" href="relatorios.php?export=csv">
            <?= icone("download") ?> Exportar CSV
          </a>
        </div>
      </div>

      <?php mostrarFlash(); ?>

      <div class="grid grid-4">
        <div class="stat">
          <div class="stat-label">Arrecadado no período</div>
          <div class="stat-value"><?= mt($total) ?></div>
          <div class="stat-note">Doações confirmadas</div>
          <span class="stat-icon"><?= icone("wallet") ?></span>
        </div>
        <div class="stat">
          <div class="stat-label">Contribuições</div>
          <div class="stat-value"><?= number_format($contribuicoes, 0, ",", " ") ?></div>
          <div class="stat-note">No período seleccionado</div>
          <span class="stat-icon blue"><?= icone("heart") ?></span>
        </div>
        <div class="stat">
          <div class="stat-label">Taxa de conclusão</div>
          <div class="stat-value"><?= $taxaConclusao ?>%</div>
          <div class="stat-note"><?= $comMeta ?> de <?= $publicadas ?> campanhas atingiram a meta</div>
          <span class="stat-icon amber"><?= icone("target") ?></span>
        </div>
        <div class="stat">
          <div class="stat-label">Doação média</div>
          <div class="stat-value"><?= mt($media) ?></div>
          <div class="stat-note">Por contribuição</div>
          <span class="stat-icon rose"><?= icone("chart") ?></span>
        </div>
      </div>

      <div class="grid" style="grid-template-columns:1.6fr .9fr;margin-top:24px;align-items:start">
        <div class="card">
          <div class="card-head">
            <div>
              <h3>Arrecadação mensal</h3>
              <p class="text-sm text-muted mb-0">Valores por mês, em meticais</p>
            </div>
            <span class="badge badge-primary"><?= count($mensal) ?> meses</span>
          </div>
          <div class="card-body">
            <?php if (count($mensal) === 0): ?>
              <div class="empty"><b>Sem doações no período</b>Escolha outro período ou aguarde novas contribuições.</div>
            <?php else: ?>
              <div class="chart-bars">
                <?php foreach ($mensal as $mes): ?>
                  <?php
                    $indiceMes = (int) substr($mes["mes"], 5, 2) - 1;
                    $altura = $maximo > 0 ? max(4, round(((float) $mes["valor"] / $maximo) * 100)) : 4;
                  ?>
                  <div class="chart-bar" title="<?= mt($mes["valor"]) ?>">
                    <div class="bar" style="height:<?= $altura ?>%"></div>
                    <span><?= $mesesAbrev[$indiceMes] ?? $mes["mes"] ?></span>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <div class="card">
          <div class="card-head"><h3>Distribuição por categoria</h3></div>
          <div class="card-body">
            <div class="donut" style="background:conic-gradient(<?= e(implode(",", $segmentos)) ?>)">
              <div class="donut-label"><b>100%</b><span>do arrecadado</span></div>
            </div>
            <div class="legend mt-24">
              <?php if (count($legenda) === 0): ?>
                <div class="legend-item">Sem valores arrecadados.</div>
              <?php else: ?>
                <?php foreach ($legenda as $item): ?>
                  <div class="legend-item">
                    <span class="sw" style="background:<?= e($item["cor"]) ?>"></span>
                    <?= e($item["nome"]) ?>
                    <b><?= number_format($item["percentagem"], 1, ",", " ") ?>%</b>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>

      <div class="card mt-24">
        <div class="card-head">
          <h3>Campanhas com maior arrecadação</h3>
          <a class="btn btn-sm btn-outline" href="pendentes.php">Validar campanhas</a>
        </div>
        <div class="table-wrap" style="border:0;border-radius:0">
          <table class="table">
            <thead>
              <tr>
                <th>Campanha</th>
                <th>Categoria</th>
                <th>Arrecadado</th>
                <th>Apoiadores</th>
                <th style="min-width:160px">Progresso</th>
              </tr>
            </thead>
            <tbody id="tabela-top">
              <?php if (count($topCampanhas) === 0): ?>
                <tr><td colspan="5"><div class="empty"><b>Sem arrecadação</b>Ainda não existem doações registadas.</div></td></tr>
              <?php else: ?>
                <?php foreach ($topCampanhas as $campanha): ?>
                  <?php
                    $idCat = $campanhasController->idCategoria($campanha->getIdCampanha());
                    $percentagem = pct($campanha->getValorArrecadado(), $campanha->getMetaFinanceira());
                  ?>
                  <tr>
                    <td><a href="../publico/campanha.php?id=<?= (int) $campanha->getIdCampanha() ?>"><?= e($campanha->getTitulo()) ?></a></td>
                    <td><?= e($idCat === null ? "—" : ($nomeCategoria[$idCat] ?? "—")) ?></td>
                    <td><b><?= mt($campanha->getValorArrecadado()) ?></b></td>
                    <td><?= number_format($doacoesController->contarApoiadoresPorCampanha($campanha->getIdCampanha()), 0, ",", " ") ?></td>
                    <td>
                      <div class="progress-row"><span class="text-sm text-muted">de <?= mt($campanha->getMetaFinanceira()) ?></span><b><?= $percentagem ?>%</b></div>
                      <div class="progress thin"><span style="width:<?= $percentagem ?>%"></span></div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="grid grid-2 mt-24">
        <div class="card card-pad">
          <h4>Resumo do período</h4>
          <p class="text-sm text-muted mb-0">O relatório inclui todas as doações confirmadas, o estado de cada campanha e a respectiva prestação de contas. Os dados podem ser exportados em CSV para análise em folha de cálculo.</p>
        </div>
        <div class="card card-soft card-pad">
          <div class="attention">
            <?= icone("shield", "icon-lg") ?>
            <div>
              <b>Integridade dos dados</b>
              <p class="text-sm mb-0">Os relatórios são gerados a partir dos registos de doações e não podem ser editados manualmente (RNF2).</p>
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
