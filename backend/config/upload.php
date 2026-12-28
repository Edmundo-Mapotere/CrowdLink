<?php
/* Uploads de anexos (documentos e comprovativos).
   Usado pela API JSON. */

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

/* Guarda um anexo em backend/uploads/ e regista-o na base de dados com o caminho relativo ao backend. */
function guardarAnexo($ficheiro, $idCampanha, $idPrestacao = null, $tipo = "documento") {
    $erro = ficheiroValido($ficheiro);
    if ($erro !== null) {
        return $erro;
    }

    $pasta = dirname(__DIR__) . "/uploads";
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
