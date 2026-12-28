<?php
require_once __DIR__ . "/Utilizador.php";

class Administrador extends Utilizador {
    private $idAdministrador;

    public function __construct($idAdministrador, $idUtilizador, $nome, $email, $password, $estado, $dataRegisto)
    {
        parent::__construct($idUtilizador, $nome, $email, $password, $estado, $dataRegisto);
        $this->idAdministrador = $idAdministrador;
    }

    public function getIdAdministrador(){ return $this->idAdministrador; }
}
