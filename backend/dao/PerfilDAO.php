<?php
require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../model/Perfil.php';
require_once __DIR__ . '/../model/Funcionalidade.php';

class PerfilDAO {
    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    private function perfilDeLinha($rs) {
        return new Perfil($rs['idPerfil'], $rs['nome'], $rs['descricao']);
    }

    private function funcionalidadeDeLinha($rs) {
        return new Funcionalidade($rs['idFuncionalidade'], $rs['nome'], $rs['descricao']);
    }

    /* ---------- Perfis ---------- */

    public function getAll() {
        $stmt = $this->db->query("select * from perfil order by idPerfil");
        $perfis = [];
        while ($rs = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $perfis[] = $this->perfilDeLinha($rs);
        }
        return $perfis;
    }

    public function buscarPorId($id) {
        $stmt = $this->db->prepare("select * from perfil where idPerfil = ?");
        $stmt->execute([(int) $id]);
        $rs = $stmt->fetch(PDO::FETCH_ASSOC);
        return $rs ? $this->perfilDeLinha($rs) : null;
    }

    public function buscarPorNome($nome) {
        $stmt = $this->db->prepare("select * from perfil where nome = ?");
        $stmt->execute([$nome]);
        $rs = $stmt->fetch(PDO::FETCH_ASSOC);
        return $rs ? $this->perfilDeLinha($rs) : null;
    }

    public function criar($nome, $descricao) {
        $stmt = $this->db->prepare("insert into perfil (nome, descricao) values (?, ?)");
        if (!$stmt->execute([$nome, $descricao])) {
            return false;
        }
        return (int) $this->db->lastInsertId();
    }

    /* ---------- Funcionalidades ---------- */

    public function getFuncionalidades() {
        $stmt = $this->db->query("select * from funcionalidade order by nome");
        $funcionalidades = [];
        while ($rs = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $funcionalidades[] = $this->funcionalidadeDeLinha($rs);
        }
        return $funcionalidades;
    }

    public function buscarFuncionalidadePorId($id) {
        $stmt = $this->db->prepare("select * from funcionalidade where idFuncionalidade = ?");
        $stmt->execute([(int) $id]);
        $rs = $stmt->fetch(PDO::FETCH_ASSOC);
        return $rs ? $this->funcionalidadeDeLinha($rs) : null;
    }

    public function buscarFuncionalidadePorNome($nome) {
        $stmt = $this->db->prepare("select * from funcionalidade where nome = ?");
        $stmt->execute([$nome]);
        $rs = $stmt->fetch(PDO::FETCH_ASSOC);
        return $rs ? $this->funcionalidadeDeLinha($rs) : null;
    }

    public function criarFuncionalidade($nome, $descricao) {
        $stmt = $this->db->prepare("insert into funcionalidade (nome, descricao) values (?, ?)");
        if (!$stmt->execute([$nome, $descricao])) {
            return false;
        }
        return (int) $this->db->lastInsertId();
    }

    /* ---------- Associação perfil <-> funcionalidade ---------- */

    public function funcionalidadesPorPerfil($idPerfil) {
        $stmt = $this->db->prepare(
            "select f.* from funcionalidade f
             inner join perfil_funcionalidade pf on pf.idFuncionalidade = f.idFuncionalidade
             where pf.idPerfil = ?
             order by f.nome"
        );
        $stmt->execute([(int) $idPerfil]);
        $funcionalidades = [];
        while ($rs = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $funcionalidades[] = $this->funcionalidadeDeLinha($rs);
        }
        return $funcionalidades;
    }

    public function existeAssociacao($idPerfil, $idFuncionalidade) {
        $stmt = $this->db->prepare("select 1 from perfil_funcionalidade where idPerfil = ? and idFuncionalidade = ?");
        $stmt->execute([(int) $idPerfil, (int) $idFuncionalidade]);
        return (bool) $stmt->fetchColumn();
    }

    public function associar($idPerfil, $idFuncionalidade) {
        $stmt = $this->db->prepare("insert into perfil_funcionalidade (idPerfil, idFuncionalidade) values (?, ?)");
        return $stmt->execute([(int) $idPerfil, (int) $idFuncionalidade]);
    }

    public function dissociar($idPerfil, $idFuncionalidade) {
        $stmt = $this->db->prepare("delete from perfil_funcionalidade where idPerfil = ? and idFuncionalidade = ?");
        $stmt->execute([(int) $idPerfil, (int) $idFuncionalidade]);
        return $stmt->rowCount() > 0;
    }
}
