<?php
class CampanhaCategoria {
    private $idCampanha;
    private $idCategoria;

    public function __construct($idCampanha, $idCategoria)
    {
        $this->idCampanha = $idCampanha;
        $this->idCategoria = $idCategoria;
    }

    public function getIdCampanha(){ return $this->idCampanha; }
    public function getIdCategoria(){ return $this->idCategoria; }
}
