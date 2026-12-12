<?php
class Validacao {
    private $idValidacao;
    private $idAdministrador;
    private $idCampanha;
    private $data;
    private $decisao;
    private $motivoRejeicao;

    public function __construct($idValidacao, $idAdministrador, $idCampanha, $data, $decisao, $motivoRejeicao)
    {
        $this->idValidacao = $idValidacao;
        $this->idAdministrador = $idAdministrador;
        $this->idCampanha = $idCampanha;
        $this->data = $data;
        $this->decisao = $decisao;
        $this->motivoRejeicao = $motivoRejeicao;
    }

    public function getIdValidacao(){ return $this->idValidacao; }
    public function getIdAdministrador(){ return $this->idAdministrador; }
    public function getIdCampanha(){ return $this->idCampanha; }
    public function getData(){ return $this->data; }
    public function getDecisao(){ return $this->decisao; }
    public function getMotivoRejeicao(){ return $this->motivoRejeicao; }
}
