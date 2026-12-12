<?php
require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../model/MetodoPagamento.php';

class MetodoPagamentoDAO {
    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    public function getAll() {
        $stmt = $this->db->query("select * from metodo_pagamento where activo = 1 order by idMetodoPagamento");
        $metodos = [];
        while ($rs = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $metodos[] = new MetodoPagamento($rs['idMetodoPagamento'], $rs['nome'], (bool) $rs['activo']);
        }
        return $metodos;
    }

    public function buscarPorId($id) {
        $stmt = $this->db->prepare("select * from metodo_pagamento where idMetodoPagamento = ?");
        $stmt->execute([(int) $id]);
        $rs = $stmt->fetch(PDO::FETCH_ASSOC);
        return $rs ? new MetodoPagamento($rs['idMetodoPagamento'], $rs['nome'], (bool) $rs['activo']) : null;
    }
}
