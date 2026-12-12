<?php
class Utilizador {
    private $idUtilizador;
    private $nome;
    private $email;
    private $password;
    private $estado;
    private $dataRegisto;

    public function __construct($idUtilizador, $nome, $email, $password, $estado, $dataRegisto)
    {
        $this->idUtilizador = $idUtilizador;
        $this->nome = $nome;
        $this->email = $email;
        $this->password = $password;
        $this->estado = $estado;
        $this->dataRegisto = $dataRegisto;
    }

    public function getIdUtilizador(){ return $this->idUtilizador; }
    public function getNome(){ return $this->nome; }
    public function getEmail(){ return $this->email; }
    public function getPassword(){ return $this->password; }
    public function getEstado(){ return $this->estado; }
    public function getDataRegisto(){ return $this->dataRegisto; }
}
