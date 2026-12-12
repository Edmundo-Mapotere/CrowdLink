<?php
require_once __DIR__ . "/../../bootstrap.php";

exigirLogin();
$utilizador = utilizadorActual();
if ($utilizador["tipo"] !== "criador") {
    flash("warning", "A prestação de contas é gerida pela conta do criador.");
    redirecionar($utilizador["tipo"] === "administrador" ? "../admin/pendentes.php" : "minhas-doacoes.php");
}

$campanhasController = new CampanhaController();
$prestacoesController = new PrestacaoContasController();
$anexosController = new AnexoController();
$idCriador = (int) $utilizador["idPapel"];

$campanhas = $campanhasController->porCriador($idCriador);
$porId = [];
foreach ($campanhas as $item) {
    $porId[(int) $item->getIdCampanha()] = $item;
}

$idSeleccionada = isset($_GET["campanha"]) ? (int) $_GET["campanha"] : 0;
if (!isset($porId[$idSeleccionada])) {
    $idSeleccionada = count($campanhas) > 0 ? (int) $campanhas[0]->getIdCampanha() : 0;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $acao = $_POST["acao"] ?? "";
    $idCampanha = (int) ($_POST["idCampanha"] ?? 0);

    if (!isset($porId[$idCampanha])) {
        flash("danger", "Campanha inválida ou sem permissão.");
        redirecionar("prestacao-contas.php");
    }

    if ($acao === "adicionar") {
        $descricao = trim($_POST["descricao"] ?? "");
        $valor = $_POST["valor"] ?? "";
        $data = $_POST["data"] ?? date("Y-m-d");

        try {
            $idPrestacao = $prestacoesController->registar($idCampanha, $descricao, $valor, $data);
            if ($idPrestacao === false) {
                flash("danger", "Não foi possível registar a despesa. Verifique a descrição, o valor e a data.");
            } else {
                $erros = [];
                foreach (normalizarFicheiros("comprovativo") as $ficheiro) {
                    $erro = guardarAnexo($ficheiro, $idCampanha, $idPrestacao, "comprovativo");
                    if ($erro !== null) {
                        $erros[] = $erro;
                    }
                }
                if (count($erros) > 0) {
                    flash("warning", "Despesa registada, mas o comprovativo não foi guardado: " . implode(" ", $erros));
                } else {
                    flash("success", "Despesa registada na prestação de contas.");
                }
            }
        } catch (Exception $ex) {
            flash("danger", $ex->getMessage());
        }
        redirecionar("prestacao-contas.php?campanha=" . $idCampanha);
    }

    if ($acao === "remover") {
        $idPrestacao = (int) ($_POST["id"] ?? 0);
        $prestacao = $prestacoesController->buscarPorId($idPrestacao);

        if ($prestacao === null || (int) $prestacao->getIdCampanha() !== $idCampanha) {
            flash("danger", "Despesa inválida.");
        } else {
            foreach ($anexosController->listarPorPrestacao($idPrestacao) as $anexo) {
                $caminho = __DIR__ . "/../../" . $anexo->getCaminho();
                if (is_file($caminho)) {
                    @unlink($caminho);
                }
            }
            if ($prestacoesController->apagar($idPrestacao)) {
                flash("success", "Despesa removida da prestação de contas.");
            } else {
                flash("danger", "Não foi possível remover a despesa.");
            }
        }
        redirecionar("prestacao-contas.php?campanha=" . $idCampanha);
    }
}

$campanha = $idSeleccionada > 0 ? $porId[$idSeleccionada] : null;
$prestacoes = $campanha === null ? [] : $prestacoesController->listarPorCampanha($idSeleccionada);
$gasto = $campanha === null ? 0 : $prestacoesController->totalUtilizado($idSeleccionada);
$recebido = $campanha === null ? 0 : $campanha->getValorArrecadado();
$execucao = $recebido > 0 ? (int) round(($gasto / $recebido) * 100) : 0;

$activo = "prestacao";
$crumbs = "Painel / <b>Prestação de contas</b>";
?>
<!DOCTYPE html>
<html lang="pt-MZ">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Prestação de contas — Apoia</title>
<link rel="stylesheet" href="../../public/css/estilo.css">
</head>
<body data-page="prestacao-contas">

<div class="app-shell">
  <?php require __DIR__ . "/../layout/sidebar.php"; ?>

  <div class="app-main">
    <?php require __DIR__ . "/../layout/topbar.php"; ?>

    <main class="page">
      <div class="page-head">
        <div>
          <h1>Prestação de contas</h1>
          <p>Registe as despesas da campanha e publique o relatório para os apoiadores.</p>
        </div>
        <div class="flex gap-8">
          <?php if (count($campanhas) > 0): ?>
            <form method="get" action="prestacao-contas.php">
              <select class="select" name="campanha" style="width:auto" onchange="this.form.submit()">
                <?php foreach ($campanhas as $item): ?>
                  <option value="<?= (int) $item->getIdCampanha() ?>"<?= (int) $item->getIdCampanha() === $idSeleccionada ? " selected" : "" ?>><?= e($item->getTitulo()) ?></option>
                <?php endforeach; ?>
              </select>
            </form>
            <?php if ($campanha !== null): ?>
              <a class="btn btn-primary" href="../publico/campanha.php?id=<?= (int) $campanha->getIdCampanha() ?>#contas">
                <?= icone("eye") ?> Ver contas públicas
              </a>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      </div>

      <?php mostrarFlash(); ?>

      <?php if (count($campanhas) === 0): ?>
        <div class="empty mt-32">
          <b>Ainda não tem campanhas</b>
          Crie uma campanha para poder registar a prestação de contas.
          <div class="mt-16"><a class="btn btn-primary" href="nova-campanha.php">Criar campanha</a></div>
        </div>
      <?php else: ?>
        <div class="alert alert-info">
          <?= icone("shield") ?>
          <div>
            <b>Prestação de contas pública</b>
            Cada despesa deve ter um comprovativo. O relatório fica visível na página da campanha.
          </div>
        </div>

        <div class="stat-grid">
          <div class="stat">
            <div class="stat-label">Recebido</div>
            <div class="stat-value"><?= mt($recebido) ?></div>
            <div class="stat-note">Doações confirmadas</div>
            <span class="stat-icon"><?= icone("wallet") ?></span>
          </div>
          <div class="stat">
            <div class="stat-label">Gasto</div>
            <div class="stat-value"><?= mt($gasto) ?></div>
            <div class="stat-note">Despesas registadas</div>
            <span class="stat-icon amber"><?= icone("file") ?></span>
          </div>
          <div class="stat">
            <div class="stat-label">Saldo</div>
            <div class="stat-value"><?= mt($recebido - $gasto) ?></div>
            <div class="stat-note">Disponível</div>
            <span class="stat-icon blue"><?= icone("target") ?></span>
          </div>
          <div class="stat">
            <div class="stat-label">Execução</div>
            <div class="stat-value"><?= $execucao ?>%</div>
            <div class="stat-note">Do valor recebido</div>
            <span class="stat-icon rose"><?= icone("chart") ?></span>
          </div>
        </div>

        <div class="card mt-24">
          <div class="card-head">
            <div>
              <h3>Despesas da campanha</h3>
              <p class="text-sm text-muted mb-0"><?= e($campanha->getTitulo()) ?></p>
            </div>
            <button class="btn btn-primary btn-sm" type="button" data-modal-open="#modal-despesa">
              <?= icone("plus") ?> Adicionar despesa
            </button>
          </div>
          <div class="card-body" style="padding-bottom:0">
            <div class="progress-row"><span class="text-sm text-muted">Execução do orçamento</span><b><?= $execucao ?>%</b></div>
            <div class="progress"><span style="width:<?= min(100, $execucao) ?>%"></span></div>
          </div>
          <div class="table-wrap" style="border:0;border-radius:0;margin-top:18px">
            <table class="table">
              <thead>
                <tr>
                  <th>Descrição</th>
                  <th>Valor</th>
                  <th>Comprovativo</th>
                  <th class="text-right">Acções</th>
                </tr>
              </thead>
              <tbody id="tabela-despesas">
                <?php if (count($prestacoes) === 0): ?>
                  <tr><td colspan="4"><div class="empty"><b>Sem despesas registadas</b>Adicione a primeira despesa da campanha.</div></td></tr>
                <?php else: ?>
                  <?php foreach ($prestacoes as $prestacao): ?>
                    <tr>
                      <td>
                        <b><?= e($prestacao->getDescricao()) ?></b>
                        <div class="text-sm text-muted"><?= dataCurta($prestacao->getData()) ?></div>
                      </td>
                      <td><?= mt2($prestacao->getValorUtilizado()) ?></td>
                      <td>
                        <?php $comprovativos = $anexosController->listarPorPrestacao($prestacao->getIdPrestacaoContas()); ?>
                        <?php if (count($comprovativos) === 0): ?>
                          <span class="text-sm text-muted">Sem ficheiro</span>
                        <?php else: ?>
                          <?php foreach ($comprovativos as $comprovativo): ?>
                            <a class="badge badge-success" href="../../<?= e($comprovativo->getCaminho()) ?>" target="_blank" rel="noopener"><?= icone("file") ?><?= e($comprovativo->getNomeFicheiro()) ?></a>
                          <?php endforeach; ?>
                        <?php endif; ?>
                      </td>
                      <td class="text-right">
                        <form method="post" action="prestacao-contas.php?campanha=<?= $idSeleccionada ?>" data-confirmar="Remover esta despesa da prestação de contas?">
                          <input type="hidden" name="acao" value="remover">
                          <input type="hidden" name="idCampanha" value="<?= $idSeleccionada ?>">
                          <input type="hidden" name="id" value="<?= (int) $prestacao->getIdPrestacaoContas() ?>">
                          <button class="btn btn-icon btn-outline" type="submit" aria-label="Remover despesa"><?= icone("trash") ?></button>
                        </form>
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
            <h4>Actualizações para apoiadores</h4>
            <p class="text-sm text-muted">Ao registar despesas, os apoiadores podem consultar a prestação de contas na página pública da campanha.</p>
            <a class="btn btn-outline mt-8" href="../publico/campanha.php?id=<?= (int) $campanha->getIdCampanha() ?>#contas"><?= icone("eye") ?> Consultar página pública</a>
          </div>
          <div class="card card-soft card-pad">
            <h4>Boas práticas</h4>
            <ul class="text-sm text-muted" style="padding-left:18px;margin:0">
              <li>Registe as despesas à medida que acontecem.</li>
              <li>Anexe sempre factura ou recibo.</li>
              <li>Explique desvios ao orçamento inicial.</li>
              <li>Publique actualizações pelo menos uma vez por mês.</li>
            </ul>
          </div>
        </div>
      <?php endif; ?>
    </main>
  </div>
</div>

<?php if ($campanha !== null): ?>
<div class="modal-backdrop" id="modal-despesa">
  <div class="modal">
    <div class="modal-head">
      <div>
        <h3>Adicionar despesa</h3>
        <p class="text-sm text-muted mb-0">Toda a despesa deve ter um comprovativo associado.</p>
      </div>
      <button class="modal-close" type="button" data-modal-close aria-label="Fechar"><?= icone("x") ?></button>
    </div>
    <form method="post" action="prestacao-contas.php?campanha=<?= $idSeleccionada ?>" enctype="multipart/form-data">
      <input type="hidden" name="acao" value="adicionar">
      <input type="hidden" name="idCampanha" value="<?= $idSeleccionada ?>">
      <div class="modal-body">
        <div class="field">
          <label for="despesa-desc">Descrição <span class="req">*</span></label>
          <input class="input" id="despesa-desc" name="descricao" type="text" maxlength="5000" placeholder="Ex.: Compra de medicamentos essenciais" required>
        </div>
        <div class="field">
          <label for="despesa-valor">Valor <span class="req">*</span></label>
          <div class="input-group">
            <input class="input" id="despesa-valor" name="valor" type="number" min="1" step="0.01" placeholder="180000" required>
            <span class="addon">MT</span>
          </div>
        </div>
        <div class="field">
          <label for="despesa-data">Data <span class="req">*</span></label>
          <input class="input" id="despesa-data" name="data" type="date" value="<?= date("Y-m-d") ?>" required>
        </div>
        <div class="field">
          <label for="despesa-comprovativo">Comprovativo</label>
          <input class="input" id="despesa-comprovativo" name="comprovativo" type="file" accept=".pdf,.jpg,.jpeg,.png">
          <div class="hint">PDF, JPG ou PNG · máximo 10 MB.</div>
        </div>
      </div>
      <div class="modal-foot">
        <button class="btn btn-outline" type="button" data-modal-close>Cancelar</button>
        <button class="btn btn-primary" type="submit">Guardar despesa</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<script src="../../public/vendor/jquery.min.js"></script>
<script src="../../public/js/app.js"></script>
</body>
</html>
