<?php
/* Documentos de suporte importantes associados a cada categoria. */

function documentosCategoriaApi($nome) {
    static $mapa = null;
    if ($mapa === null) {
        $mapa = require dirname(__DIR__, 2) . "/config/documentos_categoria.php";
    }
    $chave = trim((string) $nome);
    return isset($mapa[$chave]) ? $mapa[$chave] : [];
}
