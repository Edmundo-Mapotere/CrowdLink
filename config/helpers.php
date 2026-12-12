<?php
/* Funções partilhadas pelas views (formatação, sessão e HTML). */

function e($valor) {
    return htmlspecialchars((string) $valor, ENT_QUOTES, "UTF-8");
}

function redirecionar($url) {
    header("Location: " . $url);
    exit;
}

function flash($tipo, $mensagem) {
    $_SESSION["flash"] = ["tipo" => $tipo, "mensagem" => $mensagem];
}

function lerFlash() {
    if (!isset($_SESSION["flash"])) {
        return null;
    }
    $flash = $_SESSION["flash"];
    unset($_SESSION["flash"]);
    return $flash;
}

function mostrarFlash() {
    $flash = lerFlash();
    if ($flash === null) {
        return;
    }
    $icone = $flash["tipo"] === "success" ? "check" : ($flash["tipo"] === "danger" ? "alert" : "bell");
    echo '<div class="alert alert-' . e($flash["tipo"]) . '">'
       . icone($icone)
       . '<div>' . e($flash["mensagem"]) . '</div></div>';
}

function utilizadorActual() {
    return isset($_SESSION["utilizador"]) ? $_SESSION["utilizador"] : null;
}

/* Constrói o array de sessão a partir do objecto devolvido pelo login/registo. */
function dadosSessao(Utilizador $utilizador) {
    if ($utilizador instanceof Administrador) {
        $tipo = "administrador";
        $idPapel = $utilizador->getIdAdministrador();
    } elseif ($utilizador instanceof Criador) {
        $tipo = "criador";
        $idPapel = $utilizador->getIdCriador();
    } else {
        $tipo = "apoiador";
        $idPapel = $utilizador->getIdApoiador();
    }

    return [
        "id" => $utilizador->getIdUtilizador(),
        "idPapel" => $idPapel,
        "nome" => $utilizador->getNome(),
        "email" => $utilizador->getEmail(),
        "tipo" => $tipo,
        "iniciais" => iniciais($utilizador->getNome()),
        "estado" => $utilizador->getEstado(),
        "dataRegisto" => $utilizador->getDataRegisto(),
    ];
}

function iniciarSessao(Utilizador $utilizador) {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
    $_SESSION["utilizador"] = dadosSessao($utilizador);
}

/* Recarrega os dados da sessão (após editar o perfil). */
function actualizarSessao(Utilizador $utilizador) {
    if (utilizadorActual() !== null) {
        $_SESSION["utilizador"] = dadosSessao($utilizador);
    }
}

function tipoUtilizador() {
    $u = utilizadorActual();
    return $u === null ? null : $u["tipo"];
}

function exigirLogin() {
    if (utilizadorActual() === null) {
        flash("warning", "Inicie sessão para continuar.");
        redirecionar("../auth/entrar.php");
    }
}

function exigirTipo(array $tipos) {
    exigirLogin();
    if (!in_array(tipoUtilizador(), $tipos, true)) {
        http_response_code(403);
        die("Acesso negado. Esta área não está disponível para o seu perfil.");
    }
}

function iniciais($nome) {
    $partes = preg_split('/\s+/', trim((string) $nome));
    $partes = array_values(array_filter($partes));
    if (count($partes) === 0) {
        return "?";
    }
    if (count($partes) === 1) {
        return mb_strtoupper(mb_substr($partes[0], 0, 2));
    }
    return mb_strtoupper(mb_substr($partes[0], 0, 1) . mb_substr($partes[1], 0, 1));
}

function mt($valor) {
    return number_format((float) $valor, 0, ",", " ") . " MT";
}

function mt2($valor) {
    return number_format((float) $valor, 2, ",", " ") . " MT";
}

function dataCurta($data) {
    if (!$data) {
        return "—";
    }
    $p = explode("-", substr((string) $data, 0, 10));
    return count($p) === 3 ? $p[2] . "/" . $p[1] . "/" . $p[0] : $data;
}

function dataLonga($data) {
    if (!$data) {
        return "—";
    }
    $meses = ["Jan", "Fev", "Mar", "Abr", "Mai", "Jun", "Jul", "Ago", "Set", "Out", "Nov", "Dez"];
    $ts = strtotime(substr((string) $data, 0, 10));
    if ($ts === false) {
        return dataCurta($data);
    }
    return date("j", $ts) . " " . $meses[(int) date("n", $ts) - 1] . " " . date("Y", $ts);
}

function pct($arrecadado, $meta) {
    if ((float) $meta <= 0) {
        return 0;
    }
    return (int) min(100, round(((float) $arrecadado / (float) $meta) * 100));
}

function prazoTexto($dataLimite, $estado) {
    if ($estado === "encerrada") {
        return "Campanha encerrada";
    }
    if (!$dataLimite) {
        return "—";
    }
    $fim = strtotime(substr((string) $dataLimite, 0, 10) . " 23:59:59");
    $dias = (int) ceil(($fim - time()) / 86400);
    if ($dias < 0) {
        return "Prazo terminado em " . dataCurta($dataLimite);
    }
    if ($dias === 0) {
        return "Último dia";
    }
    if ($dias === 1) {
        return "Termina amanhã";
    }
    return "Termina em " . $dias . " dias";
}

function icone($nome, $classe = "") {
    return '<svg class="icon ' . e($classe) . '" aria-hidden="true"><use href="#i-' . e($nome) . '"></use></svg>';
}

function nomeEstado($estado) {
    $estados = [
        "aprovada" => "Aprovada",
        "pendente" => "Pendente",
        "rejeitada" => "Rejeitada",
        "encerrada" => "Encerrada",
    ];
    return isset($estados[$estado]) ? $estados[$estado] : ucfirst((string) $estado);
}

function badgeEstado($estado) {
    $classes = [
        "aprovada" => "badge-success",
        "pendente" => "badge-warning",
        "rejeitada" => "badge-danger",
        "encerrada" => "badge-dark",
    ];
    $classe = isset($classes[$estado]) ? $classes[$estado] : "badge-dark";
    return '<span class="badge ' . $classe . '"><span class="dot"></span>' . e(nomeEstado($estado)) . "</span>";
}

function categoriaIcone($nome) {
    $mapa = [
        "saúde" => "heart",
        "saude" => "heart",
        "educação" => "book",
        "educacao" => "book",
        "água" => "drop",
        "agua" => "drop",
        "emergência" => "alert",
        "emergencia" => "alert",
        "ambiente" => "leaf",
        "cultura" => "music",
        "emprego" => "briefcase",
        "tecnologia" => "cpu",
    ];
    $chave = mb_strtolower(trim((string) $nome));
    return isset($mapa[$chave]) ? $mapa[$chave] : "target";
}

function resumoCampanha($descricao, $limite = 160) {
    $texto = trim(preg_replace('/\s+/', ' ', (string) $descricao));
    if (mb_strlen($texto) <= $limite) {
        return $texto;
    }
    return rtrim(mb_substr($texto, 0, $limite - 1)) . "…";
}

function cartaoCampanha(Campanha $campanha, $categoriaNome, $criadorNome, $apoiadores = 0, array $opcoes = []) {
    $mostrarEstado = !empty($opcoes["mostrarEstado"]);
    $destaque = !empty($opcoes["destaque"]);
    $percentagem = pct($campanha->getValorArrecadado(), $campanha->getMetaFinanceira());
    $thumb = (($campanha->getIdCampanha() - 1) % 8) + 1;
    $link = "../publico/campanha.php?id=" . (int) $campanha->getIdCampanha();

    $html = '<article class="campaign-card">';
    $html .= '<div class="campaign-thumb thumb-' . $thumb . '">';
    $html .= '<div class="cover-tags">';
    $html .= '<span class="badge badge-glass">' . icone(categoriaIcone($categoriaNome)) . e($categoriaNome) . '</span>';
    if ($destaque) {
        $html .= '<span class="badge badge-glass">' . icone("heart") . 'Destaque</span>';
    }
    if ($mostrarEstado) {
        $html .= '<span class="badge badge-glass">' . e(nomeEstado($campanha->getEstado())) . '</span>';
    }
    $html .= '</div></div>';

    $html .= '<div class="campaign-body">';
    $html .= '<h3><a href="' . e($link) . '">' . e($campanha->getTitulo()) . '</a></h3>';
    $html .= '<p class="desc">' . e(resumoCampanha($campanha->getDescricao())) . '</p>';
    $html .= '<div class="campaign-meta"><span class="flex gap-4">' . icone("user") . e($criadorNome) . '</span></div>';
    $html .= '<div class="campaign-footer">';
    $html .= '<div class="progress-row"><span><b>' . mt($campanha->getValorArrecadado()) . '</b> de ' . mt($campanha->getMetaFinanceira()) . '</span><b>' . $percentagem . '%</b></div>';
    $html .= '<div class="progress thin"><span style="width:' . $percentagem . '%"></span></div>';
    $html .= '<div class="campaign-meta mt-8">';
    $html .= '<span>' . icone("users") . ' ' . number_format((int) $apoiadores, 0, ",", " ") . ' apoiadores</span>';
    $html .= '<span class="text-muted">•</span>';
    $html .= '<span>' . icone("clock") . ' ' . e(prazoTexto($campanha->getDataLimite(), $campanha->getEstado())) . '</span>';
    $html .= '</div></div></div></article>';

    return $html;
}

/* Normaliza $_FILES de um campo múltiplo para uma lista simples. */
function normalizarFicheiros($campo) {
    if (!isset($_FILES[$campo])) {
        return [];
    }
    $files = $_FILES[$campo];
    $lista = [];

    if (is_array($files["name"])) {
        foreach ($files["name"] as $i => $nome) {
            $lista[] = [
                "name" => $nome,
                "tmp_name" => $files["tmp_name"][$i],
                "error" => $files["error"][$i],
                "size" => $files["size"][$i],
            ];
        }
    } else {
        $lista[] = $files;
    }
    return array_values(array_filter($lista, function ($f) {
        return isset($f["error"]) && $f["error"] !== UPLOAD_ERR_NO_FILE;
    }));
}

function ficheiroValido($ficheiro) {
    if ($ficheiro["error"] !== UPLOAD_ERR_OK) {
        return "O upload de «" . $ficheiro["name"] . "» falhou.";
    }
    if ($ficheiro["size"] > 10 * 1024 * 1024) {
        return "O ficheiro «" . $ficheiro["name"] . "» excede 10 MB.";
    }
    $ext = strtolower(pathinfo($ficheiro["name"], PATHINFO_EXTENSION));
    if (!in_array($ext, ["pdf", "jpg", "jpeg", "png"], true)) {
        return "O ficheiro «" . $ficheiro["name"] . "» não é PDF, JPG ou PNG.";
    }
    return null;
}

/* Guarda um anexo em public/uploads e regista-o na base de dados. */
function guardarAnexo($ficheiro, $idCampanha, $idPrestacao = null, $tipo = "documento") {
    $erro = ficheiroValido($ficheiro);
    if ($erro !== null) {
        return $erro;
    }

    $pasta = __DIR__ . "/../public/uploads";
    if (!is_dir($pasta) && !mkdir($pasta, 0775, true)) {
        return "Não foi possível criar a pasta de uploads.";
    }

    $ext = strtolower(pathinfo($ficheiro["name"], PATHINFO_EXTENSION));
    $novoNome = bin2hex(random_bytes(10)) . "." . $ext;
    $destino = $pasta . "/" . $novoNome;

    if (!move_uploaded_file($ficheiro["tmp_name"], $destino)) {
        return "Não foi possível guardar o ficheiro «" . $ficheiro["name"] . "».";
    }

    $anexo = new Anexo(
        null,
        (int) $idCampanha,
        $idPrestacao === null ? null : (int) $idPrestacao,
        $tipo,
        basename($ficheiro["name"]),
        "public/uploads/" . $novoNome,
        date("Y-m-d H:i:s")
    );

    $id = (new AnexoDAO())->criar($anexo);
    if ($id === false) {
        @unlink($destino);
        return "Não foi possível registar o anexo «" . $ficheiro["name"] . "».";
    }
    return null;
}
