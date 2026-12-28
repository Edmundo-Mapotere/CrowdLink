<?php
require_once dirname(__DIR__, 2) . '/model/Validacao.php';
require_once __DIR__ . '/../helpers/ValidarDados.php';

class ValidacaoService {
    use ValidarDados;

    private $dao;

    public function __construct() {
        $this->dao = new ValidacaoDAO();
    }

    // UPDATE: aprovar campanha (regista a validação e publica a campanha)
    public function aprovar($idAdministrador, $idCampanha) {
        if ($idAdministrador > 0 && $idCampanha > 0) {
            return $this->dao->aprovar((int) $idAdministrador, (int) $idCampanha);
        }
        return false;
    }

    // UPDATE: rejeitar campanha com motivo obrigatório
    public function rejeitar($idAdministrador, $idCampanha, $motivo) {
        if ($idAdministrador > 0 && $idCampanha > 0 && $this->texto($motivo, 500)) {
            return $this->dao->rejeitar((int) $idAdministrador, (int) $idCampanha, trim($motivo));
        }
        return false;
    }

    // UPDATE: suspender campanha já publicada (com motivo obrigatório)
    public function suspender($idAdministrador, $idCampanha, $motivo) {
        if ($idAdministrador > 0 && $idCampanha > 0 && $this->texto($motivo, 500)) {
            return $this->dao->suspender((int) $idAdministrador, (int) $idCampanha, trim($motivo));
        }
        return false;
    }

    // READ
    public function listarPorCampanha($idCampanha) {
        return $this->dao->porCampanha((int) $idCampanha);
    }

    public function listar() {
        return $this->dao->getAll();
    }
}
