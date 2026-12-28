<?php
/* Sessão, perfis e CSRF da API. */

function csrfApi() {
    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf_token"];
}

function exigirCsrfApi() {
    $enviado = $_SERVER["HTTP_X_CSRF_TOKEN"] ?? "";
    if ($enviado === "") {
        $enviado = $_POST["csrf_token"] ?? "";
    }
    if (!is_string($enviado) || $enviado === "" || !hash_equals(csrfApi(), $enviado)) {
        falha("Pedido inválido. Recarregue a página e tente de novo.", 403);
    }
}

function exigirPostApi() {
    if (($_SERVER["REQUEST_METHOD"] ?? "GET") !== "POST") {
        falha("Método não permitido. Use POST para esta acção.", 405);
    }
}

function utilizadorApi() {
    return isset($_SESSION["utilizador"]) ? $_SESSION["utilizador"] : null;
}

function exigirLoginApi() {
    if (utilizadorApi() === null) {
        falha("Inicie sessão para continuar.", 401);
    }
}

function exigirTipoApi(array $tipos) {
    exigirLoginApi();
    $u = utilizadorApi();
    if (!in_array($u["tipo"], $tipos, true)) {
        falha("Acesso negado. Esta acção não está disponível para o seu perfil.", 403);
    }
}

function iniciaisApi($nome) {
    $partes = preg_split('/\s+/', trim((string) $nome));
    $partes = array_values(array_filter($partes));
    if (count($partes) === 0) {
        return "?";
    }
    if (count($partes) === 1) {
        return mb_strtoupper(mb_substr($partes[0], 0, 2));
    }
    return mb_strtoupper(mb_substr($partes[0], 0, 1) . mb_substr($partes[1], 0, 1));
}

function dadosSessaoApi(Utilizador $utilizador) {
    if ($utilizador instanceof Administrador) {
        $tipo = "administrador";
        $idPapel = $utilizador->getIdAdministrador();
    } elseif ($utilizador instanceof Criador) {
        $tipo = "criador";
        $idPapel = $utilizador->getIdCriador();
    } else {
        $tipo = "apoiador";
        $idPapel = $utilizador->getIdApoiador();
    }

    return [
        "id" => (int) $utilizador->getIdUtilizador(),
        "idPapel" => (int) $idPapel,
        "nome" => $utilizador->getNome(),
        "email" => $utilizador->getEmail(),
        "tipo" => $tipo,
        "iniciais" => iniciaisApi($utilizador->getNome()),
        "estado" => $utilizador->getEstado(),
        "dataRegisto" => $utilizador->getDataRegisto(),
    ];
}

function iniciarSessaoApi(Utilizador $utilizador) {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
    $_SESSION["utilizador"] = dadosSessaoApi($utilizador);
}

function actualizarSessaoApi(Utilizador $utilizador) {
    if (utilizadorApi() !== null) {
        $_SESSION["utilizador"] = dadosSessaoApi($utilizador);
    }
}

function limparSessaoApi() {
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}
