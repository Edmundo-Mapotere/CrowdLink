<?php
class Campanha {
    private $idCampanha;
    private $idCriador;
    private $titulo;
    private $descricao;
    private $metaFinanceira;
    private $valorArrecadado;
    private $dataInicio;
    private $dataLimite;
    private $estado;
    private $provincia;

    public function __construct($idCampanha, $idCriador, $titulo, $descricao, $metaFinanceira, $valorArrecadado, $dataInicio, $dataLimite, $estado, $provincia = null)
    {
        $this->idCampanha = $idCampanha;
        $this->idCriador = $idCriador;
        $this->titulo = $titulo;
        $this->descricao = $descricao;
        $this->metaFinanceira = $metaFinanceira;
        $this->valorArrecadado = $valorArrecadado;
        $this->dataInicio = $dataInicio;
        $this->dataLimite = $dataLimite;
        $this->estado = $estado;
        $this->provincia = $provincia;
    }

    public function getIdCampanha(){ return $this->idCampanha; }
    public function getIdCriador(){ return $this->idCriador; }
    public function getTitulo(){ return $this->titulo; }
    public function getDescricao(){ return $this->descricao; }
    public function getMetaFinanceira(){ return $this->metaFinanceira; }
    public function getValorArrecadado(){ return $this->valorArrecadado; }
    public function getDataInicio(){ return $this->dataInicio; }
    public function getDataLimite(){ return $this->dataLimite; }
    public function getEstado(){ return $this->estado; }
    public function getProvincia(){ return $this->provincia; }
}
