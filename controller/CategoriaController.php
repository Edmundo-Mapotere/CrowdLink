<?php
require_once __DIR__ . '/../dao/CategoriaDAO.php';
require_once __DIR__ . '/../model/Categoria.php';
require_once __DIR__ . '/ValidarDados.php';

class CategoriaController {
    use ValidarDados;

    private $dao;

    public function __construct() {
        $this->dao = new CategoriaDAO();
    }

    // READ
    public function listar() {
        return $this->dao->getAll();
    }

    public function buscarPorId($id) {
        return $this->dao->buscarPorId((int) $id);
    }

    // CREATE (administrador)
    public function criar($nome) {
        if ($this->texto($nome, 100)) {
            $categoria = new Categoria(null, trim($nome));
            return $this->dao->criar($categoria);
        }
        return false;
    }
}
