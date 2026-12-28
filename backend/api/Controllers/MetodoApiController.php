<?php
class MetodoApiController {
    public function listar() {
        return array_map(function ($metodo) {
            return [
                "id" => (int) $metodo->getIdMetodoPagamento(),
                "nome" => $metodo->getNome(),
            ];
        }, (new MetodoPagamentoDAO())->getAll());
    }
}
