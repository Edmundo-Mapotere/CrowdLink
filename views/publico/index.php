<?php
require_once __DIR__ . "/../../bootstrap.php";

$campanhasController = new CampanhaController();
$categoriasController = new CategoriaController();
$utilizadoresDAO = new UtilizadorDAO();
$doacoesController = new DoacaoController();

$todas = $campanhasController->listar();
$aprovadas = array_values(array_filter($todas, function ($c) {
    return $c->getEstado() === "aprovada";
}));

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

$totalArrecadado = 0;
foreach ($aprovadas as $campanha) {
    $totalArrecadado += $campanha->getValorArrecadado();
}
$totalApoiadores = $doacoesController->contarApoiadores();

$destaques = array_slice($aprovadas, 0, 3);
$recentes = array_slice($aprovadas, 0, 3);
$hero = count($aprovadas) > 0 ? $aprovadas[0] : null;
$heroCategoria = "—";
$heroCriador = "—";
if ($hero !== null) {
    $idCat = $campanhasController->idCategoria($hero->getIdCampanha());
    $heroCategoria = $idCat !== null && isset($nomeCategoria[$idCat]) ? $nomeCategoria[$idCat] : "Campanha";
    $heroCriador = $nomeCriador($hero->getIdCriador());
}
?>
<!DOCTYPE html>
<html lang="pt-MZ">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Apoia — Plataforma de Financiamento Colectivo</title>
<meta name="description" content="Plataforma de financiamento colectivo para projectos, iniciativas e causas em Moçambique.">
<link rel="stylesheet" href="../../public/css/estilo.css">
</head>
<body>

<?php require __DIR__ . "/../layout/header.php"; ?>

<section class="hero">
  <div class="container">
    <?php mostrarFlash(); ?>
    <div class="hero-grid">
      <div>
        <span class="eyebrow">Plataforma de financiamento colectivo</span>
        <h1 class="mt-16">Transforme boas ideias em projectos que acontecem.</h1>
        <p class="lead">Publique a sua campanha, mostre que é séria e receba contribuições de apoiadores em todo o país. Acompanhe o valor arrecadado em tempo real e preste contas de cada metical.</p>

        <form class="hero-busca flex gap-8 mt-24" style="max-width:520px" method="get" action="explorar.php">
          <input class="input" type="search" name="q" placeholder="Procurar campanhas por tema, causa ou organização" aria-label="Pesquisar campanhas">
          <button class="btn btn-accent" type="submit">Procurar</button>
        </form>

        <div class="hero-stats">
          <div><b><?= mt($totalArrecadado) ?></b><span>arrecadados nas campanhas activas</span></div>
          <div><b><?= count($aprovadas) ?></b><span>campanhas publicadas</span></div>
          <div><b><?= number_format($totalApoiadores, 0, ",", " ") ?></b><span>apoiadores registados</span></div>
        </div>
      </div>

      <div class="hero-card">
        <div id="hero-campanha">
          <?php if ($hero !== null): ?>
            <?php $percentagemHero = pct($hero->getValorArrecadado(), $hero->getMetaFinanceira()); ?>
            <a href="campanha.php?id=<?= (int) $hero->getIdCampanha() ?>" class="campaign-thumb thumb-<?= (($hero->getIdCampanha() - 1) % 8) + 1 ?>" style="display:block;border-radius:14px;text-decoration:none">
              <span class="badge badge-glass"><?= icone("heart") ?>Em destaque</span>
            </a>
            <div class="mt-16 flex-between gap-12">
              <div>
                <small class="text-muted"><?= e($heroCategoria) ?></small>
                <h3 style="margin:2px 0 0;font-size:1.05rem"><a href="campanha.php?id=<?= (int) $hero->getIdCampanha() ?>"><?= e($hero->getTitulo()) ?></a></h3>
              </div>
            </div>
            <div class="mini-progress">
              <div class="progress-row mt-8"><span><b><?= mt($hero->getValorArrecadado()) ?></b> de <?= mt($hero->getMetaFinanceira()) ?></span><b><?= $percentagemHero ?>%</b></div>
              <div class="progress"><span style="width:<?= $percentagemHero ?>%"></span></div>
              <div class="campaign-meta mt-8">
                <span><?= icone("users") ?> <?= number_format($apoiadoresDe($hero->getIdCampanha()), 0, ",", " ") ?> apoiadores</span>
                <span>•</span>
                <span><?= e(prazoTexto($hero->getDataLimite(), $hero->getEstado())) ?></span>
              </div>
            </div>
          <?php else: ?>
            <div class="empty"><b>Ainda não há campanhas publicadas</b>Submeta a primeira campanha para validação.</div>
          <?php endif; ?>
        </div>
        <a class="btn btn-primary btn-block mt-16" href="explorar.php">Ver todas as campanhas</a>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head">
      <div>
        <span class="eyebrow-dark">Em destaque</span>
        <h2>Campanhas que precisam de apoio agora</h2>
        <p>Campanhas validadas pela equipa de administração e com prestação de contas pública.</p>
      </div>
      <a class="btn btn-outline" href="explorar.php">Ver todas</a>
    </div>
    <div class="campaign-grid" id="grelha-destaques">
      <?php foreach ($destaques as $campanha): ?>
        <?php
          $idCat = $campanhasController->idCategoria($campanha->getIdCampanha());
          $catNome = $idCat !== null && isset($nomeCategoria[$idCat]) ? $nomeCategoria[$idCat] : "Campanha";
        ?>
        <?= cartaoCampanha($campanha, $catNome, $nomeCriador($campanha->getIdCriador()), $apoiadoresDe($campanha->getIdCampanha()), ["destaque" => true]) ?>
      <?php endforeach; ?>
      <?php if (count($destaques) === 0): ?>
        <div class="empty" style="grid-column:1/-1"><b>Nenhuma campanha em destaque</b>As campanhas aprovadas aparecem aqui.</div>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="section-tight" style="background:#fff;border-top:1px solid var(--line);border-bottom:1px solid var(--line)">
  <div class="container">
    <div class="section-head">
      <div>
        <span class="eyebrow-dark">Explorar por tema</span>
        <h2>Escolha a causa que quer apoiar</h2>
      </div>
    </div>
    <div class="chip-row">
      <?php foreach ($categorias as $categoria): ?>
        <a class="chip" href="explorar.php?cat=<?= (int) $categoria->getIdCategoria() ?>"><?= e($categoria->getNome()) ?></a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head">
      <div>
        <span class="eyebrow-dark">Novas campanhas</span>
        <h2>Começaram há pouco tempo</h2>
      </div>
    </div>
    <div class="campaign-grid" id="grelha-recentes">
      <?php foreach ($recentes as $campanha): ?>
        <?php
          $idCat = $campanhasController->idCategoria($campanha->getIdCampanha());
          $catNome = $idCat !== null && isset($nomeCategoria[$idCat]) ? $nomeCategoria[$idCat] : "Campanha";
        ?>
        <?= cartaoCampanha($campanha, $catNome, $nomeCriador($campanha->getIdCriador()), $apoiadoresDe($campanha->getIdCampanha())) ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section" id="como-funciona" style="background:#fff;border-top:1px solid var(--line)">
  <div class="container">
    <div class="section-head">
      <div>
        <span class="eyebrow-dark">Como funciona</span>
        <h2>Três passos para financiar a sua causa</h2>
        <p>O fluxo do sistema garante que nenhuma campanha é publicada sem validação prévia.</p>
      </div>
    </div>
    <div class="grid grid-3">
      <div class="card card-pad">
        <span class="stat-icon" style="position:static;margin-bottom:14px"><?= icone("edit") ?></span>
        <h3>1. Crie a campanha</h3>
        <p class="text-muted text-sm mb-0">Indique o título, a categoria, a meta financeira, a data limite e carregue os documentos de suporte.</p>
      </div>
      <div class="card card-pad">
        <span class="stat-icon amber" style="position:static;margin-bottom:14px"><?= icone("shield") ?></span>
        <h3>2. Aguarde a validação</h3>
        <p class="text-muted text-sm mb-0">O administrador analisa a campanha e aprova ou rejeita com justificação. O criador é notificado.</p>
      </div>
      <div class="card card-pad">
        <span class="stat-icon blue" style="position:static;margin-bottom:14px"><?= icone("heart") ?></span>
        <h3>3. Receba apoio</h3>
        <p class="text-muted text-sm mb-0">Os apoiadores contribuem, o valor arrecadado actualiza em tempo real e as contas ficam públicas.</p>
      </div>
    </div>

    <div class="card card-dark card-pad mt-32">
      <div class="flex-between gap-24 flex-wrap">
        <div style="max-width:34rem">
          <h3>Tem um projecto à espera de arrancar?</h3>
          <p class="mb-0">Crie a sua campanha em poucos minutos. A validação prévia protege criadores e apoiadores.</p>
        </div>
        <a class="btn btn-accent btn-lg" href="../painel/nova-campanha.php">Criar campanha</a>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . "/../layout/footer.php"; ?>

<script src="../../public/vendor/jquery.min.js"></script>
<script src="../../public/js/app.js"></script>
</body>
</html>
