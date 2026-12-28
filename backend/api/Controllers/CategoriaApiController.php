<?php
class CategoriaApiController {
    public function listar() {
        return array_map(function ($categoria) {
            return [
                "id" => (int) $categoria->getIdCategoria(),
                "nome" => $categoria->getNome(),
                "documentos" => documentosCategoriaApi($categoria->getNome()),
                "palavrasChave" => palavrasCategoriaApi($categoria->getNome()),
            ];
        }, (new CategoriaService())->listar());
    }
}
