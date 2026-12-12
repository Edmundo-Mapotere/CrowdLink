<?php
require_once __DIR__ . "/Utilizador.php";

class Criador extends Utilizador {
    private $idCriador;

    public function __construct($idCriador, $idUtilizador, $nome, $email, $password, $estado, $dataRegisto)
    {
        parent::__construct($idUtilizador, $nome, $email, $password, $estado, $dataRegisto);
        $this->idCriador = $idCriador;
    }

    public function getIdCriador(){ return $this->idCriador; }
}
