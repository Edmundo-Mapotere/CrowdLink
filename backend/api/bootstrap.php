<?php
/* Arranque da API JSON.
   Carrega configuração, modelos, DAOs, services (regras de negócio),
   controllers da API e helpers. */

$httpsApi = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off")
    || (isset($_SERVER["SERVER_PORT"]) && (int) $_SERVER["SERVER_PORT"] === 443);

ini_set("session.use_strict_mode", "1");
ini_set("session.use_only_cookies", "1");
ini_set("session.cookie_httponly", "1");
ini_set("session.gc_maxlifetime", "7200");

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        "httponly" => true,
        "secure" => $httpsApi,
        "samesite" => "Lax",
        "path" => "/",
    ]);
    session_start();
}

header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("Referrer-Policy: no-referrer");
if ($httpsApi) {
    header("Strict-Transport-Security: max-age=31536000; includeSubDomains");
}

date_default_timezone_set("Africa/Maputo");

require_once dirname(__DIR__) . "/config/conexao.php";

/* Modelos */
foreach ([
    "Utilizador", "Administrador", "Criador", "Apoiador",
    "Campanha", "Notificacao", "Doacao", "Pagamento", "Validacao",
    "Categoria", "PrestacaoContas", "Anexo",
    "MetodoPagamento", "Perfil", "Funcionalidade",
] as $modelo) {
    require_once dirname(__DIR__) . "/model/" . $modelo . ".php";
}

/* DAOs */
foreach ([
    "Utilizador", "Campanha", "Doacao", "Pagamento", "Categoria", "Notificacao",
    "Validacao", "PrestacaoContas", "Anexo", "MetodoPagamento", "Perfil",
] as $dao) {
    require_once dirname(__DIR__) . "/dao/" . $dao . "DAO.php";
}

/* Services de regras de negócio */
foreach ([
    "Utilizador", "Campanha", "Doacao", "Pagamento", "Categoria", "Notificacao",
    "Validacao", "PrestacaoContas", "Anexo", "Perfil",
] as $service) {
    require_once __DIR__ . "/Services/" . $service . "Service.php";
}

require_once __DIR__ . "/helpers/foto_campanha.php";
require_once dirname(__DIR__) . "/config/upload.php";

require_once __DIR__ . "/helpers/basic.php";
require_once __DIR__ . "/helpers/pagamentos.php";
require_once __DIR__ . "/helpers/conteudo.php";
require_once __DIR__ . "/helpers/documentos_categoria.php";
require_once __DIR__ . "/helpers/recuperacao.php";
require_once __DIR__ . "/helpers/recibo_email.php";
require_once __DIR__ . "/Auth.php";
require_once __DIR__ . "/serializers.php";

/* Controllers da API */
foreach (glob(__DIR__ . "/Controllers/*.php") as $ficheiro) {
    require_once $ficheiro;
}

/* Fecho automático das campanhas cujo prazo terminou.
   Corre em cada pedido à API para manter os estados actualizados sem depender de cron. */
try {
    (new CampanhaService())->fecharExpiradas();
} catch (Throwable $ex) {
    error_log("Fecho automático de campanhas: " . $ex->getMessage());
}
