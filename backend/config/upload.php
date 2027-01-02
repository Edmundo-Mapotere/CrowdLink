<?php
/* Uploads de anexos (documentos e comprovativos).
   Usado pela API JSON. */

const ANEXO_MAX_BYTES = 10 * 1024 * 1024;
const ANEXO_MAX_POR_PEDIDO = 10;
const ANEXO_MAX_POR_CAMPANHA = 30;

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
                "tmp_name" => $files["tmp_name"][$i] ?? "",
                "error" => $files["error"][$i] ?? UPLOAD_ERR_NO_FILE,
                "size" => $files["size"][$i] ?? 0,
            ];
        }
    } else {
        $lista[] = $files;
    }
    return array_values(array_filter($lista, function ($f) {
        return isset($f["error"]) && $f["error"] !== UPLOAD_ERR_NO_FILE;
    }));
}

/* Detecta o tipo real do anexo pelo conteúdo. Devolve a extensão canónica ou null. */
function extensaoAnexoValido($ficheiro) {
    $tmp = (string) ($ficheiro["tmp_name"] ?? "");
    if ($tmp === "" || !is_file($tmp)) {
        return null;
    }
    try {
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    } catch (Throwable $ex) {
        return null;
    }

    if ($mime === "application/pdf") {
        $cabecalho = file_get_contents($tmp, false, null, 0, 5);
        return $cabecalho === "%PDF-" ? "pdf" : null;
    }
    if ($mime === "image/jpeg") {
        $info = @getimagesize($tmp);
        return $info !== false && $info[2] === IMAGETYPE_JPEG ? "jpg" : null;
    }
    if ($mime === "image/png") {
        $info = @getimagesize($tmp);
        return $info !== false && $info[2] === IMAGETYPE_PNG ? "png" : null;
    }
    return null;
}

function ficheiroValido($ficheiro) {
    if (($ficheiro["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return "O upload de «" . $ficheiro["name"] . "» falhou.";
    }
    if (($ficheiro["size"] ?? 0) <= 0 || $ficheiro["size"] > ANEXO_MAX_BYTES) {
        return "O ficheiro «" . $ficheiro["name"] . "» excede 10 MB.";
    }
    $ext = strtolower(pathinfo((string) $ficheiro["name"], PATHINFO_EXTENSION));
    $extensoesPermitidas = ["pdf" => ["pdf"], "jpg" => ["jpg", "jpeg"], "png" => ["png"]];
    if (!in_array($ext, ["pdf", "jpg", "jpeg", "png"], true)) {
        return "O ficheiro «" . $ficheiro["name"] . "» não é PDF, JPG ou PNG.";
    }
    $real = extensaoAnexoValido($ficheiro);
    if ($real === null) {
        return "O conteúdo do ficheiro «" . $ficheiro["name"] . "» não corresponde a PDF, JPG ou PNG válido.";
    }
    if (!in_array($ext, $extensoesPermitidas[$real], true)) {
        return "A extensão do ficheiro «" . $ficheiro["name"] . "» não corresponde ao conteúdo real.";
    }
    return null;
}

/* Guarda um anexo em backend/uploads/ e regista-o na base de dados com o caminho relativo ao backend. */
function guardarAnexo($ficheiro, $idCampanha, $idPrestacao = null, $tipo = "documento") {
    $erro = ficheiroValido($ficheiro);
    if ($erro !== null) {
        return $erro;
    }

    $ext = extensaoAnexoValido($ficheiro);
    if ($ext === null) {
        return "O conteúdo do ficheiro «" . $ficheiro["name"] . "» não é válido.";
    }

    $pasta = dirname(__DIR__) . "/uploads";
    if (!is_dir($pasta) && !mkdir($pasta, 0775, true)) {
        return "Não foi possível criar a pasta de uploads.";
    }

    $novoNome = bin2hex(random_bytes(10)) . "." . $ext;
    $destino = $pasta . "/" . $novoNome;

    if (!is_uploaded_file($ficheiro["tmp_name"]) || !move_uploaded_file($ficheiro["tmp_name"], $destino)) {
        return "Não foi possível guardar o ficheiro «" . $ficheiro["name"] . "».";
    }
    @chmod($destino, 0644);

    $anexo = new Anexo(
        null,
        (int) $idCampanha,
        $idPrestacao === null ? null : (int) $idPrestacao,
        $tipo,
        basename($ficheiro["name"]),
        "uploads/" . $novoNome,
        date("Y-m-d H:i:s")
    );

    $id = (new AnexoDAO())->criar($anexo);
    if ($id === false) {
        @unlink($destino);
        return "Não foi possível registar o anexo «" . $ficheiro["name"] . "».";
    }
    return null;
}
