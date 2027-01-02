<?php
/* Configuração da recuperação de password (envio por e-mail via Resend).
   - remetente: endereço de origem verificado no Resend (ex.: "Apoia <no-reply@seudominio.mz>").
     Pode ser definido por RESEND_FROM.
   - resendApiKey: chave da API Resend. Por omissão é lida de RESEND_API_KEY.
   - resendApiUrl: URL da API Resend (por omissão https://api.resend.com/emails).
   - urlBase: endereço público da raiz do projecto (ex.: https://apoia.mz/).
     Pode ser definido por APP_URL_BASE.
   - validadeMinutos: validade do link de recuperação.
   - transporte: "resend" (por omissão) ou "smtp" para envio local (ex.: Mailpit).
     Pode ser definido por MAIL_TRANSPORTE.
   - smtpHost / smtpPort: servidor SMTP local (por omissão 127.0.0.1:1025).
     Podem ser definidos por MAIL_HOST e MAIL_PORT.

   Os segredos não devem ser guardados no repositório: usa variáveis de ambiente
   (RESEND_API_KEY, RESEND_FROM, RESEND_API_URL, APP_URL_BASE) ou cria
   backend/config/recuperacao.local.php (ignorado pelo Git) com os overrides. */

$envRecuperacao = static function ($nome) {
    $valor = getenv($nome);
    if (($valor === false || $valor === "") && isset($_SERVER[$nome])) {
        $valor = $_SERVER[$nome];
    }
    if (($valor === false || $valor === "") && isset($_ENV[$nome])) {
        $valor = $_ENV[$nome];
    }
    return is_string($valor) ? trim($valor) : "";
};

$remetenteEnv = $envRecuperacao("RESEND_FROM");
$chaveEnv = $envRecuperacao("RESEND_API_KEY");
$urlEnv = $envRecuperacao("RESEND_API_URL");
$urlBaseEnv = $envRecuperacao("APP_URL_BASE");
$transporteEnv = $envRecuperacao("MAIL_TRANSPORTE");
$smtpHostEnv = $envRecuperacao("MAIL_HOST");
$smtpPortEnv = $envRecuperacao("MAIL_PORT");

$config = [
    "remetente" => $remetenteEnv !== "" ? $remetenteEnv : "Apoia <no-reply@apoia.mz>",
    "resendApiKey" => $chaveEnv,
    "resendApiUrl" => $urlEnv !== "" ? $urlEnv : "https://api.resend.com/emails",
    "validadeMinutos" => 30,
    "urlBase" => $urlBaseEnv,
    "transporte" => $transporteEnv !== "" ? strtolower($transporteEnv) : "resend",
    "smtpHost" => $smtpHostEnv !== "" ? $smtpHostEnv : "127.0.0.1",
    "smtpPort" => $smtpPortEnv !== "" ? (int) $smtpPortEnv : 1025,
];

$local = __DIR__ . "/recuperacao.local.php";
if (is_file($local)) {
    $extra = require $local;
    if (is_array($extra)) {
        $config = array_merge($config, $extra);
    }
}

return $config;
