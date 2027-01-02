<?php
require_once dirname(__DIR__, 2) . '/dao/DoacaoDAO.php';
require_once dirname(__DIR__, 2) . '/model/Doacao.php';
require_once __DIR__ . '/../helpers/ValidarDados.php';

class DoacaoService {
    use ValidarDados;

    private $dao;

    public function __construct() {
        $this->dao = new DoacaoDAO();
    }

    // CREATE: regista a doação como pendente (sem creditar a campanha) até confirmação do pagamento
    public function criarPendente($idApoiador, $idCampanha, $idMetodoPagamento, $valor, $anonima = false) {
        if ($idApoiador > 0
            && $idCampanha > 0
            && $idMetodoPagamento > 0
            && $this->numeroPositivo($valor)
            && $valor >= 50) {

            if (!$this->dao->aceitaDoacoes($idCampanha)) {
                throw new Exception("Esta campanha já não está a receber doações (encerrada, suspensa ou fora do prazo).");
            }

            $doacao = new Doacao(
                null,
                (int) $idApoiador,
                (int) $idCampanha,
                (int) $idMetodoPagamento,
                (float) $valor,
                date('Y-m-d H:i:s'),
                (bool) $anonima,
                'pendente'
            );
            $id = $this->dao->registar($doacao);
            if ($id === false) {
                throw new Exception("Não foi possível registar a doação. Verifique os dados indicados.");
            }
            return $id;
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

    public function contarApoiadoresPorCampanha($idCampanha) {
        return $this->dao->contarApoiadoresPorCampanha((int) $idCampanha);
    }

    public function contarApoiadores() {
        return $this->dao->contarApoiadores();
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
}
