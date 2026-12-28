<?php
/**
 * Foto da campanha.
 * Guarda em backend/uploads/campanhas/<idCampanha>.<ext>, por isso não precisa
 * de coluna nova na base de dados: o nome do ficheiro é o id da campanha.
 */

const FOTO_CAMPANHA_MAX = 5 * 1024 * 1024; // 5 MB

function pastaFotosCampanha() {
    return dirname(__DIR__, 2) . "/uploads/campanhas";
}

// Devolve null se correu tudo bem (ou se não foi escolhida foto), ou a mensagem de erro.
function guardarFotoCampanha($ficheiro, $idCampanha) {
    if (!is_array($ficheiro) || !isset($ficheiro["error"]) || $ficheiro["error"] === UPLOAD_ERR_NO_FILE) {
        return null; // foto é opcional
    }

    if ($ficheiro["error"] !== UPLOAD_ERR_OK) {
        if ($ficheiro["error"] === UPLOAD_ERR_INI_SIZE || $ficheiro["error"] === UPLOAD_ERR_FORM_SIZE) {
            return "A foto excede o tamanho permitido pelo servidor.";
        }
        return "Não foi possível receber a foto (código " . (int) $ficheiro["error"] . ").";
    }

    if ($ficheiro["size"] > FOTO_CAMPANHA_MAX) {
        return "A foto da campanha deve ter no máximo 5 MB.";
    }

    $tmp = $ficheiro["tmp_name"];
    if (!is_uploaded_file($tmp)) {
        return "Ficheiro da foto inválido.";
    }

    // Verifica o conteúdo real do ficheiro, não só a extensão.
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    $extensoes = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp"];
    if (!isset($extensoes[$mime]) || @getimagesize($tmp) === false) {
        return "A foto deve ser uma imagem JPG, PNG ou WebP.";
    }

    $pasta = pastaFotosCampanha();
    if (!is_dir($pasta) && !mkdir($pasta, 0775, true)) {
        return "Não foi possível criar a pasta das fotos (backend/uploads/campanhas).";
    }

    // Remove uma foto anterior da mesma campanha (qualquer extensão).
    foreach (glob($pasta . "/" . (int) $idCampanha . ".*") ?: [] as $antiga) {
        @unlink($antiga);
    }

    $destino = $pasta . "/" . (int) $idCampanha . "." . $extensoes[$mime];
    if (!move_uploaded_file($tmp, $destino)) {
        return "Não foi possível guardar a foto. Verifique as permissões de backend/uploads/campanhas.";
    }
    return null;
}

// Devolve o caminho da foto para usar em <img src> ou background-image, ou null se não existir.
// $prefixo = caminho relativo até à raiz do projecto (por omissão "../", a partir de frontend/).
function fotoCampanhaUrl($idCampanha, $prefixo = "../") {
    foreach (["jpg", "png", "webp"] as $ext) {
        $ficheiro = pastaFotosCampanha() . "/" . (int) $idCampanha . "." . $ext;
        if (is_file($ficheiro)) {
            return $prefixo . "backend/uploads/campanhas/" . (int) $idCampanha . "." . $ext . "?v=" . filemtime($ficheiro);
        }
    }
    return null;
}

// Põe a foto da campanha no HTML de um cartão já desenhado (por cartaoCampanha()).
// Procura o primeiro elemento com a classe "campaign-thumb" e junta-lhe o background-image.
// Se a campanha não tiver foto, devolve o HTML sem alterações.
function aplicarFotoNoCartao($html, $idCampanha) {
    $foto = fotoCampanhaUrl($idCampanha);
    if ($foto === null) {
        return $html;
    }
    $css = "background-image:url('" . htmlspecialchars($foto, ENT_QUOTES) . "')!important;background-size:cover;background-position:center;";

    return preg_replace_callback(
        '/<(\w+)([^>]*class="[^"]*campaign-thumb[^"]*"[^>]*)>/',
        function ($m) use ($css) {
            $atributos = $m[2];
            if (preg_match('/style="([^"]*)"/', $atributos)) {
                // Já tem style: junta lá dentro (evita dois atributos style).
                $atributos = preg_replace_callback('/style="([^"]*)"/', function ($s) use ($css) {
                    return 'style="' . rtrim($s[1], "; ") . ';' . $css . '"';
                }, $atributos, 1);
            } else {
                $atributos .= ' style="' . $css . '"';
            }
            return '<' . $m[1] . $atributos . '>';
        },
        $html,
        1
    );
}
