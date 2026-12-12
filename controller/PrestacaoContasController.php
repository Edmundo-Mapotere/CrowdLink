<?php
require_once __DIR__ . '/../dao/PrestacaoContasDAO.php';
require_once __DIR__ . '/../model/PrestacaoContas.php';
require_once __DIR__ . '/ValidarDados.php';

class PrestacaoContasController {
    use ValidarDados;

    private $dao;

    public function __construct() {
        $this->dao = new PrestacaoContasDAO();
    }

    // CREATE: registar uma despesa da campanha
    public function registar($idCampanha, $descricao, $valorUtilizado, $data) {
        if ($idCampanha > 0
            && $this->texto($descricao, 5000)
            && $this->numeroPositivo($valorUtilizado)
            && $this->dataValida($data)) {

            $prestacao = new PrestacaoContas(
                null,
                (int) $idCampanha,
                trim($descricao),
                (float) $valorUtilizado,
                $data
            );
            return $this->dao->registar($prestacao);
        }
        return false;
    }

    // READ
    public function listarPorCampanha($idCampanha) {
        return $this->dao->porCampanha((int) $idCampanha);
    }

    public function buscarPorId($id) {
        return $this->dao->buscarPorId((int) $id);
    }

    public function totalUtilizado($idCampanha) {
        return $this->dao->totalUtilizado((int) $idCampanha);
    }

    public function apagar($id) {
        return $this->dao->apagar((int) $id);
    }
}
