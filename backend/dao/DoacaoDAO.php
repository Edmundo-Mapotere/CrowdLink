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

            /* Repete a verificação com a linha da campanha bloqueada para impedir
               doações concorrentes no instante em que o prazo termina ou a campanha é encerrada. */
            $stmt = $this->db->prepare("select estado, dataLimite from campanha where idCampanha = ? for update");
            $stmt->execute([(int) $doacao->getIdCampanha()]);
            $campanha = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$campanha
                || $campanha['estado'] !== 'aprovada'
                || substr((string) $campanha['dataLimite'], 0, 10) < date('Y-m-d')) {
                $this->db->rollBack();
                return false;
            }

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

            /* Doações online entram como pendentes e só creditam a campanha depois
               de o pagamento ser confirmado pelo provedor. */
            if ($doacao->getEstado() === 'confirmada') {
                $stmt = $this->db->prepare("update campanha set valorArrecadado = valorArrecadado + ? where idCampanha = ?");
                $stmt->execute([(float) $doacao->getValor(), (int) $doacao->getIdCampanha()]);
            }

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

    /* Listagem pública: apenas doações confirmadas (pagamentos pendentes ou falhados não contam). */
    public function porCampanha($idCampanha) {
        $stmt = $this->db->prepare("select * from doacao where idCampanha = ? and estado = 'confirmada' order by data desc, idDoacao desc");
        $stmt->execute([(int) $idCampanha]);
        return $this->listar($stmt);
    }

    /* Histórico do apoiador inclui pagamentos pendentes/falhados para poder acompanhar o estado. */
    public function porApoiador($idApoiador) {
        $stmt = $this->db->prepare("select * from doacao where idApoiador = ? order by data desc, idDoacao desc");
        $stmt->execute([(int) $idApoiador]);
        return $this->listar($stmt);
    }

    public function contarApoiadoresPorCampanha($idCampanha) {
        $sql = "select count(distinct idApoiador) from doacao
                where idCampanha = ? and estado = 'confirmada'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([(int) $idCampanha]);
        return (int) $stmt->fetchColumn();
    }

    public function contarApoiadores() {
        $sql = "select count(distinct idApoiador) from doacao where estado = 'confirmada'";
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
                where c.idCriador = ? and d.estado = 'confirmada'";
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

    /* Marca como falhada uma doação pendente que não chegou a gerar pagamento. */
    public function marcarFalhada($idDoacao) {
        $stmt = $this->db->prepare("update doacao set estado = 'falhada' where idDoacao = ? and estado = 'pendente'");
        return $stmt->execute([(int) $idDoacao]);
    }

    /* Só aceita doações se a campanha estiver aprovada e o prazo não tiver terminado. */
    public function aceitaDoacoes($idCampanha) {
        $stmt = $this->db->prepare("select estado, dataLimite from campanha where idCampanha = ?");
        $stmt->execute([(int) $idCampanha]);
        $rs = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$rs) {
            return false;
        }
        return $rs['estado'] === 'aprovada'
            && substr((string) $rs['dataLimite'], 0, 10) >= date('Y-m-d');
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
