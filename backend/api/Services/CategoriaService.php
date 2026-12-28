<?php
require_once dirname(__DIR__, 2) . '/dao/CategoriaDAO.php';
require_once dirname(__DIR__, 2) . '/model/Categoria.php';
require_once __DIR__ . '/../helpers/ValidarDados.php';

class CategoriaService {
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
}
