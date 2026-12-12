<?php
class PrestacaoContas {
    private $idPrestacaoContas;
    private $idCampanha;
    private $descricao;
    private $valorUtilizado;
    private $data;

    public function __construct($idPrestacaoContas, $idCampanha, $descricao, $valorUtilizado, $data)
    {
        $this->idPrestacaoContas = $idPrestacaoContas;
        $this->idCampanha = $idCampanha;
        $this->descricao = $descricao;
        $this->valorUtilizado = $valorUtilizado;
        $this->data = $data;
    }

    public function getIdPrestacaoContas(){ return $this->idPrestacaoContas; }
    public function getIdCampanha(){ return $this->idCampanha; }
    public function getDescricao(){ return $this->descricao; }
    public function getValorUtilizado(){ return $this->valorUtilizado; }
    public function getData(){ return $this->data; }
}
