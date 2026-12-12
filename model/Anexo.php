<?php
class Anexo {
    private $idAnexo;
    private $idCampanha;
    private $idPrestacaoContas;
    private $tipo;
    private $nomeFicheiro;
    private $caminho;
    private $dataUpload;

    public function __construct($idAnexo, $idCampanha, $idPrestacaoContas, $tipo, $nomeFicheiro, $caminho, $dataUpload)
    {
        $this->idAnexo = $idAnexo;
        $this->idCampanha = $idCampanha;
        $this->idPrestacaoContas = $idPrestacaoContas;
        $this->tipo = $tipo;
        $this->nomeFicheiro = $nomeFicheiro;
        $this->caminho = $caminho;
        $this->dataUpload = $dataUpload;
    }

    public function getIdAnexo(){ return $this->idAnexo; }
    public function getIdCampanha(){ return $this->idCampanha; }
    public function getIdPrestacaoContas(){ return $this->idPrestacaoContas; }
    public function getTipo(){ return $this->tipo; }
    public function getNomeFicheiro(){ return $this->nomeFicheiro; }
    public function getCaminho(){ return $this->caminho; }
    public function getDataUpload(){ return $this->dataUpload; }
}
