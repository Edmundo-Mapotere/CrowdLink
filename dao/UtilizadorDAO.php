<?php
require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../model/Utilizador.php';
require_once __DIR__ . '/../model/Administrador.php';
require_once __DIR__ . '/../model/Criador.php';
require_once __DIR__ . '/../model/Apoiador.php';

class UtilizadorDAO {
    private $db;

    // consulta base: traz também o papel (administrador, criador ou apoiador)
    private $sqlBase = "select u.idUtilizador, u.nome, u.email, u.password, u.estado, u.dataRegisto,
                               a.idAdministrador, c.idCriador
                        from utilizador u
                        left join administrador a on a.idAdministrador = u.idUtilizador
                        left join criador c on c.idCriador = u.idUtilizador";

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    public function existeEmail($email) {
        $stmt = $this->db->prepare("select count(*) from utilizador where email = ?");
        $stmt->execute([$email]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function existeEmailOutro($email, $ignorarId) {
        $stmt = $this->db->prepare("select count(*) from utilizador where email = ? and idUtilizador <> ?");
        $stmt->execute([$email, (int) $ignorarId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    // CREATE: grava o utilizador e o seu papel (criador ou apoiador) na mesma transacção
    public function registar(Utilizador $utilizador, $tipo) {
        try {
            $this->db->beginTransaction();

            $sql = "insert into utilizador (nome, email, password, estado, dataRegisto)
                    values (?, ?, ?, 'activo', curdate())";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$utilizador->getNome(), $utilizador->getEmail(), $utilizador->getPassword()]);
            $id = $this->db->lastInsertId();

            if ($tipo == 'criador') {
                $stmt = $this->db->prepare("insert into criador (idCriador) values (?)");
            } else {
                $stmt = $this->db->prepare("insert into apoiador (idApoiador) values (?)");
            }
            $stmt->execute([$id]);

            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            $this->db->rollBack();
            // dois pedidos em simultâneo com o mesmo email
            if (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1062) {
                throw new Exception("Este email já está registado.");
            }
            return false;
        }
    }

    // READ
    public function buscarPorEmail($email) {
        $stmt = $this->db->prepare($this->sqlBase . " where u.email = ?");
        $stmt->execute([$email]);
        $rs = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$rs) {
            return null;
        }
        return $this->montarUtilizador($rs);
    }

    public function buscarPorId($id) {
        $stmt = $this->db->prepare($this->sqlBase . " where u.idUtilizador = ?");
        $stmt->execute([(int) $id]);
        $rs = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$rs) {
            return null;
        }
        return $this->montarUtilizador($rs);
    }

    public function getAll($pesquisa = null) {
        $sql = $this->sqlBase;
        $parametros = [];

        if ($pesquisa !== null && strlen($pesquisa) > 0) {
            $sql .= " where u.nome like ? or u.email like ?";
            $busca = "%" . $pesquisa . "%";
            $parametros = [$busca, $busca];
        }
        $sql .= " order by u.nome";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($parametros);

        $utilizadores = [];
        while ($rs = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $utilizadores[] = $this->montarUtilizador($rs);
        }
        return $utilizadores;
    }

    // UPDATE
    public function atualizarPerfil($id, $nome, $email) {
        $stmt = $this->db->prepare("update utilizador set nome = ?, email = ? where idUtilizador = ?");
        return $stmt->execute([$nome, $email, (int) $id]);
    }

    public function atualizarPassword($id, $hash) {
        $stmt = $this->db->prepare("update utilizador set password = ? where idUtilizador = ?");
        return $stmt->execute([$hash, (int) $id]);
    }

    public function mudarEstado($id, $estado) {
        $stmt = $this->db->prepare("update utilizador set estado = ? where idUtilizador = ?");
        return $stmt->execute([$estado, (int) $id]);
    }

    // DELETE
    public function temRegistos($id) {
        $sql = "select (select count(*) from campanha where idCriador = ?)
                     + (select count(*) from doacao where idApoiador = ?)
                     + (select count(*) from comentario where idApoiador = ?)
                     + (select count(*) from validacao where idAdministrador = ?) as total";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id, $id, $id, $id]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function delete($id) {
        try {
            $this->db->beginTransaction();

            $this->db->prepare("delete from notificacao where idUtilizador = ?")->execute([$id]);
            $this->db->prepare("delete from administrador where idAdministrador = ?")->execute([$id]);
            $this->db->prepare("delete from criador where idCriador = ?")->execute([$id]);
            $this->db->prepare("delete from apoiador where idApoiador = ?")->execute([$id]);
            $this->db->prepare("delete from utilizador where idUtilizador = ?")->execute([$id]);

            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            $this->db->rollBack();
            return false;
        }
    }

    private function montarUtilizador($rs) {
        $id = $rs['idUtilizador'];

        if ($rs['idAdministrador'] != null) {
            return new Administrador($id, $id, $rs['nome'], $rs['email'], $rs['password'], $rs['estado'], $rs['dataRegisto']);
        }
        if ($rs['idCriador'] != null) {
            return new Criador($id, $id, $rs['nome'], $rs['email'], $rs['password'], $rs['estado'], $rs['dataRegisto']);
        }
        return new Apoiador($id, $id, $rs['nome'], $rs['email'], $rs['password'], $rs['estado'], $rs['dataRegisto']);
    }
}
