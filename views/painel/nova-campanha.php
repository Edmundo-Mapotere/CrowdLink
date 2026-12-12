<?php
require_once __DIR__ . "/../../bootstrap.php";

exigirLogin();
$utilizador = utilizadorActual();
if ($utilizador["tipo"] !== "criador") {
    flash("warning", "Apenas contas de criador podem submeter campanhas.");
    redirecionar($utilizador["tipo"] === "administrador" ? "../admin/pendentes.php" : "minhas-doacoes.php");
}

$categoriasController = new CategoriaController();
$campanhasController = new CampanhaController();
$categorias = $categoriasController->listar();

$valores = [
    "titulo" => "",
    "categoria" => "",
    "meta" => "",
    "prazo" => "",
    "descricao" => "",
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $valores["titulo"] = trim($_POST["titulo"] ?? "");
    $valores["categoria"] = (int) ($_POST["categoria"] ?? 0);
    $valores["meta"] = trim($_POST["meta"] ?? "");
    $valores["prazo"] = trim($_POST["prazo"] ?? "");
    $valores["descricao"] = trim($_POST["descricao"] ?? "");

    if ($valores["categoria"] <= 0) {
        flash("danger", "Escolha uma categoria para a campanha.");
    } else {
        try {
            $idCampanha = $campanhasController->criar(
                (int) $utilizador["idPapel"],
                $valores["titulo"],
                $valores["descricao"],
                $valores["meta"],
                date("Y-m-d"),
                $valores["prazo"],
                $valores["categoria"]
            );

            if ($idCampanha === false) {
                flash("danger", "Não foi possível criar a campanha. Verifique o título, a descrição, a meta e a data limite.");
            } else {
                $erros = [];
                foreach (normalizarFicheiros("ficheiros") as $ficheiro) {
                    $erro = guardarAnexo($ficheiro, $idCampanha, null, "documento");
                    if ($erro !== null) {
                        $erros[] = $erro;
                    }
                }

                if (count($erros) > 0) {
                    flash("warning", "Campanha submetida, mas alguns documentos não foram guardados: " . implode(" ", $erros));
                } else {
                    flash("success", "Campanha submetida para validação. Será notificado quando o administrador decidir.");
                }
                redirecionar("painel.php");
            }
        } catch (Exception $ex) {
            flash("danger", $ex->getMessage());
        }
    }
}

$activo = "nova";
$crumbs = "Painel / <b>Nova campanha</b>";
?>
<!DOCTYPE html>
<html lang="pt-MZ">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Nova campanha — Apoia</title>
<link rel="stylesheet" href="../../public/css/estilo.css">
</head>
<body data-page="nova-campanha">

<div class="app-shell">
  <?php require __DIR__ . "/../layout/sidebar.php"; ?>

  <div class="app-main">
    <?php require __DIR__ . "/../layout/topbar.php"; ?>

    <main class="page">
      <div class="page-head">
        <div>
          <h1>Nova campanha</h1>
          <p>Preencha os dados. A campanha fica pendente até ser validada pelo administrador.</p>
        </div>
        <a class="btn btn-outline" href="painel.php">
          <?= icone("arrow-left") ?> Voltar
        </a>
      </div>

      <?php mostrarFlash(); ?>

      <div class="steps">
        <div class="step is-active"><b>1</b> Dados da campanha</div>
        <div class="step"><b>2</b> Documentos</div>
        <div class="step"><b>3</b> Validação</div>
      </div>

      <div class="grid" style="grid-template-columns:1.7fr .8fr;align-items:start">
        <form class="card" id="form-nova" method="post" action="nova-campanha.php" enctype="multipart/form-data">
          <div class="card-head">
            <h3>Informação principal</h3>
            <span class="badge badge-warning">Rascunho</span>
          </div>

          <div class="card-body">
            <div class="form-grid">
              <div class="field span-2">
                <label for="campo-titulo">Título da campanha <span class="req">*</span></label>
                <input class="input" id="campo-titulo" name="titulo" type="text" maxlength="150" value="<?= e($valores["titulo"]) ?>" placeholder="Ex.: Clínica móvel para o distrito de Marracuene" required>
                <div class="hint">Um título claro e específico. Máximo 150 caracteres.</div>
              </div>

              <div class="field">
                <label for="campo-categoria">Categoria <span class="req">*</span></label>
                <select class="select" id="campo-categoria" name="categoria" required>
                  <option value="">Selecione…</option>
                  <?php foreach ($categorias as $categoria): ?>
                    <option value="<?= (int) $categoria->getIdCategoria() ?>"<?= (int) $valores["categoria"] === (int) $categoria->getIdCategoria() ? " selected" : "" ?>><?= e($categoria->getNome()) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="field">
                <label for="campo-meta">Meta financeira <span class="req">*</span></label>
                <div class="input-group">
                  <input class="input" id="campo-meta" name="meta" type="number" min="1" step="0.01" value="<?= e($valores["meta"]) ?>" placeholder="850000" required>
                  <span class="addon">MT</span>
                </div>
                <div class="hint">Valor total que pretende arrecadar.</div>
              </div>

              <div class="field">
                <label for="campo-prazo">Data limite <span class="req">*</span></label>
                <input class="input" id="campo-prazo" name="prazo" type="date" min="<?= date("Y-m-d", strtotime("+1 day")) ?>" value="<?= e($valores["prazo"]) ?>" required>
                <div class="hint">A campanha encerra automaticamente nesta data.</div>
              </div>

              <div class="field span-2">
                <label for="campo-descricao">Descrição do projecto <span class="req">*</span></label>
                <textarea class="textarea" id="campo-descricao" name="descricao" maxlength="5000" placeholder="Explique o problema, o que pretende fazer, como e em quanto tempo. Indique também como os fundos serão aplicados." required><?= e($valores["descricao"]) ?></textarea>
                <div class="flex-between">
                  <div class="hint">Descreva o projecto com o máximo de detalhe possível.</div>
                  <div class="hint"><span id="conta-descricao"><?= mb_strlen($valores["descricao"]) ?></span>/5000</div>
                </div>
              </div>

              <div class="field span-2">
                <label>Documentos de suporte</label>
                <div class="file-drop" id="zona-ficheiros">
                  <?= icone("upload", "icon-lg") ?>
                  <div><b>Clique para carregar</b> ou arraste os ficheiros para aqui</div>
                  <div class="text-xs mt-8">PDF, JPG ou PNG · máximo 10 MB por ficheiro</div>
                  <input type="file" id="campo-ficheiros" name="ficheiros[]" class="sr-only" multiple accept=".pdf,.jpg,.jpeg,.png">
                </div>
                <div id="lista-ficheiros" class="mt-8"></div>
                <div class="hint">Os documentos ajudam o administrador a validar a campanha.</div>
              </div>
            </div>
          </div>

          <div class="card-foot flex-between gap-12 flex-wrap">
            <span class="text-sm text-muted">Ao submeter, aceita os termos da plataforma.</span>
            <div class="flex gap-8">
              <button class="btn btn-outline" type="reset">Limpar</button>
              <button class="btn btn-primary" id="btn-submeter" type="submit">
                <?= icone("send") ?> Submeter para validação
              </button>
            </div>
          </div>
        </form>

        <aside class="card card-pad">
          <h4 class="mb-8">Pré-visualização</h4>
          <p class="text-sm text-muted">É assim que a sua campanha aparecerá no catálogo depois de aprovada.</p>

          <div class="campaign-thumb thumb-1" style="border-radius:14px;height:130px">
            <span class="badge badge-glass">Pré-visualização</span>
          </div>

          <div class="mt-16">
            <div class="text-sm text-muted">Meta definida</div>
            <div class="strong" id="preview-meta" style="font-size:1.2rem">—</div>
          </div>

          <div class="progress mt-16"><span style="width:0"></span></div>
          <div class="flex-between text-sm text-muted mt-8"><span>0 MT arrecadados</span><b>0%</b></div>

          <hr>
          <div class="text-sm text-muted">
            <div class="flex gap-8 mb-8"><?= icone("shield") ?> Validação obrigatória</div>
            <div class="flex gap-8 mb-8"><?= icone("clock") ?> Prazo definido por si</div>
            <div class="flex gap-8"><?= icone("file") ?> Prestação de contas pública</div>
          </div>
        </aside>
      </div>
    </main>
  </div>
</div>

<script src="../../public/vendor/jquery.min.js"></script>
<script src="../../public/js/app.js"></script>
</body>
</html>
