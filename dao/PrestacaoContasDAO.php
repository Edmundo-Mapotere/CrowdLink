<?php
require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../model/PrestacaoContas.php';

class PrestacaoContasDAO {
    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    // CREATE: devolve o id do registo criado ou false
    public function registar(PrestacaoContas $prestacao) {
        try {
            $sql = "insert into prestacao_contas (idCampanha, descricao, valorUtilizado, data)
                    values (?, ?, ?, ?)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                (int) $prestacao->getIdCampanha(),
                $prestacao->getDescricao(),
                (float) $prestacao->getValorUtilizado(),
                $prestacao->getData()
            ]);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            return false;
        }
    }

    // READ
    public function buscarPorId($id) {
        $stmt = $this->db->prepare("select * from prestacao_contas where idPrestacaoContas = ?");
        $stmt->execute([(int) $id]);
        $rs = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$rs) {
            return null;
        }
        return $this->montarPrestacao($rs);
    }

    public function porCampanha($idCampanha) {
        $sql = "select * from prestacao_contas where idCampanha = ? order by data desc";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([(int) $idCampanha]);

        $prestacoes = [];
        while ($rs = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $prestacoes[] = $this->montarPrestacao($rs);
        }
        return $prestacoes;
    }

    public function totalUtilizado($idCampanha) {
        $sql = "select coalesce(sum(valorUtilizado), 0) from prestacao_contas where idCampanha = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([(int) $idCampanha]);
        return (float) $stmt->fetchColumn();
    }

    public function apagar($id) {
        $stmt = $this->db->prepare("delete from prestacao_contas where idPrestacaoContas = ?");
        return $stmt->execute([(int) $id]);
    }

    private function montarPrestacao($rs) {
        return new PrestacaoContas(
            $rs['idPrestacaoContas'],
            $rs['idCampanha'],
            $rs['descricao'],
            (float) $rs['valorUtilizado'],
            $rs['data']
        );
    }
}
