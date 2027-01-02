<?php
require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../model/Pagamento.php';

class PagamentoDAO {
    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    public function criar(Pagamento $pagamento) {
        try {
            $sql = "insert into pagamento
                    (idDoacao, provedor, referenciaExterna, idTransacao, metodo, telefone, estado,
                     paymentUrl, codigoFalha, mensagemFalha, criadoEm, actualizadoEm, pagoEm)
                    values (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                (int) $pagamento->getIdDoacao(),
                $pagamento->getProvedor(),
                $pagamento->getReferenciaExterna(),
                $pagamento->getIdTransacao(),
                $pagamento->getMetodo(),
                $pagamento->getTelefone(),
                $pagamento->getEstado(),
                $pagamento->getPaymentUrl(),
                $pagamento->getCodigoFalha(),
                $pagamento->getMensagemFalha(),
                $pagamento->getCriadoEm(),
                $pagamento->getActualizadoEm(),
                $pagamento->getPagoEm(),
            ]);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            error_log("PagamentoDAO::criar: " . $e->getMessage());
            return false;
        }
    }

    public function buscarPorId($id) {
        $stmt = $this->db->prepare("select * from pagamento where idPagamento = ?");
        $stmt->execute([(int) $id]);
        $rs = $stmt->fetch(PDO::FETCH_ASSOC);
        return $rs ? $this->montarPagamento($rs) : null;
    }

    public function buscarPorDoacao($idDoacao) {
        $stmt = $this->db->prepare("select * from pagamento where idDoacao = ? order by idPagamento desc limit 1");
        $stmt->execute([(int) $idDoacao]);
        $rs = $stmt->fetch(PDO::FETCH_ASSOC);
        return $rs ? $this->montarPagamento($rs) : null;
    }

    public function buscarPorIdTransacao($idTransacao) {
        $idTransacao = trim((string) $idTransacao);
        if ($idTransacao === "") {
            return null;
        }
        $stmt = $this->db->prepare("select * from pagamento where idTransacao = ? limit 1");
        $stmt->execute([$idTransacao]);
        $rs = $stmt->fetch(PDO::FETCH_ASSOC);
        return $rs ? $this->montarPagamento($rs) : null;
    }

    public function buscarPorReferenciaExterna($referencia) {
        $referencia = trim((string) $referencia);
        if ($referencia === "") {
            return null;
        }
        $stmt = $this->db->prepare("select * from pagamento where referenciaExterna = ? limit 1");
        $stmt->execute([$referencia]);
        $rs = $stmt->fetch(PDO::FETCH_ASSOC);
        return $rs ? $this->montarPagamento($rs) : null;
    }

    /* Guarda os dados devolvidos pelo provedor (id da transacção, URL, método, telefone). */
    public function registarTransacao($idPagamento, $idTransacao, $paymentUrl = null, $metodo = null, $telefone = null, $provedor = null) {
        $sets = [
            "idTransacao = coalesce(nullif(?, ''), idTransacao)",
            "paymentUrl = coalesce(?, paymentUrl)",
            "metodo = coalesce(?, metodo)",
            "telefone = coalesce(?, telefone)",
            "actualizadoEm = ?",
        ];
        $parametros = [
            trim((string) $idTransacao),
            $paymentUrl === null || $paymentUrl === "" ? null : (string) $paymentUrl,
            $metodo === null || $metodo === "" ? null : (string) $metodo,
            $telefone === null || $telefone === "" ? null : (string) $telefone,
            date("Y-m-d H:i:s"),
        ];
        if ($provedor !== null && $provedor !== "") {
            $sets[] = "provedor = ?";
            $parametros[] = (string) $provedor;
        }
        $parametros[] = (int) $idPagamento;
        $sql = "update pagamento set " . implode(", ", $sets) . " where idPagamento = ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($parametros);
    }

    /* Actualiza dados informativos devolvidos pelo provedor sem mudar de estado. */
    public function actualizarDadosProvedor($idPagamento, array $dados) {
        $sets = [];
        $parametros = [];
        $permitidos = ["idTransacao", "metodo", "telefone", "paymentUrl"];
        foreach ($permitidos as $campo) {
            if (array_key_exists($campo, $dados) && $dados[$campo] !== null && trim((string) $dados[$campo]) !== "") {
                $sets[] = $campo . " = ?";
                $parametros[] = trim((string) $dados[$campo]);
            }
        }
        if (count($sets) === 0) {
            return true;
        }
        $sets[] = "actualizadoEm = ?";
        $parametros[] = date("Y-m-d H:i:s");
        $parametros[] = (int) $idPagamento;
        $sql = "update pagamento set " . implode(", ", $sets) . " where idPagamento = ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($parametros);
    }

    /* Confirma o pagamento e a doação em transacção, creditando a campanha apenas uma vez. */
    public function confirmarPagamento($idPagamento, array $dados = []) {
        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("select * from pagamento where idPagamento = ? for update");
            $stmt->execute([(int) $idPagamento]);
            $pagamento = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$pagamento) {
                $this->db->rollBack();
                return false;
            }
            if ($pagamento["estado"] === "pago") {
                $this->db->commit();
                return true;
            }
            if ($pagamento["estado"] !== "pendente") {
                $this->db->commit();
                return false;
            }

            $stmt = $this->db->prepare("select * from doacao where idDoacao = ? for update");
            $stmt->execute([(int) $pagamento["idDoacao"]]);
            $doacao = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$doacao) {
                $this->db->rollBack();
                return false;
            }
            if ($doacao["estado"] !== "pendente") {
                $this->db->commit();
                return false;
            }

            $stmt = $this->db->prepare("select idCampanha, valorArrecadado from campanha where idCampanha = ? for update");
            $stmt->execute([(int) $doacao["idCampanha"]]);
            $campanha = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$campanha) {
                $this->db->rollBack();
                return false;
            }

            $stmt = $this->db->prepare("update doacao set estado = 'confirmada' where idDoacao = ?");
            $stmt->execute([(int) $doacao["idDoacao"]]);

            $stmt = $this->db->prepare("update campanha set valorArrecadado = valorArrecadado + ? where idCampanha = ?");
            $stmt->execute([(float) $doacao["valor"], (int) $doacao["idCampanha"]]);

            $pagoEm = null;
            if (isset($dados["pagoEm"]) && trim((string) $dados["pagoEm"]) !== "") {
                $pagoEm = trim((string) $dados["pagoEm"]);
            }
            $metodo = isset($dados["metodo"]) && trim((string) $dados["metodo"]) !== "" ? trim((string) $dados["metodo"]) : null;
            $telefone = isset($dados["telefone"]) && trim((string) $dados["telefone"]) !== "" ? trim((string) $dados["telefone"]) : null;
            $idTransacao = isset($dados["idTransacao"]) && trim((string) $dados["idTransacao"]) !== "" ? trim((string) $dados["idTransacao"]) : null;
            $agora = date("Y-m-d H:i:s");

            $sql = "update pagamento
                    set estado = 'pago',
                        idTransacao = coalesce(?, idTransacao),
                        metodo = coalesce(?, metodo),
                        telefone = coalesce(?, telefone),
                        codigoFalha = null,
                        mensagemFalha = null,
                        pagoEm = coalesce(?, pagoEm, ?),
                        actualizadoEm = ?
                    where idPagamento = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$idTransacao, $metodo, $telefone, $pagoEm, $agora, $agora, (int) $idPagamento]);

            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log("PagamentoDAO::confirmarPagamento: " . $e->getMessage());
            return false;
        }
    }

    /* Marca o pagamento como falhado/cancelado e a doação pendente como falhada. Um pagamento pago nunca recua. */
    public function falharPagamento($idPagamento, $estado = "falhado", array $dados = []) {
        $estado = in_array($estado, ["falhado", "cancelado"], true) ? $estado : "falhado";
        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("select * from pagamento where idPagamento = ? for update");
            $stmt->execute([(int) $idPagamento]);
            $pagamento = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$pagamento) {
                $this->db->rollBack();
                return false;
            }
            if ($pagamento["estado"] !== "pendente") {
                $this->db->commit();
                return true;
            }

            $stmt = $this->db->prepare("select * from doacao where idDoacao = ? for update");
            $stmt->execute([(int) $pagamento["idDoacao"]]);
            $doacao = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($doacao && $doacao["estado"] === "pendente") {
                $stmt = $this->db->prepare("update doacao set estado = 'falhada' where idDoacao = ?");
                $stmt->execute([(int) $doacao["idDoacao"]]);
            }

            $codigo = isset($dados["codigoFalha"]) && trim((string) $dados["codigoFalha"]) !== "" ? trim((string) $dados["codigoFalha"]) : null;
            $mensagem = isset($dados["mensagemFalha"]) && trim((string) $dados["mensagemFalha"]) !== "" ? trim((string) $dados["mensagemFalha"]) : null;
            $metodo = isset($dados["metodo"]) && trim((string) $dados["metodo"]) !== "" ? trim((string) $dados["metodo"]) : null;
            $telefone = isset($dados["telefone"]) && trim((string) $dados["telefone"]) !== "" ? trim((string) $dados["telefone"]) : null;
            $idTransacao = isset($dados["idTransacao"]) && trim((string) $dados["idTransacao"]) !== "" ? trim((string) $dados["idTransacao"]) : null;

            $sql = "update pagamento
                    set estado = ?,
                        idTransacao = coalesce(?, idTransacao),
                        metodo = coalesce(?, metodo),
                        telefone = coalesce(?, telefone),
                        codigoFalha = ?,
                        mensagemFalha = ?,
                        actualizadoEm = ?
                    where idPagamento = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$estado, $idTransacao, $metodo, $telefone, $codigo, $mensagem, date("Y-m-d H:i:s"), (int) $idPagamento]);

            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log("PagamentoDAO::falharPagamento: " . $e->getMessage());
            return false;
        }
    }

    private function montarPagamento($rs) {
        return new Pagamento(
            $rs["idPagamento"],
            $rs["idDoacao"],
            $rs["provedor"],
            $rs["referenciaExterna"],
            $rs["idTransacao"],
            $rs["metodo"],
            $rs["telefone"],
            $rs["estado"],
            $rs["paymentUrl"],
            $rs["codigoFalha"],
            $rs["mensagemFalha"],
            $rs["criadoEm"],
            $rs["actualizadoEm"],
            $rs["pagoEm"]
        );
    }
}
