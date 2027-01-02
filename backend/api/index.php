<?php
/* Ponto de entrada único da API JSON.
   Exemplos:
   GET  backend/api/index.php?object=campanha&funcao=listar
   GET  backend/api/index.php?object=campanha&funcao=ver&id=4
   POST backend/api/index.php?object=auth&funcao=entrar
*/

require_once __DIR__ . "/bootstrap.php";

$object = (string) ($_GET["object"] ?? "");
$funcao = (string) ($_GET["funcao"] ?? "");
$metodo = $_SERVER["REQUEST_METHOD"] ?? "GET";

try {
    $rotasPost = [
        "auth" => ["entrar", "registo", "recuperarPassword", "redefinirPassword", "sair"],
        "campanha" => ["criar", "editar", "encerrar", "aprovar", "rejeitar", "suspender"],
        "doacao" => ["criar", "emailRecibo"],
        "pagamento" => ["webhook"],
        "prestacao" => ["criar", "apagar"],
        "utilizador" => ["actualizarPerfil", "alterarPassword", "bloquear", "activar", "apagar"],
        "notificacao" => ["marcarLida", "marcarTodas"],
        "perfil" => ["criar", "adicionarFuncionalidade", "removerFuncionalidade"],
    ];
    $exigePost = isset($rotasPost[$object]) && in_array($funcao, $rotasPost[$object], true);
    if ($exigePost && $metodo !== "POST") {
        header("Allow: POST");
        falha("Método não permitido. Use POST para esta acção.", 405);
    }

    $rotaWebhook = $object === "pagamento" && $funcao === "webhook";
    if ($metodo === "POST" && !$rotaWebhook) {
        exigirCsrfApi();
    }

    $dados = array_merge($_GET, jsonEntrada());
    $resultado = null;

    switch ($object) {
        case "auth":
            $c = new AuthApiController();
            switch ($funcao) {
                case "me": $resultado = $c->me(); break;
                case "entrar": $resultado = $c->entrar($dados); break;
                case "registo": $resultado = $c->registo($dados); break;
                case "recuperarPassword": $resultado = $c->recuperarPassword($dados); break;
                case "validarToken": $resultado = $c->validarToken($dados); break;
                case "redefinirPassword": $resultado = $c->redefinirPassword($dados); break;
                case "sair": $resultado = $c->sair(); break;
                default: falha("Acção de autenticação não encontrada.", 404);
            }
            break;

        case "campanha":
            $c = new CampanhaApiController();
            switch ($funcao) {
                case "home": $resultado = $c->home(); break;
                case "listar": $resultado = $c->listar($dados); break;
                case "ver": $resultado = $c->ver($dados); break;
                case "verificarTitulo": $resultado = $c->verificarTitulo($dados); break;
                case "minhas": $resultado = $c->minhas(); break;
                case "criar": $resultado = $c->criar($dados); break;
                case "editar": $resultado = $c->editar($dados); break;
                case "encerrar": $resultado = $c->encerrar($dados); break;
                case "pendentes": $resultado = $c->pendentes(); break;
                case "publicadas": $resultado = $c->publicadas(); break;
                case "aprovar": $resultado = $c->aprovar($dados); break;
                case "rejeitar": $resultado = $c->rejeitar($dados); break;
                case "suspender": $resultado = $c->suspender($dados); break;
                default: falha("Acção de campanha não encontrada.", 404);
            }
            break;

        case "categoria":
            $c = new CategoriaApiController();
            if ($funcao === "listar") {
                $resultado = $c->listar();
            } else {
                falha("Acção de categoria não encontrada.", 404);
            }
            break;

        case "metodo":
            $c = new MetodoApiController();
            if ($funcao === "listar") {
                $resultado = $c->listar();
            } else {
                falha("Acção de método não encontrada.", 404);
            }
            break;

        case "doacao":
            $c = new DoacaoApiController();
            switch ($funcao) {
                case "criar": $resultado = $c->criar($dados); break;
                case "estadoPagamento": $resultado = $c->estadoPagamento($dados); break;
                case "minhas": $resultado = $c->minhas(); break;
                case "recibo": $resultado = $c->recibo($dados); break;
                case "emailRecibo": $resultado = $c->emailRecibo($dados); break;
                default: falha("Acção de doação não encontrada.", 404);
            }
            break;

        case "pagamento":
            $c = new PagamentoApiController();
            switch ($funcao) {
                case "webhook": $resultado = $c->webhook(); break;
                default: falha("Acção de pagamento não encontrada.", 404);
            }
            break;

        case "prestacao":
            $c = new PrestacaoApiController();
            switch ($funcao) {
                case "listar": $resultado = $c->listar($dados); break;
                case "criar": $resultado = $c->criar($dados); break;
                case "apagar": $resultado = $c->apagar($dados); break;
                default: falha("Acção de prestação de contas não encontrada.", 404);
            }
            break;

        case "utilizador":
            $c = new UtilizadorApiController();
            switch ($funcao) {
                case "perfil": $resultado = $c->perfil(); break;
                case "actualizarPerfil": $resultado = $c->actualizarPerfil($dados); break;
                case "alterarPassword": $resultado = $c->alterarPassword($dados); break;
                case "listar": $resultado = $c->listar($dados); break;
                case "bloquear": $resultado = $c->bloquear($dados); break;
                case "activar": $resultado = $c->activar($dados); break;
                case "apagar": $resultado = $c->apagar($dados); break;
                default: falha("Acção de utilizador não encontrada.", 404);
            }
            break;

        case "notificacao":
            $c = new NotificacaoApiController();
            switch ($funcao) {
                case "listar": $resultado = $c->listar($dados); break;
                case "marcarLida": $resultado = $c->marcarLida($dados); break;
                case "marcarTodas": $resultado = $c->marcarTodas(); break;
                default: falha("Acção de notificação não encontrada.", 404);
            }
            break;

        case "anexo":
            $c = new AnexoApiController();
            if ($funcao === "listar") {
                $resultado = $c->listar($dados);
            } else {
                falha("Acção de anexo não encontrada.", 404);
            }
            break;

        case "perfil":
            $c = new PerfilApiController();
            switch ($funcao) {
                case "listar": $resultado = $c->listar(); break;
                case "criar": $resultado = $c->criar($dados); break;
                case "adicionarFuncionalidade": $resultado = $c->adicionarFuncionalidade($dados); break;
                case "removerFuncionalidade": $resultado = $c->removerFuncionalidade($dados); break;
                default: falha("Acção de perfil não encontrada.", 404);
            }
            break;

        case "relatorio":
            $c = new RelatorioApiController();
            if ($funcao === "csv") {
                $c->csv($dados);
                exit;
            }
            if ($funcao === "resumo") {
                $resultado = $c->resumo($dados);
            } else {
                falha("Acção de relatório não encontrada.", 404);
            }
            break;

        default:
            falha("Recurso não encontrado.", 404);
    }

    sucesso($resultado);
} catch (ApiException $e) {
    responder([
        "ok" => false,
        "erro" => $e->getMessage(),
        "campos" => $e->campos,
    ], $e->codigoHttp);
} catch (Throwable $e) {
    error_log("API Apoia: " . $e->getMessage() . " em " . $e->getFile() . ":" . $e->getLine());
    responder([
        "ok" => false,
        "erro" => "Erro interno do servidor.",
        "campos" => [],
    ], 500);
}
