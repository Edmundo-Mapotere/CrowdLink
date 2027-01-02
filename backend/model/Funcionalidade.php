<?php
class Funcionalidade {
    private $idFuncionalidade;
    private $nome;
    private $descricao;

    public function __construct($idFuncionalidade, $nome, $descricao = null)
    {
        $this->idFuncionalidade = $idFuncionalidade;
        $this->nome = $nome;
        $this->descricao = $descricao === null ? "" : (string) $descricao;
    }

    public function getIdFuncionalidade(){ return $this->idFuncionalidade; }
    public function getNome(){ return $this->nome; }
    public function getDescricao(){ return $this->descricao; }
}
