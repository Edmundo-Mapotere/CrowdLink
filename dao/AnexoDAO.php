<?php
require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../model/Anexo.php';

class AnexoDAO {
    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    public function criar(Anexo $anexo) {
        try {
            $sql = "insert into anexo (idCampanha, idPrestacaoContas, tipo, nomeFicheiro, caminho, dataUpload)
                    values (?, ?, ?, ?, ?, ?)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                (int) $anexo->getIdCampanha(),
                $anexo->getIdPrestacaoContas() === null ? null : (int) $anexo->getIdPrestacaoContas(),
                $anexo->getTipo(),
                $anexo->getNomeFicheiro(),
                $anexo->getCaminho(),
                $anexo->getDataUpload()
            ]);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            return false;
        }
    }

    public function buscarPorId($id) {
        $stmt = $this->db->prepare("select * from anexo where idAnexo = ?");
        $stmt->execute([(int) $id]);
        $rs = $stmt->fetch(PDO::FETCH_ASSOC);
        return $rs ? $this->montarAnexo($rs) : null;
    }

    public function porCampanha($idCampanha) {
        $stmt = $this->db->prepare("select * from anexo where idCampanha = ? order by dataUpload desc");
        $stmt->execute([(int) $idCampanha]);
        return $this->listar($stmt);
    }

    public function porPrestacao($idPrestacao) {
        $stmt = $this->db->prepare("select * from anexo where idPrestacaoContas = ? order by dataUpload desc");
        $stmt->execute([(int) $idPrestacao]);
        return $this->listar($stmt);
    }

    public function apagar($id) {
        $stmt = $this->db->prepare("delete from anexo where idAnexo = ?");
        return $stmt->execute([(int) $id]);
    }

    private function listar($stmt) {
        $anexos = [];
        while ($rs = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $anexos[] = $this->montarAnexo($rs);
        }
        return $anexos;
    }

    private function montarAnexo($rs) {
        return new Anexo(
            $rs['idAnexo'],
            $rs['idCampanha'],
            $rs['idPrestacaoContas'],
            $rs['tipo'],
            $rs['nomeFicheiro'],
            $rs['caminho'],
            $rs['dataUpload']
        );
    }
}
