<?php
require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../model/Validacao.php';

class ValidacaoDAO {
    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    // UPDATE: regista a aprovação e publica a campanha na mesma transacção
    public function aprovar($idAdministrador, $idCampanha) {
        try {
            $this->db->beginTransaction();

            $sql = "insert into validacao (idAdministrador, idCampanha, data, decisao, motivoRejeicao)
                    values (?, ?, now(), 'aprovada', null)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([(int) $idAdministrador, (int) $idCampanha]);

            $stmt = $this->db->prepare("update campanha set estado = 'aprovada' where idCampanha = ?");
            $stmt->execute([(int) $idCampanha]);

            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            $this->db->rollBack();
            return false;
        }
    }

    // UPDATE: regista a rejeição (com motivo) e marca a campanha como rejeitada
    public function rejeitar($idAdministrador, $idCampanha, $motivo) {
        try {
            $this->db->beginTransaction();

            $sql = "insert into validacao (idAdministrador, idCampanha, data, decisao, motivoRejeicao)
                    values (?, ?, now(), 'rejeitada', ?)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([(int) $idAdministrador, (int) $idCampanha, $motivo]);

            $stmt = $this->db->prepare("update campanha set estado = 'rejeitada' where idCampanha = ?");
            $stmt->execute([(int) $idCampanha]);

            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            $this->db->rollBack();
            return false;
        }
    }

    // UPDATE: suspende uma campanha já publicada (aprovada ou encerrada) e regista o motivo
    public function suspender($idAdministrador, $idCampanha, $motivo) {
        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("select estado from campanha where idCampanha = ? for update");
            $stmt->execute([(int) $idCampanha]);
            $estado = $stmt->fetchColumn();
            if ($estado !== "aprovada" && $estado !== "encerrada") {
                $this->db->rollBack();
                return false;
            }

            $sql = "insert into validacao (idAdministrador, idCampanha, data, decisao, motivoRejeicao)
                    values (?, ?, now(), 'suspensa', ?)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([(int) $idAdministrador, (int) $idCampanha, $motivo]);

            $stmt = $this->db->prepare("update campanha set estado = 'suspensa' where idCampanha = ?");
            $stmt->execute([(int) $idCampanha]);

            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return false;
        }
    }

    // READ
    public function porCampanha($idCampanha) {
        $sql = "select * from validacao where idCampanha = ? order by data desc";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([(int) $idCampanha]);
        return $this->listar($stmt);
    }

    public function getAll() {
        $stmt = $this->db->query("select * from validacao order by data desc");
        return $this->listar($stmt);
    }

    private function listar($stmt) {
        $validacoes = [];
        while ($rs = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $validacoes[] = new Validacao(
                $rs['idValidacao'],
                $rs['idAdministrador'],
                $rs['idCampanha'],
                $rs['data'],
                $rs['decisao'],
                $rs['motivoRejeicao']
            );
        }
        return $validacoes;
    }
}
