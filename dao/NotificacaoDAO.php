<?php
require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../model/Notificacao.php';

class NotificacaoDAO {
    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    // CREATE: devolve o id da notificação criada ou false
    public function enviar(Notificacao $notificacao) {
        try {
            $sql = "insert into notificacao (idUtilizador, tipo, mensagem, data, lida)
                    values (?, ?, ?, ?, ?)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                (int) $notificacao->getIdUtilizador(),
                $notificacao->getTipo(),
                $notificacao->getMensagem(),
                $notificacao->getData(),
                (int) $notificacao->getLida()
            ]);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            return false;
        }
    }

    // READ
    public function porUtilizador($idUtilizador) {
        $sql = "select * from notificacao where idUtilizador = ? order by data desc";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([(int) $idUtilizador]);
        return $this->listar($stmt);
    }

    public function naoLidas($idUtilizador) {
        $sql = "select * from notificacao where idUtilizador = ? and lida = 0 order by data desc";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([(int) $idUtilizador]);
        return $this->listar($stmt);
    }

    // UPDATE
    public function marcarComoLida($id) {
        $stmt = $this->db->prepare("update notificacao set lida = 1 where idNotificacao = ?");
        return $stmt->execute([(int) $id]);
    }

    private function listar($stmt) {
        $notificacoes = [];
        while ($rs = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $notificacoes[] = new Notificacao(
                $rs['idNotificacao'],
                $rs['idUtilizador'],
                $rs['tipo'],
                $rs['mensagem'],
                $rs['data'],
                (bool) $rs['lida']
            );
        }
        return $notificacoes;
    }
}
