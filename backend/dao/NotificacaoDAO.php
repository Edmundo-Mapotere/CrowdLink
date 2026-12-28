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

    // CREATE: aviso a todos os administradores (campanhas por validar)
    public function enviarParaAdministradores($tipo, $mensagem, $data) {
        try {
            $sql = "insert into notificacao (idUtilizador, tipo, mensagem, data, lida)
                    select idAdministrador, ?, ?, ?, 0 from administrador";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$tipo, $mensagem, $data]);
            return $stmt->rowCount();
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

    // UPDATE: só marca se a notificação pertencer ao utilizador indicado
    public function marcarComoLida($id, $idUtilizador) {
        $stmt = $this->db->prepare("update notificacao set lida = 1 where idNotificacao = ? and idUtilizador = ?");
        return $stmt->execute([(int) $id, (int) $idUtilizador]);
    }

    public function marcarTodasComoLidas($idUtilizador) {
        $stmt = $this->db->prepare("update notificacao set lida = 1 where idUtilizador = ? and lida = 0");
        return $stmt->execute([(int) $idUtilizador]);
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
