<?php
require_once __DIR__ . "/../../bootstrap.php";

exigirLogin();
$utilizador = utilizadorActual();
$campanhasController = new CampanhaController();
$doacoesController = new DoacaoController();
$metodosDAO = new MetodoPagamentoDAO();

$doacoes = [];
$total = 0;
$campanhasApoiadas = 0;

if ($utilizador["tipo"] === "apoiador") {
    $doacoes = $doacoesController->listarPorApoiador((int) $utilizador["idPapel"]);
    $campanhasApoiadas = count(array_unique(array_map(function ($d) {
        return (int) $d->getIdCampanha();
    }, $doacoes)));
    foreach ($doacoes as $doacao) {
        $total += $doacao->getValor();
    }
}

$media = count($doacoes) > 0 ? $total / count($doacoes) : 0;

$titulos = [];
foreach ($campanhasController->listar() as $campanha) {
    $titulos[(int) $campanha->getIdCampanha()] = $campanha->getTitulo();
}

$metodos = [];
foreach ($metodosDAO->getAll() as $metodo) {
    $metodos[(int) $metodo->getIdMetodoPagamento()] = $metodo->getNome();
}

$activo = "doacoes";
$crumbs = "Área do apoiador / <b>As minhas doações</b>";
?>
<!DOCTYPE html>
<html lang="pt-MZ">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>As minhas doações — Apoia</title>
<link rel="stylesheet" href="../../public/css/estilo.css">
</head>
<body data-page="minhas-doacoes">

<div class="app-shell">
  <?php require __DIR__ . "/../layout/sidebar.php"; ?>

  <div class="app-main">
    <?php require __DIR__ . "/../layout/topbar.php"; ?>

    <main class="page">
      <div class="page-head">
        <div>
          <h1>As minhas doações</h1>
          <p>Histórico completo das contribuições e respectivos recibos.</p>
        </div>
        <a class="btn btn-primary" href="../publico/explorar.php">
          <?= icone("compass") ?> Descobrir campanhas
        </a>
      </div>

      <?php mostrarFlash(); ?>

      <?php if ($utilizador["tipo"] !== "apoiador"): ?>
        <div class="empty mt-32">
          <b>Histórico reservado a apoiadores</b>
          A sua conta é de <?= e($utilizador["tipo"]) ?>. As contribuições que recebe podem ser consultadas na prestação de contas de cada campanha.
          <div class="mt-16 flex gap-8" style="justify-content:center">
            <a class="btn btn-primary" href="../publico/explorar.php">Explorar campanhas</a>
            <?php if ($utilizador["tipo"] === "criador"): ?>
              <a class="btn btn-outline" href="prestacao-contas.php">Prestação de contas</a>
            <?php endif; ?>
          </div>
        </div>
      <?php else: ?>
        <div class="stat-grid">
          <div class="stat">
            <div class="stat-label">Total doado</div>
            <div class="stat-value"><?= mt($total) ?></div>
            <div class="stat-note">Todas as contribuições</div>
            <span class="stat-icon"><?= icone("heart") ?></span>
          </div>
          <div class="stat">
            <div class="stat-label">Doações</div>
            <div class="stat-value"><?= count($doacoes) ?></div>
            <div class="stat-note">Registos confirmados</div>
            <span class="stat-icon blue"><?= icone("wallet") ?></span>
          </div>
          <div class="stat">
            <div class="stat-label">Doação média</div>
            <div class="stat-value"><?= mt($media) ?></div>
            <div class="stat-note">Por contribuição</div>
            <span class="stat-icon amber"><?= icone("chart") ?></span>
          </div>
          <div class="stat">
            <div class="stat-label">Campanhas apoiadas</div>
            <div class="stat-value"><?= $campanhasApoiadas ?></div>
            <div class="stat-note">Projectos diferentes</div>
            <span class="stat-icon rose"><?= icone("target") ?></span>
          </div>
        </div>

        <div class="card mt-24">
          <div class="card-head">
            <h3>Histórico</h3>
            <div class="flex gap-8">
              <label class="text-sm text-muted" for="filtro-metodo">Método</label>
              <select class="select" id="filtro-metodo" style="width:auto">
                <option value="todas">Todos</option>
                <?php foreach ($metodos as $nomeMetodo): ?>
                  <option value="<?= e($nomeMetodo) ?>"><?= e($nomeMetodo) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="table-wrap" style="border:0;border-radius:0">
            <table class="table">
              <thead>
                <tr>
                  <th>Data</th>
                  <th>Campanha</th>
                  <th>Valor</th>
                  <th>Método</th>
                  <th>Visibilidade</th>
                  <th class="text-right">Recibo</th>
                </tr>
              </thead>
              <tbody id="tabela-doacoes">
                <?php if (count($doacoes) === 0): ?>
                  <tr>
                    <td colspan="6">
                      <div class="empty">
                        <b>Ainda não fez doações</b>
                        Descubra campanhas validadas e apoie a primeira causa.
                        <div class="mt-16"><a class="btn btn-primary" href="../publico/explorar.php">Explorar campanhas</a></div>
                      </div>
                    </td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($doacoes as $doacao): ?>
                    <?php
                      $idCampanha = (int) $doacao->getIdCampanha();
                      $nomeMetodo = $metodos[(int) $doacao->getIdMetodoPagamento()] ?? "—";
                      $titulo = $titulos[$idCampanha] ?? "Campanha #" . $idCampanha;
                    ?>
                    <tr data-metodo="<?= e($nomeMetodo) ?>">
                      <td><?= dataCurta($doacao->getData()) ?></td>
                      <td><a href="../publico/campanha.php?id=<?= $idCampanha ?>"><?= e($titulo) ?></a></td>
                      <td><b><?= mt2($doacao->getValor()) ?></b></td>
                      <td><?= e($nomeMetodo) ?></td>
                      <td><?= $doacao->getAnonima() ? '<span class="badge badge-dark">Anónima</span>' : '<span class="badge badge-primary">Pública</span>' ?></td>
                      <td class="text-right">
                        <a class="btn btn-sm btn-outline" href="recibo.php?id=<?= (int) $doacao->getIdDoacao() ?>"><?= icone("file") ?>Recibo</a>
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
                <b>Doações anónimas</b>
                <p class="text-sm mb-0">Quando escolhe doar de forma anónima, o seu nome não aparece na página da campanha, mas o valor é contabilizado normalmente.</p>
              </div>
            </div>
          </div>
          <div class="card card-dark card-pad">
            <h4>O seu impacto</h4>
            <p class="text-sm mb-0">Já apoiou <?= $campanhasApoiadas ?> <?= $campanhasApoiadas === 1 ? "campanha" : "campanhas" ?>. Consulte a prestação de contas de cada uma na página do projecto.</p>
          </div>
        </div>
      <?php endif; ?>
    </main>
  </div>
</div>

<script src="../../public/vendor/jquery.min.js"></script>
<script src="../../public/js/app.js"></script>
</body>
</html>
