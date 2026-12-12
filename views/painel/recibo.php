<?php
require_once __DIR__ . "/../../bootstrap.php";

exigirLogin();
$utilizador = utilizadorActual();
$doacoesController = new DoacaoController();
$campanhasController = new CampanhaController();
$metodosDAO = new MetodoPagamentoDAO();

$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;
$doacao = $doacoesController->buscarPorId($id);

$autorizado = false;
if ($doacao !== null) {
    if ($utilizador["tipo"] === "administrador") {
        $autorizado = true;
    } elseif ($utilizador["tipo"] === "apoiador" && (int) $doacao->getIdApoiador() === (int) $utilizador["idPapel"]) {
        $autorizado = true;
    } elseif ($utilizador["tipo"] === "criador") {
        $campanha = $campanhasController->buscarPorId($doacao->getIdCampanha());
        $autorizado = $campanha !== null && (int) $campanha->getIdCriador() === (int) $utilizador["idPapel"];
    }
}

if ($doacao === null || !$autorizado) {
    http_response_code(404);
    die("Recibo não encontrado ou sem permissão para o consultar.");
}

$campanha = $campanhasController->buscarPorId($doacao->getIdCampanha());
$metodo = $metodosDAO->buscarPorId($doacao->getIdMetodoPagamento());
$doador = (new UtilizadorDAO())->buscarPorId($doacao->getIdApoiador());

$activo = "doacoes";
$crumbs = "Área do apoiador / <b>Recibo</b>";
?>
<!DOCTYPE html>
<html lang="pt-MZ">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Recibo #<?= (int) $doacao->getIdDoacao() ?> — Apoia</title>
<link rel="stylesheet" href="../../public/css/estilo.css">
</head>
<body data-page="recibo">

<div class="app-shell">
  <?php require __DIR__ . "/../layout/sidebar.php"; ?>

  <div class="app-main">
    <?php require __DIR__ . "/../layout/topbar.php"; ?>

    <main class="page" style="max-width:760px">
      <div class="page-head">
        <div>
          <h1>Recibo de doação</h1>
          <p>Comprovativo interno da contribuição registada na plataforma.</p>
        </div>
        <div class="flex gap-8">
          <a class="btn btn-outline" href="minhas-doacoes.php"><?= icone("arrow-left") ?> Voltar</a>
          <button class="btn btn-primary" type="button" onclick="window.print()"><?= icone("download") ?> Imprimir</button>
        </div>
      </div>

      <div class="card card-pad">
        <div class="flex-between gap-16 flex-wrap">
          <div>
            <div class="footer-brand"><span class="brand-mark">A</span> Apoia</div>
            <p class="text-sm text-muted mb-0">Plataforma de Financiamento Colectivo</p>
          </div>
          <div class="text-right">
            <b>Recibo #<?= (int) $doacao->getIdDoacao() ?></b>
            <div class="text-sm text-muted"><?= dataCurta($doacao->getData()) ?></div>
          </div>
        </div>

        <hr>

        <div class="grid grid-2">
          <div>
            <div class="text-xs text-muted strong" style="text-transform:uppercase;letter-spacing:.06em">Doador</div>
            <div class="strong"><?= e($doador === null ? "Apoiador" : $doador->getNome()) ?></div>
            <?php if ($doacao->getAnonima()): ?>
              <span class="badge badge-dark mt-8">Doação anónima</span>
            <?php endif; ?>
          </div>
          <div class="text-right">
            <div class="text-xs text-muted strong" style="text-transform:uppercase;letter-spacing:.06em">Método</div>
            <div class="strong"><?= e($metodo === null ? "—" : $metodo->getNome()) ?></div>
          </div>
        </div>

        <hr>

        <div>
          <div class="text-xs text-muted strong" style="text-transform:uppercase;letter-spacing:.06em">Campanha</div>
          <div class="strong"><?= e($campanha === null ? "Campanha #" . $doacao->getIdCampanha() : $campanha->getTitulo()) ?></div>
          <?php if ($campanha !== null): ?>
            <a class="text-sm" href="../publico/campanha.php?id=<?= (int) $campanha->getIdCampanha() ?>">Ver página da campanha</a>
          <?php endif; ?>
        </div>

        <hr>

        <div class="flex-between">
          <span class="text-muted">Valor da contribuição</span>
          <b style="font-size:1.6rem"><?= mt2($doacao->getValor()) ?></b>
        </div>
        <div class="flex-between mt-8">
          <span class="text-muted">Estado</span>
          <?= $doacao->getEstado() === "confirmada" ? '<span class="badge badge-success">Confirmada</span>' : '<span class="badge badge-dark">' . e(ucfirst($doacao->getEstado())) . '</span>' ?>
        </div>

        <hr>
        <p class="text-xs text-muted mb-0">Documento gerado electronicamente pela plataforma Apoia para fins de comprovativo interno. Não constitui comprovativo fiscal de pagamento.</p>
      </div>
    </main>
  </div>
</div>

<script src="../../public/vendor/jquery.min.js"></script>
<script src="../../public/js/app.js"></script>
</body>
</html>
