<?php
class Perfil {
    private $idPerfil;
    private $nome;
    private $descricao;

    public function __construct($idPerfil, $nome, $descricao = null)
    {
        $this->idPerfil = $idPerfil;
        $this->nome = $nome;
        $this->descricao = $descricao === null ? "" : (string) $descricao;
    }

    public function getIdPerfil(){ return $this->idPerfil; }
    public function getNome(){ return $this->nome; }
    public function getDescricao(){ return $this->descricao; }
}
