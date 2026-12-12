<?php
require_once __DIR__ . '/../dao/AnexoDAO.php';
require_once __DIR__ . '/../model/Anexo.php';

class AnexoController {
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

    public function buscarPorId($id) {
        return $this->dao->buscarPorId((int) $id);
    }

    public function apagar($id) {
        return $this->dao->apagar((int) $id);
    }
}
