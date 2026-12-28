<?php
require_once dirname(__DIR__, 2) . '/dao/PrestacaoContasDAO.php';
require_once dirname(__DIR__, 2) . '/dao/CampanhaDAO.php';
require_once dirname(__DIR__, 2) . '/model/PrestacaoContas.php';
require_once __DIR__ . '/../helpers/ValidarDados.php';

class PrestacaoContasService {
    use ValidarDados;

    private $dao;

    public function __construct() {
        $this->dao = new PrestacaoContasDAO();
    }

    // CREATE: registar uma despesa da campanha
    public function registar($idCampanha, $descricao, $valorUtilizado, $data) {
        if (!($idCampanha > 0
            && $this->texto($descricao, 5000)
            && $this->numeroPositivo($valorUtilizado)
            && $this->dataValida($data))) {
            return false;
        }

        if ($data > date('Y-m-d')) {
            throw new Exception("A data da despesa não pode ser futura.");
        }

        $campanha = (new CampanhaDAO())->buscarPorId((int) $idCampanha);
        if ($campanha === null) {
            return false;
        }

        if (!in_array($campanha->getEstado(), ["aprovada", "encerrada"], true)) {
            throw new Exception("Só é possível prestar contas de campanhas aprovadas ou encerradas.");
        }

        $saldo = $campanha->getValorArrecadado() - $this->dao->totalUtilizado((int) $idCampanha);
        if ($saldo <= 0) {
            throw new Exception("Esta campanha ainda não tem saldo disponível para despesas.");
        }
        if ((float) $valorUtilizado > $saldo) {
            throw new Exception("A despesa ultrapassa o saldo disponível (" . number_format($saldo, 2, ",", " ") . " MT).");
        }

        $prestacao = new PrestacaoContas(
            null,
            (int) $idCampanha,
            trim($descricao),
            (float) $valorUtilizado,
            $data
        );
        return $this->dao->registar($prestacao);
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
