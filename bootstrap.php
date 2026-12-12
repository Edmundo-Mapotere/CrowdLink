<?php
/* Arranque comum a todas as páginas PHP. */

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        "httponly" => true,
        "samesite" => "Lax",
    ]);
    session_start();
}

require_once __DIR__ . "/config/conexao.php";
require_once __DIR__ . "/config/helpers.php";
require_once __DIR__ . "/config/Acesso.php";

/* Modelos */
foreach ([
    "Utilizador", "Administrador", "Criador", "Apoiador",
    "Campanha", "Notificacao", "Doacao", "Validacao", "Comentario",
    "Categoria", "CampanhaCategoria", "PrestacaoContas", "Anexo",
    "MetodoPagamento",
] as $modelo) {
    require_once __DIR__ . "/model/" . $modelo . ".php";
}

/* DAOs */
foreach ([
    "Utilizador", "Campanha", "Doacao", "Categoria", "Notificacao",
    "Validacao", "PrestacaoContas", "Anexo", "MetodoPagamento",
] as $dao) {
    require_once __DIR__ . "/dao/" . $dao . "DAO.php";
}

/* Controllers */
foreach ([
    "Utilizador", "Campanha", "Doacao", "Categoria", "Notificacao",
    "Validacao", "PrestacaoContas", "Anexo",
] as $controller) {
    require_once __DIR__ . "/controller/" . $controller . "Controller.php";
}
