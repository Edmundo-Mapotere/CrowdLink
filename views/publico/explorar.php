<?php
require_once __DIR__ . "/../../bootstrap.php";

$campanhasController = new CampanhaController();
$categoriasController = new CategoriaController();
$utilizadoresDAO = new UtilizadorDAO();
$doacoesController = new DoacaoController();

$q = isset($_GET["q"]) ? trim($_GET["q"]) : "";
$cat = isset($_GET["cat"]) ? (int) $_GET["cat"] : 0;
$ordem = isset($_GET["ordem"]) ? $_GET["ordem"] : "recentes";
if (!in_array($ordem, ["recentes", "financiadas", "prazo", "meta"], true)) {
    $ordem = "recentes";
}

$campanhas = $cat > 0 ? $campanhasController->porCategoria($cat) : $campanhasController->listar($q);
$campanhas = array_values(array_filter($campanhas, function ($c) {
    return $c->getEstado() === "aprovada";
}));

if ($cat > 0 && $q !== "") {
    $campanhas = array_values(array_filter($campanhas, function ($c) use ($q) {
        return mb_stripos($c->getTitulo(), $q) !== false
            || mb_stripos($c->getDescricao(), $q) !== false;
    }));
}

usort($campanhas, function ($a, $b) use ($ordem) {
    if ($ordem === "financiadas") {
        return pct($b->getValorArrecadado(), $b->getMetaFinanceira())
             - pct($a->getValorArrecadado(), $a->getMetaFinanceira());
    }
    if ($ordem === "prazo") {
        return strtotime($a->getDataLimite()) - strtotime($b->getDataLimite());
    }
    if ($ordem === "meta") {
        return $b->getMetaFinanceira() <=> $a->getMetaFinanceira();
    }
    return strtotime($b->getDataInicio()) - strtotime($a->getDataInicio());
});

$categorias = $categoriasController->listar();
$nomeCategoria = [];
foreach ($categorias as $categoria) {
    $nomeCategoria[$categoria->getIdCategoria()] = $categoria->getNome();
}

$cacheCriador = [];
$cacheApoiadores = [];
$nomeCriador = function ($id) use ($utilizadoresDAO, &$cacheCriador) {
    if (!isset($cacheCriador[$id])) {
        $u = $utilizadoresDAO->buscarPorId($id);
        $cacheCriador[$id] = $u === null ? "Criador" : $u->getNome();
    }
    return $cacheCriador[$id];
};
$apoiadoresDe = function ($id) use ($doacoesController, &$cacheApoiadores) {
    if (!isset($cacheApoiadores[$id])) {
        $cacheApoiadores[$id] = $doacoesController->contarApoiadoresPorCampanha($id);
    }
    return $cacheApoiadores[$id];
};

$total = count($campanhas);
?>
<!DOCTYPE html>
<html lang="pt-MZ">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Explorar campanhas — Apoia</title>
<link rel="stylesheet" href="../../public/css/estilo.css">
</head>
<body>

<?php require __DIR__ . "/../layout/header.php"; ?>

<main>
  <section class="section-tight" style="background:#fff;border-bottom:1px solid var(--line)">
    <div class="container">
      <?php mostrarFlash(); ?>
      <div class="flex-between gap-16 flex-wrap">
        <div>
          <h1 style="margin-bottom:4px">Explorar campanhas</h1>
          <p class="text-muted mb-0">
            <span><?= $total ?> <?= $total === 1 ? "campanha" : "campanhas" ?></span>
            <?php if ($q !== ""): ?><span>para “<?= e($q) ?>”</span><?php endif; ?>
          </p>
        </div>
        <form class="flex gap-8" method="get" action="explorar.php" style="flex:1;max-width:440px">
          <?php if ($cat > 0): ?><input type="hidden" name="cat" value="<?= $cat ?>"><?php endif; ?>
          <div class="input-group w-100">
            <input class="input" type="search" name="q" value="<?= e($q) ?>" placeholder="Pesquisar por título, causa ou organização">
            <span class="addon"><?= icone("search") ?></span>
          </div>
        </form>
      </div>

      <div class="flex-between gap-16 flex-wrap mt-16">
        <div class="chip-row">
          <a class="chip<?= $cat === 0 ? " is-active" : "" ?>" href="explorar.php<?= $q !== "" ? "?q=" . urlencode($q) : "" ?>">Todas</a>
          <?php foreach ($categorias as $categoria): ?>
            <a class="chip<?= $cat === $categoria->getIdCategoria() ? " is-active" : "" ?>"
               href="explorar.php?cat=<?= (int) $categoria->getIdCategoria() ?><?= $q !== "" ? "&q=" . urlencode($q) : "" ?>">
              <?= e($categoria->getNome()) ?>
            </a>
          <?php endforeach; ?>
        </div>
        <form method="get" action="explorar.php" class="flex gap-8">
          <?php if ($q !== ""): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
          <?php if ($cat > 0): ?><input type="hidden" name="cat" value="<?= $cat ?>"><?php endif; ?>
          <label class="text-sm text-muted" for="filtro-ordem">Ordenar por</label>
          <select class="select" id="filtro-ordem" name="ordem" style="width:auto" onchange="this.form.submit()">
            <option value="recentes"<?= $ordem === "recentes" ? " selected" : "" ?>>Mais recentes</option>
            <option value="financiadas"<?= $ordem === "financiadas" ? " selected" : "" ?>>Mais financiadas</option>
            <option value="prazo"<?= $ordem === "prazo" ? " selected" : "" ?>>A terminar</option>
            <option value="meta"<?= $ordem === "meta" ? " selected" : "" ?>>Meta mais alta</option>
          </select>
        </form>
      </div>
    </div>
  </section>

  <section class="section-tight">
    <div class="container">
      <div class="campaign-grid" id="grelha-explorar">
        <?php foreach ($campanhas as $campanha): ?>
          <?php
            $idCat = $campanhasController->idCategoria($campanha->getIdCampanha());
            $catNome = $idCat !== null && isset($nomeCategoria[$idCat]) ? $nomeCategoria[$idCat] : "Campanha";
          ?>
          <?= cartaoCampanha($campanha, $catNome, $nomeCriador($campanha->getIdCriador()), $apoiadoresDe($campanha->getIdCampanha())) ?>
        <?php endforeach; ?>
        <?php if ($total === 0): ?>
          <div class="empty" style="grid-column:1/-1"><b>Nenhuma campanha encontrada</b>Tente outra pesquisa ou remova os filtros aplicados.</div>
        <?php endif; ?>
      </div>

      <div class="card card-soft card-pad mt-32 text-center">
        <h3>Não encontrou o que procurava?</h3>
        <p class="text-muted">Todas as campanhas são validadas antes da publicação. Se tem um projecto, pode submetê-lo para análise.</p>
        <a class="btn btn-primary" href="../painel/nova-campanha.php">Submeter a minha campanha</a>
      </div>
    </div>
  </section>
</main>

<?php require __DIR__ . "/../layout/footer.php"; ?>

<script src="../../public/vendor/jquery.min.js"></script>
<script src="../../public/js/app.js"></script>
</body>
</html>
