<?php
require_once __DIR__ . "/../../bootstrap.php";

$campanhasController = new CampanhaController();
$doacoesController = new DoacaoController();
$prestacoesController = new PrestacaoContasController();
$anexosController = new AnexoController();
$utilizadoresDAO = new UtilizadorDAO();
$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;
$campanha = $campanhasController->buscarPorId($id);

$utilizador = utilizadorActual();
$admin = $utilizador !== null && $utilizador["tipo"] === "administrador";
$proprietario = $utilizador !== null
    && $utilizador["tipo"] === "criador"
    && (int) $utilizador["idPapel"] === (int) ($campanha === null ? 0 : $campanha->getIdCriador());
$publica = $campanha !== null && in_array($campanha->getEstado(), ["aprovada", "encerrada"], true);

if ($campanha === null || (!$publica && !$admin && !$proprietario)) {
    http_response_code(404);
    ?>
    <!DOCTYPE html>
    <html lang="pt-MZ">
    <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <title>Campanha não encontrada — Apoia</title>
      <link rel="stylesheet" href="../../public/css/estilo.css">
    </head>
    <body>
      <?php require __DIR__ . "/../layout/header.php"; ?>
      <main class="page" style="max-width:760px;margin:0 auto">
        <div class="empty mt-32"><b>Campanha não encontrada</b>A campanha indicada não existe ou ainda não foi publicada.</div>
        <p class="text-center"><a class="btn btn-primary" href="explorar.php">Voltar às campanhas</a></p>
      </main>
      <?php require __DIR__ . "/../layout/footer.php"; ?>
      <script src="../../public/vendor/jquery.min.js"></script>
      <script src="../../public/js/app.js"></script>
    </body>
    </html>
    <?php
    exit;
}

/* Doação */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["acao"]) && $_POST["acao"] === "doar") {
    exigirLogin();
    $u = utilizadorActual();
    if ($u["tipo"] !== "apoiador") {
        flash("warning", "Apenas contas de apoiador podem contribuir.");
        redirecionar("campanha.php?id=" . $id);
    }
    if ($campanha->getEstado() !== "aprovada") {
        flash("warning", "Esta campanha já não está a receber doações.");
        redirecionar("campanha.php?id=" . $id);
    }

    $metodo = (int) ($_POST["metodo"] ?? 0);
    $valor = (float) ($_POST["valor"] ?? 0);
    $anonima = isset($_POST["anonima"]);
    try {
        $resultado = $doacoesController->registar($u["idPapel"], $id, $metodo, $valor, $anonima);
        if ($resultado === false) {
            flash("danger", "Não foi possível registar a doação. Verifique o valor e o método indicados.");
        } else {
            flash("success", "Doação registada com sucesso. Obrigado pelo seu apoio.");
        }
    } catch (Exception $ex) {
        flash("danger", $ex->getMessage());
    }
    redirecionar("campanha.php?id=" . $id . "#contribuicoes");
}

$categoriaId = $campanhasController->idCategoria($id);
$categoria = $categoriaId === null ? null : (new CategoriaDAO())->buscarPorId($categoriaId);
$categoriaNome = $categoria === null ? "Campanha" : $categoria->getNome();
$criador = $utilizadoresDAO->buscarPorId($campanha->getIdCriador());
$criadorNome = $criador === null ? "Criador" : $criador->getNome();
$criadorEmail = $criador === null ? "" : $criador->getEmail();
$anexos = $anexosController->listarPorCampanha($id);
$doacoes = $doacoesController->listarPorCampanha($id);
$apoiadores = $doacoesController->contarApoiadoresPorCampanha($id);
$prestacoes = $prestacoesController->listarPorCampanha($id);
$gasto = $prestacoesController->totalUtilizado($id);
$metodos = (new MetodoPagamentoDAO())->getAll();

$percentagem = pct($campanha->getValorArrecadado(), $campanha->getMetaFinanceira());
$falta = max(0, $campanha->getMetaFinanceira() - $campanha->getValorArrecadado());
$thumb = (($campanha->getIdCampanha() - 1) % 8) + 1;

$cacheDoador = [];
$nomeDoador = function ($idApoiador, $anonima) use ($utilizadoresDAO, &$cacheDoador) {
    if ($anonima) {
        return "Apoiador anónimo";
    }
    if (!isset($cacheDoador[$idApoiador])) {
        $u = $utilizadoresDAO->buscarPorId($idApoiador);
        $cacheDoador[$idApoiador] = $u === null ? "Apoiador" : $u->getNome();
    }
    return $cacheDoador[$idApoiador];
};

$relacionadas = [];
foreach ($campanhasController->listar() as $outra) {
    if ($outra->getIdCampanha() !== $campanha->getIdCampanha() && $outra->getEstado() === "aprovada") {
        $relacionadas[] = $outra;
    }
}
usort($relacionadas, function ($a, $b) use ($campanhasController, $categoriaId) {
    $catA = $campanhasController->idCategoria($a->getIdCampanha());
    $catB = $campanhasController->idCategoria($b->getIdCampanha());
    $prioA = $catA === $categoriaId ? 0 : 1;
    $prioB = $catB === $categoriaId ? 0 : 1;
    if ($prioA !== $prioB) {
        return $prioA - $prioB;
    }
    return strtotime($b->getDataInicio()) - strtotime($a->getDataInicio());
});
$relacionadas = array_slice($relacionadas, 0, 3);
?>
<!DOCTYPE html>
<html lang="pt-MZ">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($campanha->getTitulo()) ?> — Apoia</title>
<link rel="stylesheet" href="../../public/css/estilo.css">
</head>
<body>

<?php require __DIR__ . "/../layout/header.php"; ?>

<main class="page" style="max-width:1180px;margin:0 auto">
  <p class="crumbs text-sm text-muted mt-8">
    <a href="index.php">Início</a> / <a href="explorar.php">Campanhas</a> / <span><?= e($categoriaNome) ?></span>
  </p>
  <?php mostrarFlash(); ?>

  <div class="detail-grid mt-16">
    <div>
      <div class="detail-cover thumb-<?= $thumb ?>">
        <div class="cover-tags">
          <span class="badge badge-glass"><?= icone(categoriaIcone($categoriaNome)) ?><?= e($categoriaNome) ?></span>
          <span class="badge badge-glass"><?= badgeEstado($campanha->getEstado()) ?></span>
        </div>
      </div>

      <div class="mt-24">
        <h1 style="font-size:2rem"><?= e($campanha->getTitulo()) ?></h1>
        <p class="text-muted"><?= e(resumoCampanha($campanha->getDescricao(), 260)) ?></p>

        <div class="flex-between gap-16 flex-wrap mt-16">
          <div class="creator-row">
            <span class="avatar lg"><?= e(iniciais($criadorNome)) ?></span>
            <div>
              <b><?= e($criadorNome) ?></b>
              <div class="text-sm text-muted"><?= e($criadorEmail) ?> · criador</div>
            </div>
          </div>
          <div class="flex gap-8">
            <span class="badge badge-primary"><?= icone("calendar") ?> Início <?= dataCurta($campanha->getDataInicio()) ?></span>
            <span class="badge badge-dark"><?= icone("clock") ?> <?= e(prazoTexto($campanha->getDataLimite(), $campanha->getEstado())) ?></span>
          </div>
        </div>
      </div>

      <div class="tabs mt-24">
        <button class="tab is-active" type="button" data-tab="descricao">Descrição</button>
        <button class="tab" type="button" data-tab="documentos">Documentos</button>
        <button class="tab" type="button" data-tab="contribuicoes">Contribuições</button>
        <button class="tab" type="button" data-tab="contas">Prestação de contas</button>
      </div>

      <div class="tab-panel is-active" data-panel="descricao">
        <div class="text-sm" style="color:var(--ink-2)"><?= nl2br(e($campanha->getDescricao())) ?></div>
        <div class="card card-soft card-pad mt-24">
          <div class="attention">
            <?= icone("shield", "icon-lg") ?>
            <div>
              <b>Campanha validada pela administração</b>
              <p class="text-sm mb-0">Os documentos de suporte foram analisados antes da publicação. A prestação de contas fica disponível a todos os apoiadores.</p>
            </div>
          </div>
        </div>
      </div>

      <div class="tab-panel" data-panel="documentos">
        <h3>Documentos de suporte</h3>
        <p class="text-sm text-muted">Ficheiros carregados pelo criador e verificados pela administração.</p>
        <div>
          <?php if (count($anexos) === 0): ?>
            <p class="text-muted text-sm mb-0">Esta campanha ainda não tem documentos anexados.</p>
          <?php else: ?>
            <?php foreach ($anexos as $anexo): ?>
              <div class="flex-between gap-12" style="padding:10px 0;border-bottom:1px solid var(--line)">
                <span class="flex gap-8"><?= icone("file") ?><span><?= e($anexo->getNomeFicheiro()) ?></span></span>
                <a class="btn btn-sm btn-outline" href="../../<?= e($anexo->getCaminho()) ?>" target="_blank" rel="noopener"><?= icone("download") ?>Abrir</a>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

      <div class="tab-panel" data-panel="contribuicoes">
        <h3>Contribuições recentes</h3>
        <div class="donor-list">
          <?php if (count($doacoes) === 0): ?>
            <p class="text-muted text-sm">Ainda não existem contribuições para esta campanha.</p>
          <?php else: ?>
            <?php foreach ($doacoes as $doacao): ?>
              <div class="donor">
                <span class="avatar <?= $doacao->getAnonima() ? "amber" : "" ?>"><?= e($doacao->getAnonima() ? "?" : iniciais($nomeDoador($doacao->getIdApoiador(), false))) ?></span>
                <div class="donor-info">
                  <b><?= e($nomeDoador($doacao->getIdApoiador(), $doacao->getAnonima())) ?></b>
                  <span><?= dataCurta($doacao->getData()) ?></span>
                </div>
                <span class="amount"><?= mt($doacao->getValor()) ?></span>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

      <div class="tab-panel" data-panel="contas">
        <h3>Prestação de contas</h3>
        <div class="stat-grid">
          <div class="stat">
            <div class="stat-label">Recebido</div>
            <div class="stat-value"><?= mt($campanha->getValorArrecadado()) ?></div>
            <span class="stat-icon"><?= icone("wallet") ?></span>
          </div>
          <div class="stat">
            <div class="stat-label">Gasto</div>
            <div class="stat-value"><?= mt($gasto) ?></div>
            <span class="stat-icon amber"><?= icone("file") ?></span>
          </div>
          <div class="stat">
            <div class="stat-label">Saldo</div>
            <div class="stat-value"><?= mt($campanha->getValorArrecadado() - $gasto) ?></div>
            <span class="stat-icon blue"><?= icone("target") ?></span>
          </div>
          <div class="stat">
            <div class="stat-label">Execução</div>
            <div class="stat-value"><?= $campanha->getValorArrecadado() > 0 ? round(($gasto / $campanha->getValorArrecadado()) * 100) : 0 ?>%</div>
            <span class="stat-icon rose"><?= icone("chart") ?></span>
          </div>
        </div>

        <div class="table-wrap mt-24">
          <table class="table">
            <thead><tr><th>Descrição</th><th>Valor</th><th>Data</th><th>Comprovativo</th></tr></thead>
            <tbody>
              <?php if (count($prestacoes) === 0): ?>
                <tr><td colspan="4"><div class="empty"><b>Sem despesas registadas</b>O criador ainda não publicou despesas.</div></td></tr>
              <?php else: ?>
                <?php foreach ($prestacoes as $prestacao): ?>
                  <tr>
                    <td><?= e($prestacao->getDescricao()) ?></td>
                    <td><?= mt2($prestacao->getValorUtilizado()) ?></td>
                    <td><?= dataCurta($prestacao->getData()) ?></td>
                    <td>
                      <?php $comprovativos = $anexosController->listarPorPrestacao($prestacao->getIdPrestacaoContas()); ?>
                      <?php foreach ($comprovativos as $comprovativo): ?>
                        <a class="badge badge-success" href="../../<?= e($comprovativo->getCaminho()) ?>" target="_blank" rel="noopener"><?= icone("file") ?><?= e($comprovativo->getNomeFicheiro()) ?></a>
                      <?php endforeach; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <aside class="donate-card">
      <div class="card card-pad">
        <div class="progress-row">
          <span><b><?= mt($campanha->getValorArrecadado()) ?></b></span>
          <b><?= $percentagem ?>%</b>
        </div>
        <div class="progress"><span style="width:<?= $percentagem ?>%"></span></div>
        <p class="text-sm text-muted mt-8 mb-0">arrecadados de <b><?= mt($campanha->getMetaFinanceira()) ?></b> · faltam <b><?= mt($falta) ?></b></p>

        <div class="flex gap-24 mt-16 text-sm">
          <div><b><?= number_format($apoiadores, 0, ",", " ") ?></b><div class="text-muted">apoiadores</div></div>
          <div><b><?= e(prazoTexto($campanha->getDataLimite(), $campanha->getEstado())) ?></b><div class="text-muted"><?= dataLonga($campanha->getDataLimite()) ?></div></div>
        </div>

        <?php if ($campanha->getEstado() === "aprovada"): ?>
          <button class="btn btn-primary btn-lg btn-block mt-24" type="button" data-modal-open="#modal-doar">Contribuir agora</button>
        <?php else: ?>
          <button class="btn btn-outline btn-lg btn-block mt-24" type="button" disabled>Doações encerradas</button>
        <?php endif; ?>

        <hr>
        <div class="flex gap-8 text-sm text-muted">
          <?= icone("lock") ?>
          <span>Doação registada internamente para fins académicos. Não são processados pagamentos reais.</span>
        </div>
      </div>

      <div class="card card-pad mt-16">
        <h4 class="mb-8">Métodos aceites</h4>
        <div class="flex gap-8 flex-wrap">
          <?php foreach ($metodos as $metodo): ?>
            <span class="badge badge-dark"><?= e($metodo->getNome()) ?></span>
          <?php endforeach; ?>
        </div>
      </div>
    </aside>
  </div>

  <section class="section-tight">
    <div class="section-head">
      <div>
        <span class="eyebrow-dark">Também precisa de apoio</span>
        <h2>Campanhas relacionadas</h2>
      </div>
      <a class="btn btn-outline" href="explorar.php">Ver todas</a>
    </div>
    <div class="campaign-grid">
      <?php foreach ($relacionadas as $outra): ?>
        <?php
          $idCatOutra = $campanhasController->idCategoria($outra->getIdCampanha());
          $catOutra = "Campanha";
          if ($idCatOutra !== null) {
              $objCategoria = (new CategoriaDAO())->buscarPorId($idCatOutra);
              if ($objCategoria !== null) {
                  $catOutra = $objCategoria->getNome();
              }
          }
        ?>
        <?= cartaoCampanha($outra, $catOutra, $nomeDoador($outra->getIdCriador(), false), $doacoesController->contarApoiadoresPorCampanha($outra->getIdCampanha())) ?>
      <?php endforeach; ?>
      <?php if (count($relacionadas) === 0): ?>
        <p class="text-muted text-sm">Não existem outras campanhas publicadas.</p>
      <?php endif; ?>
    </div>
  </section>
</main>

<div class="modal-backdrop" id="modal-doar">
  <div class="modal">
    <div class="modal-head">
      <div>
        <h3>Contribuir para esta campanha</h3>
        <p class="text-sm text-muted mb-0">Escolha um valor ou indique outro montante.</p>
      </div>
      <button class="modal-close" type="button" data-modal-close aria-label="Fechar"><?= icone("x") ?></button>
    </div>
    <?php if ($utilizador === null): ?>
      <div class="modal-body">
        <div class="alert alert-warning">
          <?= icone("lock") ?>
          <div><b>Precisa de iniciar sessão</b>Entre com uma conta de apoiador para contribuir.</div>
        </div>
        <a class="btn btn-primary btn-block" href="../auth/entrar.php">Entrar</a>
      </div>
    <?php elseif ($utilizador["tipo"] !== "apoiador"): ?>
      <div class="modal-body">
        <div class="alert alert-info">
          <?= icone("alert") ?>
          <div><b>Perfil sem permissão</b>Apenas contas de apoiador podem registar doações.</div>
        </div>
      </div>
    <?php else: ?>
      <form method="post" action="campanha.php?id=<?= $id ?>">
        <input type="hidden" name="acao" value="doar">
        <div class="modal-body">
          <div class="donate-amounts" id="doar-montantes">
            <?php foreach ([200, 500, 1000, 2500, 5000, 10000] as $valorRapido): ?>
              <button type="button" data-valor="<?= $valorRapido ?>"><?= number_format($valorRapido, 0, ",", " ") ?></button>
            <?php endforeach; ?>
          </div>

          <div class="field">
            <label for="doar-valor">Montante (MT) <span class="req">*</span></label>
            <div class="input-group">
              <input class="input" id="doar-valor" name="valor" type="number" min="50" step="50" placeholder="500" required>
              <span class="addon">MT</span>
            </div>
          </div>

          <div class="field">
            <label for="doar-metodo">Método de pagamento</label>
            <select class="select" id="doar-metodo" name="metodo" required>
              <?php foreach ($metodos as $metodo): ?>
                <option value="<?= (int) $metodo->getIdMetodoPagamento() ?>"><?= e($metodo->getNome()) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <label class="check mt-8">
            <input type="checkbox" name="anonima" value="1">
            <span>Quero que a minha doação apareça como anónima.</span>
          </label>
        </div>
        <div class="modal-foot">
          <button class="btn btn-outline" type="button" data-modal-close>Cancelar</button>
          <button class="btn btn-primary" type="submit">Confirmar doação</button>
        </div>
      </form>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . "/../layout/footer.php"; ?>

<script src="../../public/vendor/jquery.min.js"></script>
<script src="../../public/js/app.js"></script>
</body>
</html>
