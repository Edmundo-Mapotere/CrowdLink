<?php
class MetodoApiController {
    public function listar() {
        return array_map("metodoPagamentoApi", (new MetodoPagamentoDAO())->getAll());
    }
}
