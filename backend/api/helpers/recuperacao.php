<?php
/* Apoio ao envio de e-mails de recuperação de password. */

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

    $https = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off")
        || (isset($_SERVER["SERVER_PORT"]) && (int) $_SERVER["SERVER_PORT"] === 443);
    $host = trim((string) ($_SERVER["HTTP_HOST"] ?? ""));
    if ($host === "" || !preg_match('/^[A-Za-z0-9.\-]+(?::\d{1,5})?$/', $host)) {
        $host = trim((string) ($_SERVER["SERVER_NAME"] ?? "localhost"));
        if ($host === "") {
            $host = "localhost";
        }
    }

    $script = str_replace("\\", "/", (string) ($_SERVER["SCRIPT_NAME"] ?? ""));
    $pos = strpos($script, "/backend/api/index.php");
    $raiz = $pos === false ? "" : substr($script, 0, $pos);

    return ($https ? "https://" : "http://") . $host . $raiz . "/";
}

/* Tenta enviar o e-mail de recuperação. Devolve se foi enviado e se o link pode ser mostrado localmente. */
function enviarEmailRecuperacaoPassword($nome, $email, $link, $minutos) {
    $modo = (string) configRecuperacao("modoEntrega", "auto");
    if (!in_array($modo, ["auto", "email", "local"], true)) {
        $modo = "auto";
    }

    $enviado = false;
    $podeEnviar = function_exists("mail");
    if ($podeEnviar) {
        /* Em Linux, evita chamar mail() quando o sendmail_path aponta para um binário inexistente. */
        $sendmailPath = trim((string) ini_get("sendmail_path"));
        if ($sendmailPath !== "") {
            $partes = preg_split('/\s+/', $sendmailPath);
            $binario = isset($partes[0]) ? $partes[0] : "";
            if ($binario !== "" && $binario[0] === "/" && !@is_executable($binario)) {
                $podeEnviar = false;
            }
        }
    }

    if ($modo !== "local" && $podeEnviar) {
        $remetente = trim((string) configRecuperacao("remetente", "no-reply@apoia.mz"));
        if (!filter_var($remetente, FILTER_VALIDATE_EMAIL)) {
            $remetente = "no-reply@apoia.mz";
        }

        $assunto = "Apoia — recuperação de password";
        $assuntoCodificado = "=?UTF-8?B?" . base64_encode($assunto) . "?=";
        $saudacao = trim((string) $nome) !== "" ? "Olá " . trim((string) $nome) . "," : "Olá,";
        $corpo = $saudacao . "\n\n"
            . "Recebemos um pedido para redefinir a password da sua conta na Apoia.\n\n"
            . "Abra o endereço abaixo para definir uma nova password:\n"
            . $link . "\n\n"
            . "O link é válido por " . (int) $minutos . " minutos e só pode ser usado uma vez.\n"
            . "Se não pediu esta alteração, ignore este e-mail: a sua password actual mantém-se.\n\n"
            . "Apoia — Plataforma de Financiamento Colectivo\n";
        $cabecalhos = "MIME-Version: 1.0\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n"
            . "From: Apoia <" . $remetente . ">\r\n"
            . "Reply-To: " . $remetente . "\r\n"
            . "X-Mailer: PHP/" . phpversion();

        $enviado = @mail($email, $assuntoCodificado, $corpo, $cabecalhos);
    }

    $exporLink = !$enviado
        && $modo !== "email"
        && (bool) configRecuperacao("exporLinkEmDesenvolvimento", false);

    return [
        "enviado" => (bool) $enviado,
        "exporLink" => $exporLink,
    ];
}
