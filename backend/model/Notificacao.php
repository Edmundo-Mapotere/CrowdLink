<?php
class Notificacao {
    private $idNotificacao;
    private $idUtilizador;
    private $tipo;
    private $mensagem;
    private $data;
    private $lida;

    public function __construct($idNotificacao, $idUtilizador, $tipo, $mensagem, $data, $lida)
    {
        $this->idNotificacao = $idNotificacao;
        $this->idUtilizador = $idUtilizador;
        $this->tipo = $tipo;
        $this->mensagem = $mensagem;
        $this->data = $data;
        $this->lida = $lida;
    }

    public function getIdNotificacao(){ return $this->idNotificacao; }
    public function getIdUtilizador(){ return $this->idUtilizador; }
    public function getTipo(){ return $this->tipo; }
    public function getMensagem(){ return $this->mensagem; }
    public function getData(){ return $this->data; }
    public function getLida(){ return $this->lida; }
}
