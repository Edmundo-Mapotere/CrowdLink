<?php
require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../model/Doacao.php';

class DoacaoDAO {
    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    // CREATE: grava a doação e actualiza o valor arrecadado na mesma transacção
    public function registar(Doacao $doacao) {
        try {
            $this->db->beginTransaction();

            $sql = "insert into doacao (idApoiador, idCampanha, idMetodoPagamento, valor, data, anonima, estado)
                    values (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                (int) $doacao->getIdApoiador(),
                (int) $doacao->getIdCampanha(),
                (int) $doacao->getIdMetodoPagamento(),
                (float) $doacao->getValor(),
                $doacao->getData(),
                (int) $doacao->getAnonima(),
                $doacao->getEstado()
            ]);
            $id = $this->db->lastInsertId();

            $stmt = $this->db->prepare("update campanha set valorArrecadado = valorArrecadado + ? where idCampanha = ?");
            $stmt->execute([(float) $doacao->getValor(), (int) $doacao->getIdCampanha()]);

            $this->db->commit();
            return (int) $id;
        } catch (PDOException $e) {
            $this->db->rollBack();
            return false;
        }
    }

    // READ
    public function buscarPorId($id) {
        $stmt = $this->db->prepare("select * from doacao where idDoacao = ?");
        $stmt->execute([(int) $id]);
        $rs = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$rs) {
            return null;
        }
        return $this->montarDoacao($rs);
    }

    public function porCampanha($idCampanha) {
        $stmt = $this->db->prepare("select * from doacao where idCampanha = ? order by data desc");
        $stmt->execute([(int) $idCampanha]);
        return $this->listar($stmt);
    }

    public function porApoiador($idApoiador) {
        $stmt = $this->db->prepare("select * from doacao where idApoiador = ? order by data desc");
        $stmt->execute([(int) $idApoiador]);
        return $this->listar($stmt);
    }

    public function totalPorCampanha($idCampanha) {
        $sql = "select coalesce(sum(valor), 0) from doacao
                where idCampanha = ? and estado <> 'reembolsada'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([(int) $idCampanha]);
        return (float) $stmt->fetchColumn();
    }

    public function contarApoiadoresPorCampanha($idCampanha) {
        $sql = "select count(distinct idApoiador) from doacao
                where idCampanha = ? and estado <> 'reembolsada'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([(int) $idCampanha]);
        return (int) $stmt->fetchColumn();
    }

    public function contarApoiadores() {
        $sql = "select count(distinct idApoiador) from doacao where estado <> 'reembolsada'";
        return (int) $this->db->query($sql)->fetchColumn();
    }

    public function totalGeral() {
        $sql = "select coalesce(sum(valor), 0) from doacao where estado = 'confirmada'";
        return (float) $this->db->query($sql)->fetchColumn();
    }

    public function contarGeral() {
        $sql = "select count(*) from doacao where estado = 'confirmada'";
        return (int) $this->db->query($sql)->fetchColumn();
    }

    public function totalPorCriador($idCriador) {
        $sql = "select coalesce(sum(d.valor), 0) from doacao d
                inner join campanha c on c.idCampanha = d.idCampanha
                where c.idCriador = ? and d.estado = 'confirmada'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([(int) $idCriador]);
        return (float) $stmt->fetchColumn();
    }

    public function contarApoiadoresPorCriador($idCriador) {
        $sql = "select count(distinct d.idApoiador) from doacao d
                inner join campanha c on c.idCampanha = d.idCampanha
                where c.idCriador = ? and d.estado <> 'reembolsada'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([(int) $idCriador]);
        return (int) $stmt->fetchColumn();
    }

    public function totalGeralDesde($desde = null) {
        if ($desde === null) {
            return $this->totalGeral();
        }
        $stmt = $this->db->prepare("select coalesce(sum(valor), 0) from doacao where estado = 'confirmada' and data >= ?");
        $stmt->execute([$desde . " 00:00:00"]);
        return (float) $stmt->fetchColumn();
    }

    public function contarGeralDesde($desde = null) {
        if ($desde === null) {
            return $this->contarGeral();
        }
        $stmt = $this->db->prepare("select count(*) from doacao where estado = 'confirmada' and data >= ?");
        $stmt->execute([$desde . " 00:00:00"]);
        return (int) $stmt->fetchColumn();
    }

    public function porMesDesde($desde = null, $limite = 12) {
        $limite = (int) $limite;
        $sql = "select date_format(data, '%Y-%m') as mes, coalesce(sum(valor), 0) as valor
                from doacao where estado = 'confirmada'";
        $parametros = [];
        if ($desde !== null) {
            $sql .= " and data >= ?";
            $parametros[] = $desde . " 00:00:00";
        }
        $sql .= " group by date_format(data, '%Y-%m') order by mes desc limit " . $limite;
        $stmt = $this->db->prepare($sql);
        $stmt->execute($parametros);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function porMes($limite = 6) {
        $limite = (int) $limite;
        $sql = "select date_format(data, '%Y-%m') as mes, coalesce(sum(valor), 0) as valor
                from doacao
                where estado = 'confirmada'
                group by date_format(data, '%Y-%m')
                order by mes desc
                limit " . $limite;
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function campanhaEncerrada($idCampanha) {
        $stmt = $this->db->prepare("select estado from campanha where idCampanha = ?");
        $stmt->execute([(int) $idCampanha]);
        $estado = $stmt->fetchColumn();

        if ($estado === false) {
            return false;
        }
        return $estado == 'encerrada';
    }

    // UPDATE: devolve a doação e retira o valor ao arrecadado
    public function reembolsar($id) {
        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("select idCampanha, valor, estado from doacao where idDoacao = ? for update");
            $stmt->execute([(int) $id]);
            $rs = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$rs || $rs['estado'] != 'confirmada') {
                $this->db->rollBack();
                return false;
            }

            $stmt = $this->db->prepare("update doacao set estado = 'reembolsada' where idDoacao = ?");
            $stmt->execute([(int) $id]);

            $sql = "update campanha set valorArrecadado = greatest(0, valorArrecadado - ?) where idCampanha = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([(float) $rs['valor'], (int) $rs['idCampanha']]);

            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            $this->db->rollBack();
            return false;
        }
    }

    private function listar($stmt) {
        $doacoes = [];
        while ($rs = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $doacoes[] = $this->montarDoacao($rs);
        }
        return $doacoes;
    }

    private function montarDoacao($rs) {
        return new Doacao(
            $rs['idDoacao'],
            $rs['idApoiador'],
            $rs['idCampanha'],
            $rs['idMetodoPagamento'],
            (float) $rs['valor'],
            $rs['data'],
            (bool) $rs['anonima'],
            $rs['estado']
        );
    }
}
