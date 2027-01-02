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
    header("X-Content-Type-Options: nosniff");
    header("X-Frame-Options: DENY");
    header("Referrer-Policy: no-referrer");
    if (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") {
        header("Strict-Transport-Security: max-age=31536000; includeSubDomains");
    }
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

/* Limita pedidos repetidos por acção e IP usando ficheiros temporários com flock. */
function limitarApi($acao, $maximo, $janelaSegundos) {
    $ip = trim((string) ($_SERVER["REMOTE_ADDR"] ?? "desconhecido"));
    $dir = rtrim(sys_get_temp_dir(), "/\\") . "/apoia-rate-limit";
    if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
        return;
    }
    $ficheiro = $dir . "/" . hash("sha256", $acao . "|" . $ip) . ".txt";
    $fp = @fopen($ficheiro, "c+");
    if ($fp === false) {
        return;
    }
    if (!flock($fp, LOCK_EX)) {
        fclose($fp);
        return;
    }
    $linhas = explode("|", trim((string) stream_get_contents($fp)));
    $inicio = isset($linhas[0]) ? (int) $linhas[0] : 0;
    $contagem = isset($linhas[1]) ? (int) $linhas[1] : 0;
    $agora = time();
    if ($inicio <= 0 || ($agora - $inicio) >= (int) $janelaSegundos) {
        $inicio = $agora;
        $contagem = 0;
    }
    $contagem++;
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, $inicio . "|" . $contagem);
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);

    if ($contagem > (int) $maximo) {
        $espera = max(1, (int) $janelaSegundos - ($agora - $inicio));
        $minutos = (int) ceil($espera / 60);
        falha("Demasiadas tentativas. Aguarde " . $minutos . " minuto(s) e tente novamente.", 429);
    }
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
