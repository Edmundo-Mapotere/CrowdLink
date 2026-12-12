<?php
class Doacao {
    private $idDoacao;
    private $idApoiador;
    private $idCampanha;
    private $idMetodoPagamento;
    private $valor;
    private $data;
    private $anonima;
    private $estado;

    public function __construct($idDoacao, $idApoiador, $idCampanha, $idMetodoPagamento, $valor, $data, $anonima, $estado)
    {
        $this->idDoacao = $idDoacao;
        $this->idApoiador = $idApoiador;
        $this->idCampanha = $idCampanha;
        $this->idMetodoPagamento = $idMetodoPagamento;
        $this->valor = $valor;
        $this->data = $data;
        $this->anonima = $anonima;
        $this->estado = $estado;
    }

    public function getIdDoacao(){ return $this->idDoacao; }
    public function getIdApoiador(){ return $this->idApoiador; }
    public function getIdCampanha(){ return $this->idCampanha; }
    public function getIdMetodoPagamento(){ return $this->idMetodoPagamento; }
    public function getValor(){ return $this->valor; }
    public function getData(){ return $this->data; }
    public function getAnonima(){ return $this->anonima; }
    public function getEstado(){ return $this->estado; }
}
