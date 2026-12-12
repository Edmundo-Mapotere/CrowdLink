<?php
class Comentario {
    private $idComentario;
    private $idApoiador;
    private $idCampanha;
    private $texto;
    private $data;

    public function __construct($idComentario, $idApoiador, $idCampanha, $texto, $data)
    {
        $this->idComentario = $idComentario;
        $this->idApoiador = $idApoiador;
        $this->idCampanha = $idCampanha;
        $this->texto = $texto;
        $this->data = $data;
    }

    public function getIdComentario(){ return $this->idComentario; }
    public function getIdApoiador(){ return $this->idApoiador; }
    public function getIdCampanha(){ return $this->idCampanha; }
    public function getTexto(){ return $this->texto; }
    public function getData(){ return $this->data; }
}
