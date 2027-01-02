<?php
class Pagamento {
    private $idPagamento;
    private $idDoacao;
    private $provedor;
    private $referenciaExterna;
    private $idTransacao;
    private $metodo;
    private $telefone;
    private $estado;
    private $paymentUrl;
    private $codigoFalha;
    private $mensagemFalha;
    private $criadoEm;
    private $actualizadoEm;
    private $pagoEm;

    public function __construct(
        $idPagamento,
        $idDoacao,
        $provedor,
        $referenciaExterna,
        $idTransacao,
        $metodo,
        $telefone,
        $estado,
        $paymentUrl,
        $codigoFalha,
        $mensagemFalha,
        $criadoEm,
        $actualizadoEm,
        $pagoEm
    ) {
        $this->idPagamento = $idPagamento;
        $this->idDoacao = $idDoacao;
        $this->provedor = $provedor;
        $this->referenciaExterna = $referenciaExterna;
        $this->idTransacao = $idTransacao;
        $this->metodo = $metodo;
        $this->telefone = $telefone;
        $this->estado = $estado;
        $this->paymentUrl = $paymentUrl;
        $this->codigoFalha = $codigoFalha;
        $this->mensagemFalha = $mensagemFalha;
        $this->criadoEm = $criadoEm;
        $this->actualizadoEm = $actualizadoEm;
        $this->pagoEm = $pagoEm;
    }

    public function getIdPagamento(){ return $this->idPagamento; }
    public function getIdDoacao(){ return $this->idDoacao; }
    public function getProvedor(){ return $this->provedor; }
    public function getReferenciaExterna(){ return $this->referenciaExterna; }
    public function getIdTransacao(){ return $this->idTransacao; }
    public function getMetodo(){ return $this->metodo; }
    public function getTelefone(){ return $this->telefone; }
    public function getEstado(){ return $this->estado; }
    public function getPaymentUrl(){ return $this->paymentUrl; }
    public function getCodigoFalha(){ return $this->codigoFalha; }
    public function getMensagemFalha(){ return $this->mensagemFalha; }
    public function getCriadoEm(){ return $this->criadoEm; }
    public function getActualizadoEm(){ return $this->actualizadoEm; }
    public function getPagoEm(){ return $this->pagoEm; }
}
