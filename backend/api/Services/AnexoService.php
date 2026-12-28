<?php
require_once dirname(__DIR__, 2) . '/dao/AnexoDAO.php';
require_once dirname(__DIR__, 2) . '/model/Anexo.php';

class AnexoService {
    private $dao;

    public function __construct() {
        $this->dao = new AnexoDAO();
    }

    public function listarPorCampanha($idCampanha) {
        return $this->dao->porCampanha((int) $idCampanha);
    }

    public function listarPorPrestacao($idPrestacao) {
        return $this->dao->porPrestacao((int) $idPrestacao);
    }
}
