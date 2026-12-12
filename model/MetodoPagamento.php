<?php
class MetodoPagamento {
    private $idMetodoPagamento;
    private $nome;
    private $activo;

    public function __construct($idMetodoPagamento, $nome, $activo)
    {
        $this->idMetodoPagamento = $idMetodoPagamento;
        $this->nome = $nome;
        $this->activo = $activo;
    }

    public function getIdMetodoPagamento(){ return $this->idMetodoPagamento; }
    public function getNome(){ return $this->nome; }
    public function getActivo(){ return $this->activo; }
}
