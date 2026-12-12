<?php
require_once __DIR__ . '/../dao/CampanhaDAO.php';
require_once __DIR__ . '/../model/Campanha.php';
require_once __DIR__ . '/ValidarDados.php';

class CampanhaController {
    use ValidarDados;

    private $dao;

    public function __construct() {
        $this->dao = new CampanhaDAO();
    }

    // CREATE: a campanha fica pendente até ser validada pelo administrador
    public function criar($idCriador, $titulo, $descricao, $metaFinanceira, $dataInicio, $dataLimite, $idCategoria = null) {
        if ($idCriador > 0
            && $this->texto($titulo, 150)
            && $this->texto($descricao, 5000)
            && $this->numeroPositivo($metaFinanceira)
            && $this->dataValida($dataInicio)
            && $this->dataValida($dataLimite)
            && strtotime($dataLimite) > strtotime($dataInicio)
            && ($idCategoria === null || $idCategoria > 0)) {

            $campanha = new Campanha(
                null,
                (int) $idCriador,
                trim($titulo),
                trim($descricao),
                (float) $metaFinanceira,
                0,
                $dataInicio,
                $dataLimite,
                'pendente'
            );
            if ($idCategoria === null) {
                return $this->dao->criar($campanha);
            }
            return $this->dao->criarComCategoria($campanha, (int) $idCategoria);
        }
        return false;
    }

    // READ
    public function buscarPorId($id) {
        return $this->dao->buscarPorId((int) $id);
    }

    public function listar($pesquisa = null) {
        return $this->dao->getAll($pesquisa);
    }

    public function porCategoria($idCategoria) {
        return $this->dao->porCategoria((int) $idCategoria);
    }

    public function porEstado($estado) {
        return $this->dao->porEstado($estado);
    }

    public function porCriador($idCriador) {
        return $this->dao->porCriador((int) $idCriador);
    }

    public function idCategoria($idCampanha) {
        return $this->dao->idCategoria((int) $idCampanha);
    }

    public function totalPorCategoria() {
        return $this->dao->totalPorCategoria();
    }

    // UPDATE: dados da campanha
    public function editar($id, $titulo, $descricao, $metaFinanceira, $dataLimite) {
        if ($id > 0
            && $this->texto($titulo, 150)
            && $this->texto($descricao, 5000)
            && $this->numeroPositivo($metaFinanceira)
            && $this->dataValida($dataLimite)) {

            return $this->dao->actualizar((int) $id, trim($titulo), trim($descricao), (float) $metaFinanceira, $dataLimite);
        }
        return false;
    }

    // UPDATE: valor arrecadado (chamado depois de cada doação)
    public function actualizarValor($id, $valor) {
        if ($id > 0 && $this->numeroPositivo($valor)) {
            return $this->dao->actualizarValor((int) $id, (float) $valor);
        }
        return false;
    }

    // Verifica se a meta já foi atingida
    public function metaAtingida($id) {
        $campanha = $this->dao->buscarPorId((int) $id);
        if ($campanha == null) {
            return false;
        }
        return $campanha->getValorArrecadado() >= $campanha->getMetaFinanceira();
    }

    // UPDATE: encerrar campanha (criador ou administrador)
    public function encerrar($id) {
        return $this->dao->mudarEstado((int) $id, 'encerrada');
    }
}
