<?php
require_once __DIR__ . "/Utilizador.php";

class Apoiador extends Utilizador {
    private $idApoiador;

    public function __construct($idApoiador, $idUtilizador, $nome, $email, $password, $estado, $dataRegisto)
    {
        parent::__construct($idUtilizador, $nome, $email, $password, $estado, $dataRegisto);
        $this->idApoiador = $idApoiador;
    }

    public function getIdApoiador(){ return $this->idApoiador; }
}
