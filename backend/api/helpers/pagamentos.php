<?php
/* Apoio aos pagamentos online / mobile money (ePay). */

function configPagamentos($chave = null, $porOmissao = null) {
    static $config = null;
    if ($config === null) {
        $ficheiro = dirname(__DIR__, 2) . "/config/pagamentos.php";
        $lida = is_file($ficheiro) ? require $ficheiro : [];
        $config = is_array($lida) ? $lida : [];
    }
    if ($chave === null) {
        return $config;
    }
    return array_key_exists($chave, $config) ? $config[$chave] : $porOmissao;
}

function pagamentoAmbienteLocal() {
    $locais = ["127.0.0.1", "::1", "::ffff:127.0.0.1"];
    $remoto = trim((string) ($_SERVER["REMOTE_ADDR"] ?? ""));
    $servidor = trim((string) ($_SERVER["SERVER_ADDR"] ?? ""));
    if (!in_array($remoto, $locais, true)) {
        return false;
    }
    return $servidor === "" || in_array($servidor, $locais, true);
}

/* Modo efectivo: 'epay', 'simulado' ou 'indisponivel' (sem lançar excepção). */
function pagamentoModoPublico() {
    $modo = strtolower(trim((string) configPagamentos("modo", "auto")));
    $chave = trim((string) configPagamentos("chaveApi", ""));

    if ($modo === "simulado") {
        return "simulado";
    }
    if ($chave !== "" && in_array($modo, ["auto", "epay"], true)) {
        return "epay";
    }
    if ($modo === "auto" && pagamentoAmbienteLocal()) {
        return "simulado";
    }
    return "indisponivel";
}

/* Modo efectivo para processar um pagamento; recusa se não houver configuração válida. */
function pagamentoModoActivo() {
    $modo = pagamentoModoPublico();
    if ($modo === "indisponivel") {
        throw new ApiException(
            "Os pagamentos online ainda não estão configurados. Escolha transferência bancária ou contacte a administração.",
            503
        );
    }
    return $modo;
}

/* Normaliza o nome do método de pagamento para o código da ePay. */
function pagamentoMetodoCodigo($nome) {
    $normalizado = strtolower(trim((string) $nome));
    $normalizado = strtr($normalizado, [
        "á" => "a", "à" => "a", "â" => "a", "ã" => "a",
        "é" => "e", "ê" => "e", "í" => "i", "ó" => "o", "ô" => "o", "õ" => "o", "ú" => "u", "ç" => "c",
    ]);
    $normalizado = preg_replace('/[^a-z0-9]/', '', $normalizado);
    if ($normalizado === "mpesa") {
        return "mpesa";
    }
    if ($normalizado === "emola") {
        return "emola";
    }
    if ($normalizado === "izi") {
        return "izi";
    }
    return null;
}

function pagamentoPrefixoPorMetodo($codigo) {
    if ($codigo === "mpesa") {
        return ["84", "85"];
    }
    if ($codigo === "emola") {
        return ["86", "87"];
    }
    if ($codigo === "izi") {
        return ["84", "85", "86", "87"];
    }
    return [];
}

function pagamentoNomeMetodo($codigo) {
    if ($codigo === "mpesa") {
        return "M-Pesa";
    }
    if ($codigo === "emola") {
        return "e-Mola";
    }
    if ($codigo === "izi") {
        return "IZI";
    }
    return "Mobile money";
}

function pagamentoTecto($codigo) {
    $tectos = configPagamentos("tectos", []);
    if (is_array($tectos) && array_key_exists($codigo, $tectos)) {
        return (float) $tectos[$codigo];
    }
    if ($codigo === "emola") {
        return 25000.0;
    }
    return 250000.0;
}

/* Limpa e valida um número moçambiquês (devolve 9 dígitos, ou null). */
function pagamentoNormalizarTelefone($telefone) {
    $digitos = preg_replace('/\D+/', '', (string) $telefone);
    if (strlen($digitos) === 13 && substr($digitos, 0, 3) === "258") {
        $digitos = substr($digitos, 3);
    } elseif (strlen($digitos) === 10 && substr($digitos, 0, 1) === "0") {
        $digitos = substr($digitos, 1);
    }
    if (strlen($digitos) !== 9 || !preg_match('/^8[4-7]\d{7}$/', $digitos)) {
        return null;
    }
    return $digitos;
}

/* Valida o telefone para o método escolhido. */
function pagamentoValidarTelefone($codigo, $telefone) {
    if ($codigo === "izi") {
        $prefixos = pagamentoPrefixoPorMetodo($codigo);
        $numero = pagamentoNormalizarTelefone($telefone);
    } else {
        $numero = pagamentoNormalizarTelefone($telefone);
        $prefixos = pagamentoPrefixoPorMetodo($codigo);
    }

    $nome = pagamentoNomeMetodo($codigo);
    if ($numero === null) {
        return [
            "ok" => false,
            "telefone" => null,
            "erro" => "Indique um número de telemóvel moçambicano válido (9 dígitos, ex.: 84 123 4567).",
        ];
    }
    if (!in_array(substr($numero, 0, 2), $prefixos, true)) {
        $lista = implode(" ou ", $prefixos);
        return [
            "ok" => false,
            "telefone" => null,
            "erro" => "Para " . $nome . " use um número que comece por " . $lista . ".",
        ];
    }
    return ["ok" => true, "telefone" => $numero, "erro" => null];
}

function pagamentoFormatarTelefone($telefone) {
    $digitos = preg_replace('/\D+/', '', (string) $telefone);
    if (strlen($digitos) === 9) {
        return "+258 " . substr($digitos, 0, 2) . " " . substr($digitos, 2, 3) . " " . substr($digitos, 5, 4);
    }
    return (string) $telefone;
}

/* URL pública da raiz do projecto (ex.: https://apoia.mz/), apenas pela configuração. */
function pagamentoUrlBasePublica() {
    $configurada = trim((string) configPagamentos("urlPublica", ""));
    if ($configurada === "") {
        return "";
    }
    return rtrim($configurada, "/") . "/";
}

/* URL pública do webhook. A ePay exige https; sem base https devolve null (confirmação por polling). */
function pagamentoCallbackUrl() {
    $configurada = trim((string) configPagamentos("callbackUrl", ""));
    if ($configurada !== "") {
        return $configurada;
    }
    $base = pagamentoUrlBasePublica();
    if ($base === "" || stripos($base, "https://") !== 0) {
        return null;
    }
    return $base . "backend/api/index.php?object=pagamento&funcao=webhook";
}

function pagamentoUrlRetorno($idCampanha) {
    return pagamentoUrlBasePublica() . "frontend/campanha.html?id=" . (int) $idCampanha . "&pagamento=1";
}

function pagamentoDataIsoParaMysql($iso) {
    $iso = trim((string) $iso);
    if ($iso === "") {
        return null;
    }
    $ts = strtotime($iso);
    if ($ts === false) {
        return null;
    }
    return date("Y-m-d H:i:s", $ts);
}

/* Mensagens amigáveis por código de falha da ePay. */
function pagamentoMensagemFalhaProvedor($codigo, $mensagemOriginal = null) {
    $codigo = trim((string) $codigo);
    $mapa = [
        "customer_cancelled" => "O pagamento foi cancelado no telemóvel.",
        "customer_timeout" => "O pagamento não foi confirmado no telemóvel a tempo.",
        "insufficient_funds" => "Saldo insuficiente na carteira móvel.",
        "pin_incorrect" => "PIN incorrecto. Tente novamente.",
        "customer_declined" => "Pagamento recusado pela carteira móvel.",
        "duplicate_attempt" => "Foi feita uma nova tentativa com o mesmo número há menos de 60 segundos. Aguarde um pouco e tente novamente.",
        "wallet_not_registered" => "O número indicado não está registado nesta carteira móvel.",
        "wallet_restricted" => "A conta da carteira móvel tem uma restrição.",
        "invalid_phone" => "Número de telefone inválido para este método de pagamento.",
        "amount_over_limit" => "O valor ultrapassa o limite desta carteira móvel.",
        "operator_declined" => "Pagamento recusado pela operadora.",
        "operator_error" => "Erro do sistema da operadora. Tente novamente.",
        "operator_unavailable" => "A operadora não respondeu. Tente novamente.",
        "unknown" => "Não foi possível concluir o pagamento.",
    ];
    if ($codigo !== "" && isset($mapa[$codigo])) {
        return $mapa[$codigo];
    }
    $mensagemOriginal = trim((string) $mensagemOriginal);
    if ($mensagemOriginal !== "") {
        return $mensagemOriginal;
    }
    return "Não foi possível concluir o pagamento. Tente novamente.";
}

/* Método público de pagamento para a API (id, nome, se é online e regras). */
function metodoPagamentoApi($metodo) {
    $nome = is_object($metodo) ? $metodo->getNome() : (string) $metodo;
    $codigo = pagamentoMetodoCodigo($nome);
    $online = $codigo !== null;
    $dados = [
        "id" => is_object($metodo) ? (int) $metodo->getIdMetodoPagamento() : 0,
        "nome" => $nome,
        "online" => $online,
        "requerTelefone" => $online,
    ];
    if ($online) {
        $dados["codigo"] = $codigo;
        $dados["prefixos"] = pagamentoPrefixoPorMetodo($codigo);
        $dados["maximo"] = pagamentoTecto($codigo);
    }
    return $dados;
}

/* Pedido HTTP à API da ePay. Nunca regista a chave nos logs. */
function epayPedido($metodoHttp, $caminho, $corpo = null, $idempotencyKey = null) {
    $chave = trim((string) configPagamentos("chaveApi", ""));
    if ($chave === "") {
        return [
            "ok" => false,
            "http" => 0,
            "dados" => null,
            "erro" => "Chave da API ePay não configurada.",
            "campos" => [],
            "rede" => false,
        ];
    }

    $base = rtrim((string) configPagamentos("apiUrl", "https://checkout.epay.co.mz/api/v1"), "/");
    if ($base === "") {
        $base = "https://checkout.epay.co.mz/api/v1";
    }
    $partes = parse_url($base);
    $esquema = strtolower((string) ($partes["scheme"] ?? ""));
    $host = strtolower((string) ($partes["host"] ?? ""));
    $urlPermitida = $esquema === "https"
        || ($esquema === "http" && in_array($host, ["localhost", "127.0.0.1"], true));
    if (!$urlPermitida) {
        return [
            "ok" => false,
            "http" => 0,
            "dados" => null,
            "erro" => "URL da API ePay inválida.",
            "campos" => [],
            "rede" => false,
        ];
    }

    if (!function_exists("curl_init")) {
        return [
            "ok" => false,
            "http" => 0,
            "dados" => null,
            "erro" => "Extensão cURL do PHP não disponível.",
            "campos" => [],
            "rede" => false,
        ];
    }

    $url = $base . "/" . ltrim((string) $caminho, "/");
    $metodoHttp = strtoupper((string) $metodoHttp);
    $headers = [
        "Authorization: Bearer " . $chave,
        "Accept: application/json",
    ];
    if ($idempotencyKey !== null && $idempotencyKey !== "") {
        $headers[] = "Idempotency-Key: " . $idempotencyKey;
    }

    $ch = curl_init($url);
    if ($ch === false) {
        return [
            "ok" => false,
            "http" => 0,
            "dados" => null,
            "erro" => "Não foi possível iniciar o pedido à ePay.",
            "campos" => [],
            "rede" => false,
        ];
    }

    $opcoes = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $metodoHttp,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ];
    if ($corpo !== null) {
        $json = json_encode($corpo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            curl_close($ch);
            return [
                "ok" => false,
                "http" => 0,
                "dados" => null,
                "erro" => "Não foi possível preparar o pedido à ePay.",
                "campos" => [],
                "rede" => false,
            ];
        }
        $headers[] = "Content-Type: application/json";
        $opcoes[CURLOPT_POSTFIELDS] = $json;
    }
    $opcoes[CURLOPT_HTTPHEADER] = $headers;
    curl_setopt_array($ch, $opcoes);

    $resposta = curl_exec($ch);
    $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $erroCurl = curl_error($ch);
    curl_close($ch);

    if ($resposta === false) {
        error_log("ePay: erro de ligação (" . $erroCurl . ").");
        return [
            "ok" => false,
            "http" => 0,
            "dados" => null,
            "erro" => "Não foi possível contactar o serviço de pagamentos.",
            "campos" => [],
            "rede" => true,
        ];
    }

    $dados = json_decode($resposta, true);
    if (!is_array($dados)) {
        $dados = null;
    }

    if ($http >= 200 && $http < 300) {
        return [
            "ok" => true,
            "http" => $http,
            "dados" => $dados,
            "erro" => null,
            "campos" => [],
            "rede" => false,
        ];
    }

    $mensagem = is_array($dados) && isset($dados["message"])
        ? (string) $dados["message"]
        : ("HTTP " . $http);
    $campos = [];
    if (is_array($dados) && isset($dados["errors"]) && is_array($dados["errors"])) {
        foreach ($dados["errors"] as $campo => $lista) {
            if (is_array($lista)) {
                $campos[(string) $campo] = implode(" ", array_map("strval", $lista));
            } elseif (is_string($lista)) {
                $campos[(string) $campo] = $lista;
            }
        }
    }

    error_log("ePay: pedido " . $metodoHttp . " " . $caminho . " recusado (HTTP " . $http . "): " . substr($mensagem, 0, 500));

    return [
        "ok" => false,
        "http" => $http,
        "dados" => $dados,
        "erro" => $mensagem,
        "campos" => $campos,
        "rede" => false,
    ];
}
