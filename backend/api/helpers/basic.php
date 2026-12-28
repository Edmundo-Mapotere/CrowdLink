<?php
/* Respostas e validações comuns da API. */

class ApiException extends Exception {
    public $codigoHttp;
    public $campos;

    public function __construct($mensagem, $codigoHttp = 400, array $campos = []) {
        parent::__construct($mensagem);
        $this->codigoHttp = (int) $codigoHttp;
        $this->campos = $campos;
    }
}

function responder(array $corpo, $codigo = 200) {
    http_response_code((int) $codigo);
    header("Content-Type: application/json; charset=utf-8");
    header("Cache-Control: no-store");
    echo json_encode($corpo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function sucesso($dados = null, $mensagem = null) {
    $corpo = ["ok" => true];
    if ($mensagem !== null) {
        $corpo["mensagem"] = $mensagem;
    }
    if ($dados !== null) {
        $corpo["dados"] = $dados;
    }
    responder($corpo);
}

function falha($mensagem, $codigo = 400, array $campos = []) {
    throw new ApiException($mensagem, $codigo, $campos);
}

function jsonEntrada() {
    $tipo = $_SERVER["CONTENT_TYPE"] ?? "";
    if (stripos($tipo, "application/json") !== false) {
        $bruto = file_get_contents("php://input");
        $dados = json_decode($bruto, true);
        return is_array($dados) ? $dados : [];
    }
    return $_POST;
}

function valor(array $dados, $chave, $porOmissao = null) {
    return array_key_exists($chave, $dados) ? $dados[$chave] : $porOmissao;
}

function inteiro(array $dados, $chave, $porOmissao = 0) {
    $v = valor($dados, $chave, $porOmissao);
    return is_numeric($v) ? (int) $v : (int) $porOmissao;
}

function decimal(array $dados, $chave, $porOmissao = 0.0) {
    $v = valor($dados, $chave, $porOmissao);
    return is_numeric($v) ? (float) $v : (float) $porOmissao;
}

function booleano(array $dados, $chave, $porOmissao = false) {
    $v = valor($dados, $chave, $porOmissao);
    return filter_var($v, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? (bool) $porOmissao;
}

function exigirTexto(array $dados, $chave, $rotulo, $max = 255) {
    $v = trim((string) valor($dados, $chave, ""));
    if ($v === "") {
        falha($rotulo . " é obrigatório.", 422, [$chave => $rotulo . " é obrigatório."]);
    }
    if (mb_strlen($v) > $max) {
        falha($rotulo . " não pode exceder " . (int) $max . " caracteres.", 422, [$chave => "Máximo de " . (int) $max . " caracteres."]);
    }
    return $v;
}

function exigirEmail(array $dados, $chave, $rotulo = "E-mail") {
    $v = trim((string) valor($dados, $chave, ""));
    if ($v === "" || filter_var($v, FILTER_VALIDATE_EMAIL) === false) {
        falha($rotulo . " inválido.", 422, [$chave => "Indique um e-mail válido."]);
    }
    return $v;
}

function exigirNumeroPositivo(array $dados, $chave, $rotulo, $minimo = 0.01) {
    $v = valor($dados, $chave, null);
    if (!is_numeric($v) || (float) $v < (float) $minimo) {
        falha($rotulo . " deve ser maior ou igual a " . $minimo . ".", 422, [$chave => "Valor inválido."]);
    }
    return (float) $v;
}

function exigirData(array $dados, $chave, $rotulo) {
    $v = trim((string) valor($dados, $chave, ""));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) || strtotime($v) === false) {
        falha($rotulo . " inválida.", 422, [$chave => "Use uma data válida."]);
    }
    return $v;
}

function exigirOpcao(array $dados, $chave, array $permitidas, $rotulo) {
    $v = (string) valor($dados, $chave, "");
    if (!in_array($v, $permitidas, true)) {
        falha($rotulo . " inválido.", 422, [$chave => "Opção inválida."]);
    }
    return $v;
}

function provinciasApi() {
    return [
        "Maputo Cidade", "Maputo Província", "Gaza", "Inhambane", "Sofala",
        "Manica", "Tete", "Zambézia", "Nampula", "Cabo Delgado", "Niassa",
    ];
}

/* Compatibilidade com os services de regras de negócio existentes. */
function provinciasMocambique() {
    return provinciasApi();
}
