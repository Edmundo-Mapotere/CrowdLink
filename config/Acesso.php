<?php
class Acesso {

    // Qualquer utilizador autenticado
    public static function exigirLogin() {
        if (!isset($_SESSION["utilizador"])) {
            header("Location: ../auth/entrar.php");
            exit;
        }
    }

    // Só os tipos indicados
    public static function exigirTipo(array $tipos) {
        self::exigirLogin();
        if (!in_array($_SESSION["utilizador"]["tipo"], $tipos, true)) {
            http_response_code(403);
            die("Acesso negado");
        }
    }
}
