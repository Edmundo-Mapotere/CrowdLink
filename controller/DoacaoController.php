<?php
require_once __DIR__ . '/../dao/DoacaoDAO.php';
require_once __DIR__ . '/../model/Doacao.php';
require_once __DIR__ . '/ValidarDados.php';

class DoacaoController {
    use ValidarDados;

    private $dao;

    public function __construct() {
        $this->dao = new DoacaoDAO();
    }

    // CREATE: valor mínimo de 50 MT
    public function registar($idApoiador, $idCampanha, $idMetodoPagamento, $valor, $anonima = false) {
        if ($idApoiador > 0
            && $idCampanha > 0
            && $idMetodoPagamento > 0
            && $this->numeroPositivo($valor)
            && $valor >= 50) {

            if ($this->dao->campanhaEncerrada($idCampanha)) {
                throw new Exception("Esta campanha já está encerrada.");
            }

            $doacao = new Doacao(
                null,
                (int) $idApoiador,
                (int) $idCampanha,
                (int) $idMetodoPagamento,
                (float) $valor,
                date('Y-m-d H:i:s'),
                (bool) $anonima,
                'confirmada'
            );
            return $this->dao->registar($doacao);
        }
        return false;
    }

    // READ
    public function buscarPorId($id) {
        return $this->dao->buscarPorId((int) $id);
    }

    public function listarPorCampanha($idCampanha) {
        return $this->dao->porCampanha((int) $idCampanha);
    }

    public function listarPorApoiador($idApoiador) {
        return $this->dao->porApoiador((int) $idApoiador);
    }

    public function totalPorCampanha($idCampanha) {
        return $this->dao->totalPorCampanha((int) $idCampanha);
    }

    public function contarApoiadoresPorCampanha($idCampanha) {
        return $this->dao->contarApoiadoresPorCampanha((int) $idCampanha);
    }

    public function contarApoiadores() {
        return $this->dao->contarApoiadores();
    }

    public function totalGeral() {
        return $this->dao->totalGeral();
    }

    public function contarGeral() {
        return $this->dao->contarGeral();
    }

    public function porMes($limite = 6) {
        return $this->dao->porMes($limite);
    }

    public function totalPorCriador($idCriador) {
        return $this->dao->totalPorCriador((int) $idCriador);
    }

    public function contarApoiadoresPorCriador($idCriador) {
        return $this->dao->contarApoiadoresPorCriador((int) $idCriador);
    }

    public function totalGeralDesde($desde = null) {
        return $this->dao->totalGeralDesde($desde);
    }

    public function contarGeralDesde($desde = null) {
        return $this->dao->contarGeralDesde($desde);
    }

    public function porMesDesde($desde = null, $limite = 12) {
        return $this->dao->porMesDesde($desde, $limite);
    }

    // UPDATE: reembolsar doação (administrador)
    public function reembolsar($id) {
        return $this->dao->reembolsar((int) $id);
    }
}
