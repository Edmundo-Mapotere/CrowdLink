<?php
require_once __DIR__ . "/../../bootstrap.php";

exigirTipo(["administrador"]);
$utilizador = utilizadorActual();

$campanhasController = new CampanhaController();
$validacoesController = new ValidacaoController();
$notificacoesController = new NotificacaoController();
$anexosController = new AnexoController();
$utilizadoresDAO = new UtilizadorDAO();
$categoriasController = new CategoriaController();

$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;
$campanha = $campanhasController->buscarPorId($id);

if ($campanha === null) {
    http_response_code(404);
    die("Campanha não encontrada.");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $acao = $_POST["acao"] ?? "";

    if ($campanha->getEstado() !== "pendente") {
        flash("warning", "Esta campanha já foi analisada e não está pendente.");
        redirecionar("pendentes.php");
    }

    if ($acao === "aprovar") {
        if ($validacoesController->aprovar((int) $utilizador["idPapel"], $id)) {
            $notificacoesController->enviar(
                (int) $campanha->getIdCriador(),
                "validacao",
                'A campanha "' . $campanha->getTitulo() . '" foi aprovada e está publicada na plataforma.'
            );
            flash("success", "Campanha aprovada e publicada. O criador foi notificado.");
        } else {
            flash("danger", "Não foi possível aprovar a campanha.");
        }
        redirecionar("pendentes.php");
    }

    if ($acao === "rejeitar") {
        $motivo = trim($_POST["motivo"] ?? "");
        if (mb_strlen($motivo) < 15) {
            flash("danger", "Indique um motivo de rejeição com pelo menos 15 caracteres.");
            redirecionar("validar.php?id=" . $id);
        }

        if ($validacoesController->rejeitar((int) $utilizador["idPapel"], $id, $motivo)) {
            $notificacoesController->enviar(
                (int) $campanha->getIdCriador(),
                "validacao",
                'A campanha "' . $campanha->getTitulo() . '" foi rejeitada. Motivo: ' . $motivo
            );
            flash("success", "Campanha rejeitada e criador notificado.");
        } else {
            flash("danger", "Não foi possível rejeitar a campanha.");
        }
        redirecionar("pendentes.php");
    }
}

$criador = $utilizadoresDAO->buscarPorId($campanha->getIdCriador());
$criadorNome = $criador === null ? "Criador" : $criador->getNome();
$criadorEmail = $criador === null ? "" : $criador->getEmail();
$criadorRegisto = $criador === null ? null : $criador->getDataRegisto();
$idCategoria = $campanhasController->idCategoria($id);
$categoria = $idCategoria === null ? null : $categoriasController->buscarPorId($idCategoria);
$categoriaNome = $categoria === null ? "Campanha" : $categoria->getNome();
$documentos = $anexosController->listarPorCampanha($id);
$historico = $validacoesController->listarPorCampanha($id);

$activo = "pendentes";
$crumbs = '<a href="pendentes.php">Campanhas pendentes</a> / <b>Análise</b>';
?>
<!DOCTYPE html>
<html lang="pt-MZ">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Validar campanha — Apoia</title>
<link rel="stylesheet" href="../../public/css/estilo.css">
</head>
<body data-page="admin-validar">

<div class="app-shell">
  <?php require __DIR__ . "/../layout/sidebar.php"; ?>

  <div class="app-main">
    <?php require __DIR__ . "/../layout/topbar.php"; ?>

    <main class="page">
      <div class="page-head">
        <div>
          <h1>Análise da campanha</h1>
          <p>Verifique a informação e os documentos antes de tomar uma decisão.</p>
        </div>
        <a class="btn btn-outline" href="pendentes.php">
          <?= icone("arrow-left") ?> Voltar à fila
        </a>
      </div>

      <?php mostrarFlash(); ?>

      <div class="alert alert-info">
        <?= icone("shield") ?>
        <div>
          <b>Checklist de validação</b>
          Criador identificado · Meta e prazo coerentes · Orçamento detalhado · Documentos legíveis · Causa permitida pelos termos.
        </div>
      </div>

      <div class="grid" style="grid-template-columns:1.7fr .8fr;align-items:start">
        <div class="grid">
          <div class="card">
            <div class="campaign-thumb thumb-<?= (($campanha->getIdCampanha() - 1) % 8) + 1 ?>" style="height:200px;border-radius:16px 16px 0 0">
              <span class="badge badge-glass"><?= icone(categoriaIcone($categoriaNome)) ?><?= e($categoriaNome) ?></span>
            </div>
            <div class="card-body">
              <h2 style="font-size:1.5rem"><?= e($campanha->getTitulo()) ?></h2>
              <p class="text-muted"><?= e(resumoCampanha($campanha->getDescricao(), 260)) ?></p>

              <div class="grid grid-3 mt-16">
                <div>
                  <div class="text-xs text-muted strong" style="text-transform:uppercase;letter-spacing:.06em">Meta financeira</div>
                  <div class="strong"><?= mt($campanha->getMetaFinanceira()) ?></div>
                </div>
                <div>
                  <div class="text-xs text-muted strong" style="text-transform:uppercase;letter-spacing:.06em">Data limite</div>
                  <div class="strong"><?= dataLonga($campanha->getDataLimite()) ?></div>
                </div>
                <div>
                  <div class="text-xs text-muted strong" style="text-transform:uppercase;letter-spacing:.06em">Início</div>
                  <div class="strong"><?= dataLonga($campanha->getDataInicio()) ?></div>
                </div>
              </div>
            </div>
          </div>

          <div class="card">
            <div class="card-head"><h3>Descrição apresentada</h3></div>
            <div class="card-body">
              <p class="text-sm" style="color:var(--ink-2)"><?= nl2br(e($campanha->getDescricao())) ?></p>
              <div class="flex gap-8 flex-wrap mt-8">
                <span class="badge badge-primary">Meta definida</span>
                <span class="badge badge-primary"><?= count($documentos) ?> documento<?= count($documentos) === 1 ? "" : "s" ?></span>
                <span class="badge badge-success">Criador identificado</span>
              </div>
            </div>
          </div>

          <div class="card">
            <div class="card-head">
              <h3>Documentos de suporte</h3>
              <span class="text-sm text-muted"><?= count($documentos) ?> ficheiro<?= count($documentos) === 1 ? "" : "s" ?></span>
            </div>
            <div class="card-body">
              <?php if (count($documentos) === 0): ?>
                <p class="text-sm text-muted mb-0">Esta campanha não tem documentos anexados.</p>
              <?php else: ?>
                <?php foreach ($documentos as $documento): ?>
                  <div class="flex-between gap-12" style="padding:10px 0;border-bottom:1px solid var(--line)">
                    <span class="flex gap-8"><?= icone("file") ?><?= e($documento->getNomeFicheiro()) ?></span>
                    <a class="btn btn-sm btn-outline" href="../../<?= e($documento->getCaminho()) ?>" target="_blank" rel="noopener"><?= icone("eye") ?>Abrir</a>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <aside class="grid">
          <div class="card card-pad">
            <h4>Dados do criador</h4>
            <div class="creator-row mt-16">
              <span class="avatar lg"><?= e(iniciais($criadorNome)) ?></span>
              <div>
                <b><?= e($criadorNome) ?></b>
                <div class="text-sm text-muted"><?= e($criadorEmail) ?></div>
              </div>
            </div>
            <hr>
            <div class="flex-between text-sm mb-8"><span class="text-muted">Perfil</span><b>Criador</b></div>
            <div class="flex-between text-sm mb-8"><span class="text-muted">Registo</span><b><?= $criadorRegisto === null ? "—" : dataCurta($criadorRegisto) ?></b></div>
            <div class="flex-between text-sm"><span class="text-muted">Estado</span><span><?= badgeEstado($campanha->getEstado()) ?></span></div>
          </div>

          <?php if ($campanha->getEstado() === "pendente"): ?>
            <div class="card card-pad" id="acoes-validacao">
              <h4>Decisão</h4>
              <p class="text-sm text-muted">A aprovação publica a campanha imediatamente. A rejeição exige justificação e notifica o criador.</p>

              <form method="post" action="validar.php?id=<?= $id ?>">
                <input type="hidden" name="acao" value="aprovar">
                <button class="btn btn-success btn-block" type="submit">
                  <?= icone("check") ?> Aprovar e publicar
                </button>
              </form>
              <button class="btn btn-outline btn-block mt-8" type="button" data-modal-open="#modal-rejeitar">
                <?= icone("x") ?> Rejeitar campanha
              </button>
            </div>
          <?php else: ?>
            <div class="alert alert-<?= $campanha->getEstado() === "aprovada" ? "success" : "danger" ?>">
              <?= icone($campanha->getEstado() === "aprovada" ? "check" : "x") ?>
              <div>
                <b>Campanha <?= e(nomeEstado($campanha->getEstado())) ?></b>
                Esta campanha já foi analisada e não pode ser decidida novamente.
              </div>
            </div>
          <?php endif; ?>

          <?php if (count($historico) > 0): ?>
            <div class="card card-pad">
              <h4>Histórico de decisões</h4>
              <?php foreach ($historico as $registo): ?>
                <div class="text-sm" style="padding:8px 0;border-bottom:1px solid var(--line)">
                  <b><?= e(nomeEstado($registo->getDecisao())) ?></b> · <?= dataCurta($registo->getData()) ?>
                  <?php if ($registo->getMotivoRejeicao()): ?>
                    <div class="text-muted"><?= e($registo->getMotivoRejeicao()) ?></div>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <div class="card card-soft card-pad">
            <div class="attention">
              <?= icone("alert", "icon-lg") ?>
              <div>
                <b>Regra do sistema</b>
                <p class="text-sm mb-0">Nenhuma campanha é publicada sem validação prévia do administrador (RF6).</p>
              </div>
            </div>
          </div>
        </aside>
      </div>
    </main>
  </div>
</div>

<?php if ($campanha->getEstado() === "pendente"): ?>
<div class="modal-backdrop" id="modal-rejeitar">
  <div class="modal">
    <div class="modal-head">
      <div>
        <h3>Rejeitar campanha</h3>
        <p class="text-sm text-muted mb-0">O motivo é enviado ao criador e fica registado.</p>
      </div>
      <button class="modal-close" type="button" data-modal-close aria-label="Fechar"><?= icone("x") ?></button>
    </div>
    <form method="post" action="validar.php?id=<?= $id ?>">
      <input type="hidden" name="acao" value="rejeitar">
      <div class="modal-body">
        <div class="field">
          <label for="motivo-rejeicao">Motivo da rejeição <span class="req">*</span></label>
          <textarea class="textarea" id="motivo-rejeicao" name="motivo" placeholder="Ex.: O orçamento não discrimina os custos de formadores e equipamento." required minlength="15"></textarea>
          <div class="hint">Mínimo 15 caracteres. Seja específico para que o criador possa corrigir.</div>
        </div>
        <label class="check">
          <input type="checkbox" checked disabled>
          <span>Notificar o criador com o motivo indicado.</span>
        </label>
      </div>
      <div class="modal-foot">
        <button class="btn btn-outline" type="button" data-modal-close>Cancelar</button>
        <button class="btn btn-danger" type="submit">Confirmar rejeição</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<script src="../../public/vendor/jquery.min.js"></script>
<script src="../../public/js/app.js"></script>
</body>
</html>
