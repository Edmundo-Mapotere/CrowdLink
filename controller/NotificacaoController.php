<?php
require_once __DIR__ . '/../dao/NotificacaoDAO.php';
require_once __DIR__ . '/../model/Notificacao.php';
require_once __DIR__ . '/ValidarDados.php';

class NotificacaoController {
    use ValidarDados;

    private $dao;

    public function __construct() {
        $this->dao = new NotificacaoDAO();
    }

    // CREATE
    public function enviar($idUtilizador, $tipo, $mensagem) {
        if ($idUtilizador > 0
            && $this->texto($tipo, 50)
            && $this->texto($mensagem, 5000)) {

            $notificacao = new Notificacao(
                null,
                (int) $idUtilizador,
                trim($tipo),
                trim($mensagem),
                date('Y-m-d H:i:s'),
                false
            );
            return $this->dao->enviar($notificacao);
        }
        return false;
    }

    // READ
    public function listarPorUtilizador($idUtilizador) {
        return $this->dao->porUtilizador((int) $idUtilizador);
    }

    public function naoLidas($idUtilizador) {
        return $this->dao->naoLidas((int) $idUtilizador);
    }

    // UPDATE
    public function marcarComoLida($id) {
        return $this->dao->marcarComoLida((int) $id);
    }
}
