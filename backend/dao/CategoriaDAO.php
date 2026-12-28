<?php
require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../model/Categoria.php';

class CategoriaDAO {
    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    // CREATE: devolve o id da categoria criada ou false
    // READ
    public function buscarPorId($id) {
        $stmt = $this->db->prepare("select * from categoria where idCategoria = ?");
        $stmt->execute([(int) $id]);
        $rs = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$rs) {
            return null;
        }
        return new Categoria($rs['idCategoria'], $rs['nome']);
    }

    public function getAll() {
        $stmt = $this->db->query("select * from categoria order by nome");

        $categorias = [];
        while ($rs = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $categorias[] = new Categoria($rs['idCategoria'], $rs['nome']);
        }
        return $categorias;
    }
}
