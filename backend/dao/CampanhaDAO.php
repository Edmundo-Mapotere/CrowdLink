<?php
require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../model/Campanha.php';

class CampanhaDAO {
    private $db;

    /* Guarda a última mensagem de erro da base de dados (útil para diagnóstico). */
    public $ultimoErro = null;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    // CREATE: devolve o id da campanha criada ou false
    public function criar(Campanha $campanha) {
        try {
            $sql = "insert into campanha (idCriador, titulo, descricao, metaFinanceira, valorArrecadado, dataInicio, dataLimite, estado, provincia)
                    values (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                (int) $campanha->getIdCriador(),
                $campanha->getTitulo(),
                $campanha->getDescricao(),
                (float) $campanha->getMetaFinanceira(),
                (float) $campanha->getValorArrecadado(),
                $campanha->getDataInicio(),
                $campanha->getDataLimite(),
                $campanha->getEstado(),
                $campanha->getProvincia()
            ]);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            $this->ultimoErro = $e->getMessage();
            return false;
        }
    }

    // CREATE com categoria (campanha + campanha_categoria na mesma transacção)
    public function criarComCategoria(Campanha $campanha, $idCategoria) {
        try {
            $this->db->beginTransaction();

            $sql = "insert into campanha (idCriador, titulo, descricao, metaFinanceira, valorArrecadado, dataInicio, dataLimite, estado, provincia)
                    values (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                (int) $campanha->getIdCriador(),
                $campanha->getTitulo(),
                $campanha->getDescricao(),
                (float) $campanha->getMetaFinanceira(),
                (float) $campanha->getValorArrecadado(),
                $campanha->getDataInicio(),
                $campanha->getDataLimite(),
                $campanha->getEstado(),
                $campanha->getProvincia()
            ]);
            $id = (int) $this->db->lastInsertId();

            $stmt = $this->db->prepare("insert into campanha_categoria (idCampanha, idCategoria) values (?, ?)");
            $stmt->execute([$id, (int) $idCategoria]);

            $this->db->commit();
            return $id;
        } catch (PDOException $e) {
            $this->ultimoErro = $e->getMessage();
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return false;
        }
    }

    // READ
    public function buscarPorId($id) {
        $stmt = $this->db->prepare("select * from campanha where idCampanha = ?");
        $stmt->execute([(int) $id]);
        $rs = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$rs) {
            return null;
        }
        return $this->montarCampanha($rs);
    }

    public function getAll($pesquisa = null) {
        $sql = "select * from campanha";
        $parametros = [];

        if ($pesquisa !== null && strlen($pesquisa) > 0) {
            $sql .= " where titulo like ? or descricao like ?";
            $busca = "%" . $pesquisa . "%";
            $parametros = [$busca, $busca];
        }
        $sql .= " order by dataInicio desc";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($parametros);

        $campanhas = [];
        while ($rs = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $campanhas[] = $this->montarCampanha($rs);
        }
        return $campanhas;
    }

    public function porEstado($estado) {
        $stmt = $this->db->prepare("select * from campanha where estado = ? order by dataInicio desc");
        $stmt->execute([$estado]);
        return $this->listar($stmt);
    }

    public function porCriador($idCriador) {
        $stmt = $this->db->prepare("select * from campanha where idCriador = ? order by dataInicio desc");
        $stmt->execute([(int) $idCriador]);
        return $this->listar($stmt);
    }

    public function idCategoria($idCampanha) {
        $stmt = $this->db->prepare("select idCategoria from campanha_categoria where idCampanha = ? limit 1");
        $stmt->execute([(int) $idCampanha]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    public function porCategoria($idCategoria) {
        $sql = "select c.* from campanha c
                inner join campanha_categoria cc on cc.idCampanha = c.idCampanha
                where cc.idCategoria = ?
                order by c.dataInicio desc";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([(int) $idCategoria]);

        $campanhas = [];
        while ($rs = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $campanhas[] = $this->montarCampanha($rs);
        }
        return $campanhas;
    }

    // UPDATE
    /* Correcção de uma campanha pendente/rejeitada: dados, categoria e estado na mesma transacção. */
    public function actualizarComCategoria($id, $titulo, $descricao, $metaFinanceira, $dataLimite, $provincia, $idCategoria, $estado) {
        try {
            $this->db->beginTransaction();

            $sql = "update campanha set titulo = ?, descricao = ?, metaFinanceira = ?, dataLimite = ?, provincia = ?, estado = ?
                    where idCampanha = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$titulo, $descricao, (float) $metaFinanceira, $dataLimite, $provincia, $estado, (int) $id]);

            if ($idCategoria !== null) {
                $stmt = $this->db->prepare("delete from campanha_categoria where idCampanha = ?");
                $stmt->execute([(int) $id]);

                $stmt = $this->db->prepare("insert into campanha_categoria (idCampanha, idCategoria) values (?, ?)");
                $stmt->execute([(int) $id, (int) $idCategoria]);
            }

            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            $this->ultimoErro = $e->getMessage();
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return false;
        }
    }

    public function mudarEstado($id, $estado) {
        $stmt = $this->db->prepare("update campanha set estado = ? where idCampanha = ?");
        return $stmt->execute([$estado, (int) $id]);
    }

    /* Remove uma campanha acabada de criar que não pôde cumprir a checklist. */
    public function eliminar($id) {
        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare("delete from campanha_categoria where idCampanha = ?");
            $stmt->execute([(int) $id]);
            $stmt = $this->db->prepare("delete from campanha where idCampanha = ?");
            $stmt->execute([(int) $id]);
            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            $this->ultimoErro = $e->getMessage();
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return false;
        }
    }

    /* Fecha automaticamente as campanhas aprovadas cujo prazo já terminou.
       Devolve as campanhas fechadas nesta chamada (para o service notificar os criadores). */
    public function fecharExpiradas() {
        try {
            $this->db->beginTransaction();

            $sql = "select idCampanha, idCriador, titulo, valorArrecadado, metaFinanceira, dataLimite
                    from campanha
                    where estado = 'aprovada' and dataLimite < ?
                    order by idCampanha
                    for update";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([date('Y-m-d')]);
            $linhas = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (count($linhas) === 0) {
                $this->db->commit();
                return [];
            }

            $stmt = $this->db->prepare("update campanha set estado = 'encerrada'
                                        where idCampanha = ? and estado = 'aprovada'");
            foreach ($linhas as $linha) {
                $stmt->execute([(int) $linha['idCampanha']]);
            }

            $this->db->commit();
            return $linhas;
        } catch (PDOException $e) {
            $this->ultimoErro = $e->getMessage();
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return [];
        }
    }

    public function totalPorCategoria() {
        $sql = "select cat.idCategoria, cat.nome, coalesce(sum(c.valorArrecadado), 0) as total
                from categoria cat
                left join campanha_categoria cc on cc.idCategoria = cat.idCategoria
                left join campanha c on c.idCampanha = cc.idCampanha
                    and c.estado in ('aprovada', 'encerrada')
                group by cat.idCategoria, cat.nome
                order by total desc";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    private function listar($stmt) {
        $campanhas = [];
        while ($rs = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $campanhas[] = $this->montarCampanha($rs);
        }
        return $campanhas;
    }

    private function montarCampanha($rs) {
        return new Campanha(
            $rs['idCampanha'],
            $rs['idCriador'],
            $rs['titulo'],
            $rs['descricao'],
            (float) $rs['metaFinanceira'],
            (float) $rs['valorArrecadado'],
            $rs['dataInicio'],
            $rs['dataLimite'],
            $rs['estado'],
            $rs['provincia'] ?? null
        );
    }
}
