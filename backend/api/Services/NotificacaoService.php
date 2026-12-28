<?php
require_once dirname(__DIR__, 2) . '/dao/NotificacaoDAO.php';
require_once dirname(__DIR__, 2) . '/model/Notificacao.php';
require_once __DIR__ . '/../helpers/ValidarDados.php';

class NotificacaoService {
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

    // CREATE: aviso a todos os administradores
    public function enviarParaAdministradores($tipo, $mensagem) {
        if ($this->texto($tipo, 50) && $this->texto($mensagem, 5000)) {
            return $this->dao->enviarParaAdministradores(trim($tipo), trim($mensagem), date('Y-m-d H:i:s'));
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

    public function contarNaoLidas($idUtilizador) {
        return count($this->dao->naoLidas((int) $idUtilizador));
    }

    // UPDATE
    public function marcarComoLida($id, $idUtilizador) {
        return $this->dao->marcarComoLida((int) $id, (int) $idUtilizador);
    }

    public function marcarTodasComoLidas($idUtilizador) {
        return $this->dao->marcarTodasComoLidas((int) $idUtilizador);
    }
}
