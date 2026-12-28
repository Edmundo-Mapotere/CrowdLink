<?php
/* Verificações de conteúdo significativo e coerência com a categoria. */

function normalizarConteudo($texto) {
    $texto = mb_strtolower((string) $texto, "UTF-8");
    $texto = strtr($texto, [
        "á" => "a", "à" => "a", "â" => "a", "ã" => "a", "ä" => "a",
        "é" => "e", "è" => "e", "ê" => "e", "ë" => "e",
        "í" => "i", "ì" => "i", "î" => "i", "ï" => "i",
        "ó" => "o", "ò" => "o", "ô" => "o", "õ" => "o", "ö" => "o",
        "ú" => "u", "ù" => "u", "û" => "u", "ü" => "u",
        "ç" => "c", "ñ" => "n",
    ]);
    $texto = preg_replace("/[^a-z0-9]+/", " ", $texto);
    return trim((string) $texto);
}

function palavrasConteudo($texto) {
    $normalizado = normalizarConteudo($texto);
    if ($normalizado === "") {
        return [];
    }
    return array_values(array_filter(explode(" ", $normalizado), function ($p) {
        return $p !== "";
    }));
}

function palavraConteudoPlausivel($palavra) {
    if (in_array($palavra, ["a", "e", "o", "mt", "mzn"], true)) {
        return true;
    }
    if (ctype_digit($palavra) || strlen($palavra) < 2) {
        return false;
    }
    if (!preg_match("/[aeiou]/", $palavra)) {
        return false;
    }
    if (preg_match("/([a-z])\\1{2,}/", $palavra)) {
        return false;
    }
    if (preg_match("/[bcdfghjklmnpqrstvwxyz]{5,}/", $palavra)) {
        return false;
    }
    return true;
}

function textoSignificativo($texto, $minPalavras = 1) {
    $palavras = palavrasConteudo($texto);
    $comLetras = array_values(array_filter($palavras, function ($p) {
        return !ctype_digit($p);
    }));
    if (count($comLetras) === 0) {
        return false;
    }
    $validas = array_values(array_filter($comLetras, "palavraConteudoPlausivel"));
    $minimo = max((int) $minPalavras, (int) ceil(count($comLetras) * 0.7));
    return count($validas) >= $minimo;
}

function palavrasCategoriaApi($nome) {
    static $mapa = null;
    if ($mapa === null) {
        $mapa = require dirname(__DIR__, 2) . "/config/palavras_categoria.php";
    }
    $chave = trim((string) $nome);
    return isset($mapa[$chave]) ? $mapa[$chave] : [];
}

function conteudoMencionaRaiz(array $palavrasTexto, array $raiz) {
    $total = count($raiz);
    if ($total === 0) {
        return false;
    }
    $limite = count($palavrasTexto) - $total;
    for ($i = 0; $i <= $limite; $i++) {
        $compativel = true;
        for ($j = 0; $j < $total; $j++) {
            $token = $palavrasTexto[$i + $j];
            $chave = $raiz[$j];
            if (strpos($token, $chave) !== 0) {
                $compativel = false;
                break;
            }
        }
        if ($compativel) {
            return true;
        }
    }
    return false;
}

function conteudoSuspeito($texto) {
    return (bool) preg_match('/<\s*script|javascript\s*:/i', (string) $texto);
}

function tituloCampanhaDuplicado($titulo, $idExcluir = null) {
    $alvo = mb_strtolower(trim((string) $titulo), "UTF-8");
    if ($alvo === "") {
        return false;
    }
    foreach ((new CampanhaDAO())->getAll() as $outra) {
        if ($idExcluir !== null && (int) $outra->getIdCampanha() === (int) $idExcluir) {
            continue;
        }
        if (mb_strtolower(trim((string) $outra->getTitulo()), "UTF-8") === $alvo) {
            return true;
        }
    }
    return false;
}

function categoriaCorrespondeConteudo($nomeCategoria, $titulo, $descricao) {
    $palavrasCategoria = palavrasCategoriaApi($nomeCategoria);
    $tokensTitulo = palavrasConteudo($titulo);
    $tokensDescricao = palavrasConteudo($descricao);
    $todos = array_merge($tokensTitulo, $tokensDescricao);

    foreach ($palavrasCategoria as $chave) {
        $raiz = palavrasConteudo($chave);
        if (conteudoMencionaRaiz($todos, $raiz)) {
            return true;
        }
    }

    return count($palavrasCategoria) === 0;
}
