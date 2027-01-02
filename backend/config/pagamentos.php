<?php
/* Configuração dos pagamentos online / mobile money (ePay).
   - modo:
       'auto'      usa a ePay quando existe chave; em desenvolvimento local sem
                   chave usa o modo simulado (nenhum dinheiro é movimentado);
       'epay'      exige chave e usa sempre a API real da ePay;
       'simulado'  simula o pagamento localmente (apenas para desenvolvimento).
   - chaveApi: chave secreta da ePay (sk_test_... ou sk_live_...).
     Por omissão é lida da variável de ambiente EPAY_SECRET_KEY.
   - apiUrl: URL base da API ePay (por omissão https://checkout.epay.co.mz/api/v1).
   - urlPublica: endereço público https da raiz do projecto (ex.: https://apoia.mz/).
     Serve para construir o callback_url, return_url e cancel_url enviados à ePay.
     Se ficar vazio, os pagamentos online ePay ficam indisponíveis (503).
   - callbackUrl: URL completa do webhook da ePay. Se vazio, usa urlPublica.
   - intervaloPollingSegundos: intervalo sugerido para consultar o estado do pagamento.
   - simuladoAtrasoSegundos: atraso da confirmação no modo simulado.
   - tectos: limites por método em MT (M-Pesa 250 000; e-Mola 25 000).

   Os segredos não devem ser guardados no repositório: usa variáveis de ambiente
   (EPAY_SECRET_KEY, EPAY_API_URL, EPAY_WEBHOOK_URL, PAGAMENTOS_URL_PUBLICA) ou
   cria backend/config/pagamentos.local.php (ignorado pelo Git) com os overrides. */

$envPagamentos = static function ($nome) {
    $valor = getenv($nome);
    if (($valor === false || $valor === "") && isset($_SERVER[$nome])) {
        $valor = $_SERVER[$nome];
    }
    if (($valor === false || $valor === "") && isset($_ENV[$nome])) {
        $valor = $_ENV[$nome];
    }
    return is_string($valor) ? trim($valor) : "";
};

$chaveEnv = $envPagamentos("EPAY_SECRET_KEY");
$urlApiEnv = $envPagamentos("EPAY_API_URL");
$urlWebhookEnv = $envPagamentos("EPAY_WEBHOOK_URL");
$urlPublicaEnv = $envPagamentos("PAGAMENTOS_URL_PUBLICA");

$config = [
    "modo" => "auto",
    "chaveApi" => $chaveEnv,
    "apiUrl" => $urlApiEnv !== "" ? $urlApiEnv : "https://checkout.epay.co.mz/api/v1",
    "urlPublica" => $urlPublicaEnv,
    "callbackUrl" => $urlWebhookEnv,
    "intervaloPollingSegundos" => 5,
    "simuladoAtrasoSegundos" => 5,
    "tectos" => [
        "mpesa" => 250000.0,
        "emola" => 25000.0,
    ],
];

$local = __DIR__ . "/pagamentos.local.php";
if (is_file($local)) {
    $extra = require $local;
    if (is_array($extra)) {
        $config = array_merge($config, $extra);
    }
}

return $config;
