<?php
/* Apoio ao envio de e-mails de recuperação de password (API Resend). */

function configRecuperacao($chave = null, $porOmissao = null) {
    static $config = null;
    if ($config === null) {
        $ficheiro = dirname(__DIR__, 2) . "/config/recuperacao.php";
        $lida = is_file($ficheiro) ? require $ficheiro : [];
        $config = is_array($lida) ? $lida : [];
    }
    if ($chave === null) {
        return $config;
    }
    return array_key_exists($chave, $config) ? $config[$chave] : $porOmissao;
}

function urlBaseRecuperacao() {
    $configurada = trim((string) configRecuperacao("urlBase", ""));
    if ($configurada !== "") {
        return rtrim($configurada, "/") . "/";
    }
    return "http://localhost/";
}

/* Extrai o endereço de um remetente no formato "Nome <email@dominio>". */
function emailEnderecoRemetente($remetente) {
    if (preg_match('/<([^>]+)>/', (string) $remetente, $m)) {
        return trim($m[1]);
    }
    return trim((string) $remetente);
}

function smtpLerResposta($conn) {
    $resposta = "";
    while (($linha = fgets($conn, 515)) !== false) {
        $resposta .= $linha;
        if (strlen($linha) < 4 || $linha[3] !== "-") {
            break;
        }
    }
    return $resposta;
}

function smtpComando($conn, $comando, array $codigosEsperados) {
    if ($comando !== null) {
        fwrite($conn, $comando . "\r\n");
    }
    $resposta = smtpLerResposta($conn);
    $codigo = (int) substr(ltrim($resposta), 0, 3);
    if (!in_array($codigo, $codigosEsperados, true)) {
        return "SMTP recusou o envio (resposta " . $codigo . ").";
    }
    return null;
}

/* Envia um e-mail para um servidor SMTP local (ex.: Mailpit em 127.0.0.1:1025). */
function enviarEmailSmtp($remetente, $para, $assunto, $corpoTexto, $corpoHtml = null) {
    $enderecoRemetente = emailEnderecoRemetente($remetente);
    if (filter_var($enderecoRemetente, FILTER_VALIDATE_EMAIL) === false) {
        return ["enviado" => false, "id" => null, "erro" => "Remetente inválido."];
    }

    $host = trim((string) configRecuperacao("smtpHost", "127.0.0.1"));
    $porta = (int) configRecuperacao("smtpPort", 1025);
    $conn = @fsockopen($host, $porta, $errno, $errstr, 5);
    if (!$conn) {
        error_log("SMTP local: falha de ligação a " . $host . ":" . $porta . ".");
        return ["enviado" => false, "id" => null, "erro" => "Não foi possível ligar ao servidor SMTP local."];
    }
    stream_set_timeout($conn, 10);

    $normalizar = function ($texto) {
        return preg_replace("/\r\n|\r|\n/", "\r\n", (string) $texto);
    };
    $assuntoLimpo = str_replace(["\r", "\n"], " ", (string) $assunto);
    $boundary = "=_apoia_" . bin2hex(random_bytes(12));

    $cabecalhos = "From: " . $remetente . "\r\n"
        . "To: <" . $para . ">\r\n"
        . "Subject: =?UTF-8?B?" . base64_encode($assuntoLimpo) . "?=\r\n"
        . "Date: " . date("r") . "\r\n"
        . "Message-ID: <" . bin2hex(random_bytes(12)) . "@apoia.local>\r\n"
        . "MIME-Version: 1.0\r\n";

    if ($corpoHtml !== null && trim((string) $corpoHtml) !== "") {
        $cabecalhos .= "Content-Type: multipart/alternative; boundary=\"" . $boundary . "\"\r\n";
        $corpo = "--" . $boundary . "\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: 8bit\r\n\r\n"
            . $normalizar($corpoTexto) . "\r\n"
            . "--" . $boundary . "\r\n"
            . "Content-Type: text/html; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: 8bit\r\n\r\n"
            . $normalizar($corpoHtml) . "\r\n"
            . "--" . $boundary . "--\r\n";
    } else {
        $cabecalhos .= "Content-Type: text/plain; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: 8bit\r\n";
        $corpo = $normalizar($corpoTexto);
    }

    $mensagem = preg_replace('/^\./m', '..', $cabecalhos . "\r\n" . $corpo);
    if (substr($mensagem, -2) !== "\r\n") {
        $mensagem .= "\r\n";
    }

    $passos = [
        [null, [220]],
        ["EHLO localhost", [250]],
        ["MAIL FROM:<" . $enderecoRemetente . ">", [250]],
        ["RCPT TO:<" . $para . ">", [250, 251]],
        ["DATA", [354]],
    ];
    $erro = null;
    foreach ($passos as $passo) {
        $erro = smtpComando($conn, $passo[0], $passo[1]);
        if ($erro !== null) {
            break;
        }
    }
    if ($erro === null) {
        fwrite($conn, $mensagem . ".\r\n");
        $erro = smtpComando($conn, null, [250]);
    }
    if ($erro === null) {
        smtpComando($conn, "QUIT", [221]);
    }
    fclose($conn);

    if ($erro !== null) {
        error_log("SMTP local: " . $erro);
        return ["enviado" => false, "id" => null, "erro" => $erro];
    }
    return ["enviado" => true, "id" => null, "erro" => null];
}

/* Envia um e-mail usando o transporte configurado: SMTP local ou API Resend. */
function enviarEmail($para, $assunto, $corpoTexto, $corpoHtml = null) {
    $para = trim((string) $para);
    if ($para === "" || filter_var($para, FILTER_VALIDATE_EMAIL) === false) {
        return ["enviado" => false, "id" => null, "erro" => "Destinatário inválido."];
    }
    $remetente = trim((string) configRecuperacao("remetente", ""));
    if ($remetente === "" || preg_match('/[\r\n]/', $remetente)) {
        return ["enviado" => false, "id" => null, "erro" => "Remetente inválido."];
    }

    $transporte = strtolower(trim((string) configRecuperacao("transporte", "resend")));
    if ($transporte === "smtp") {
        return enviarEmailSmtp($remetente, $para, $assunto, $corpoTexto, $corpoHtml);
    }
    return enviarEmailResend($remetente, $para, $assunto, $corpoTexto, $corpoHtml);
}

/* Envia um e-mail através da API Resend.
   Devolve ["enviado" => bool, "id" => ?string, "erro" => ?string].
   A chave da API nunca é registada nos logs. */
function enviarEmailResend($remetente, $para, $assunto, $corpoTexto, $corpoHtml = null) {
    $apiKey = trim((string) configRecuperacao("resendApiKey", ""));
    if ($apiKey === "") {
        return ["enviado" => false, "id" => null, "erro" => "Chave da API Resend não configurada."];
    }

    $url = trim((string) configRecuperacao("resendApiUrl", "https://api.resend.com/emails"));
    if ($url === "") {
        $url = "https://api.resend.com/emails";
    }
    $partesUrl = parse_url($url);
    $esquema = strtolower((string) ($partesUrl["scheme"] ?? ""));
    $hostUrl = strtolower((string) ($partesUrl["host"] ?? ""));
    $httpsOuLocal = $esquema === "https"
        || ($esquema === "http" && in_array($hostUrl, ["localhost", "127.0.0.1"], true));
    if (!$httpsOuLocal) {
        return ["enviado" => false, "id" => null, "erro" => "URL da API Resend inválida."];
    }

    if (!function_exists("curl_init")) {
        return ["enviado" => false, "id" => null, "erro" => "Extensão cURL do PHP não disponível."];
    }

    $payload = [
        "from" => $remetente,
        "to" => [$para],
        "subject" => (string) $assunto,
        "text" => (string) $corpoTexto,
    ];
    if ($corpoHtml !== null && trim((string) $corpoHtml) !== "") {
        $payload["html"] = (string) $corpoHtml;
    }

    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return ["enviado" => false, "id" => null, "erro" => "Não foi possível preparar o pedido Resend."];
    }

    $ch = curl_init($url);
    if ($ch === false) {
        return ["enviado" => false, "id" => null, "erro" => "Não foi possível iniciar o pedido Resend."];
    }

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            "Authorization: Bearer " . $apiKey,
            "Content-Type: application/json",
            "Accept: application/json",
        ],
        CURLOPT_POSTFIELDS => $json,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);

    $resposta = curl_exec($ch);
    $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $erroCurl = curl_error($ch);
    curl_close($ch);

    if ($resposta === false) {
        error_log("Resend: erro de ligação (" . $erroCurl . ").");
        return ["enviado" => false, "id" => null, "erro" => "Falha de ligação à API Resend."];
    }

    $dados = json_decode($resposta, true);
    if ($http < 200 || $http >= 300) {
        $detalhe = is_array($dados) && isset($dados["message"])
            ? (string) $dados["message"]
            : ("HTTP " . $http);
        error_log("Resend: envio recusado (HTTP " . $http . "): " . substr($detalhe, 0, 500));
        return [
            "enviado" => false,
            "id" => null,
            "erro" => "A API Resend recusou o envio.",
            "http" => $http,
            "detalhe" => $detalhe,
        ];
    }

    return [
        "enviado" => true,
        "id" => is_array($dados) && isset($dados["id"]) ? (string) $dados["id"] : null,
        "erro" => null,
    ];
}

/* Envia o e-mail de recuperação via Resend. Nunca devolve nem expõe o link. */
function enviarEmailRecuperacaoPassword($nome, $email, $link, $minutos) {
    $nome = trim((string) $nome);
    $saudacao = $nome !== "" ? "Olá " . $nome . "," : "Olá,";
    $assunto = "Apoia — recuperação de password";
    $corpo = $saudacao . "\n\n"
        . "Recebemos um pedido para redefinir a password da sua conta na Apoia.\n\n"
        . "Abra o endereço abaixo para definir uma nova password:\n"
        . $link . "\n\n"
        . "O link é válido por " . (int) $minutos . " minutos e só pode ser usado uma vez.\n"
        . "Se não pediu esta alteração, ignore este e-mail: a sua password actual mantém-se.\n\n"
        . "Apoia — Plataforma de Financiamento Colectivo\n";

    $saudacaoHtml = htmlspecialchars($saudacao, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
    $linkHtml = htmlspecialchars((string) $link, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
    $corpoHtml = '<!doctype html><html lang="pt"><body style="margin:0;padding:24px;background:#f5f7fb;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">'
        . '<div style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:12px;padding:32px;">'
        . '<p style="margin:0 0 16px;">' . $saudacaoHtml . '</p>'
        . '<p style="margin:0 0 16px;">Recebemos um pedido para redefinir a password da sua conta na Apoia.</p>'
        . '<p style="margin:0 0 24px;"><a href="' . $linkHtml . '" style="display:inline-block;background:#2563eb;color:#ffffff;text-decoration:none;padding:12px 20px;border-radius:8px;font-weight:bold;">Definir nova password</a></p>'
        . '<p style="margin:0 0 12px;">Se o botão não funcionar, abra este endereço no navegador:</p>'
        . '<p style="margin:0 0 24px;word-break:break-all;"><a href="' . $linkHtml . '">' . $linkHtml . '</a></p>'
        . '<p style="margin:0 0 12px;">O link é válido por ' . (int) $minutos . ' minutos e só pode ser usado uma vez.</p>'
        . '<p style="margin:0 0 24px;">Se não pediu esta alteração, ignore este e-mail: a sua password actual mantém-se.</p>'
        . '<p style="margin:0;color:#6b7280;font-size:13px;">Apoia — Plataforma de Financiamento Colectivo</p>'
        . '</div></body></html>';

    $resultado = enviarEmail($email, $assunto, $corpo, $corpoHtml);
    if (empty($resultado["enviado"])) {
        error_log("Recuperação de password: falha no envio Resend — " . ($resultado["erro"] ?? "erro desconhecido"));
        return false;
    }
    return true;
}
