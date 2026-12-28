<?php
require_once dirname(__DIR__, 2) . '/dao/CampanhaDAO.php';
require_once dirname(__DIR__, 2) . '/model/Campanha.php';
require_once __DIR__ . '/NotificacaoService.php';
require_once __DIR__ . '/../helpers/ValidarDados.php';

class CampanhaService {
    use ValidarDados;

    private $dao;

    /* Repete o último erro da base de dados, para o formulário poder informar o utilizador. */
    public $ultimoErro = null;

    public function __construct() {
        $this->dao = new CampanhaDAO();
    }

    // CREATE: a campanha fica pendente até ser validada pelo administrador
    public function criar($idCriador, $titulo, $descricao, $metaFinanceira, $dataInicio, $dataLimite, $idCategoria = null, $provincia = null) {
        $provincia = trim((string) $provincia);
        $provinciaValida = $provincia !== "" && in_array($provincia, provinciasMocambique(), true);

        if ($provinciaValida
            && $idCriador > 0
            && $this->texto($titulo, 150)
            && $this->texto($descricao, 5000)
            && $this->numeroPositivo($metaFinanceira)
            && $this->dataValida($dataInicio)
            && $this->dataValida($dataLimite)
            && strtotime($dataLimite) > strtotime($dataInicio)
            && ($idCategoria === null || $idCategoria > 0)) {

            $campanha = new Campanha(
                null,
                (int) $idCriador,
                trim($titulo),
                trim($descricao),
                (float) $metaFinanceira,
                0,
                $dataInicio,
                $dataLimite,
                'pendente',
                $provincia
            );
            if ($idCategoria === null) {
                $resultado = $this->dao->criar($campanha);
            } else {
                $resultado = $this->dao->criarComCategoria($campanha, (int) $idCategoria);
            }
            if ($resultado === false) {
                $this->ultimoErro = $this->dao->ultimoErro;
            }
            return $resultado;
        }
        return false;
    }

    // READ
    public function buscarPorId($id) {
        return $this->dao->buscarPorId((int) $id);
    }

    public function listar($pesquisa = null) {
        return $this->dao->getAll($pesquisa);
    }

    public function porCategoria($idCategoria) {
        return $this->dao->porCategoria((int) $idCategoria);
    }

    public function porEstado($estado) {
        return $this->dao->porEstado($estado);
    }

    public function porCriador($idCriador) {
        return $this->dao->porCriador((int) $idCriador);
    }

    public function idCategoria($idCampanha) {
        return $this->dao->idCategoria((int) $idCampanha);
    }

    public function totalPorCategoria() {
        return $this->dao->totalPorCategoria();
    }

    // UPDATE: o criador corrige uma campanha pendente ou rejeitada; volta a ficar pendente
    public function editar($id, $idCriador, $titulo, $descricao, $metaFinanceira, $dataLimite, $idCategoria = null, $provincia = null) {
        $provincia = trim((string) $provincia);
        $provinciaValida = $provincia !== "" && in_array($provincia, provinciasMocambique(), true);

        if (!$provinciaValida
            || $id <= 0
            || $idCriador <= 0
            || !$this->texto($titulo, 150)
            || !$this->texto($descricao, 5000)
            || !$this->numeroPositivo($metaFinanceira)
            || !$this->dataValida($dataLimite)
            || strtotime($dataLimite) <= strtotime(date("Y-m-d"))
            || ($idCategoria !== null && $idCategoria <= 0)) {
            return false;
        }

        $campanha = $this->dao->buscarPorId((int) $id);
        if ($campanha === null
            || (int) $campanha->getIdCriador() !== (int) $idCriador
            || !in_array($campanha->getEstado(), ["pendente", "rejeitada"], true)) {
            return false;
        }

        $resultado = $this->dao->actualizarComCategoria(
            (int) $id,
            trim($titulo),
            trim($descricao),
            (float) $metaFinanceira,
            $dataLimite,
            $provincia,
            $idCategoria === null ? null : (int) $idCategoria,
            "pendente"
        );
        if ($resultado === false) {
            $this->ultimoErro = $this->dao->ultimoErro;
        }
        return $resultado;
    }

    // DELETE compensatório: usado quando a campanha criada não consegue guardar o documento de suporte
    public function eliminar($id) {
        return $this->dao->eliminar((int) $id);
    }

    // UPDATE: encerrar campanha (criador ou administrador)
    public function encerrar($id) {
        return $this->dao->mudarEstado((int) $id, 'encerrada');
    }

    /* Fecha campanhas cujo prazo terminou e avisa o criador do resultado.
       Regra da meta não atingida: o valor arrecadado fica com o criador; as doações não são reembolsadas. */
    public function fecharExpiradas() {
        $fechadas = $this->dao->fecharExpiradas();
        if (count($fechadas) === 0) {
            return 0;
        }

        $notificacoes = new NotificacaoService();
        foreach ($fechadas as $campanha) {
            $arrecadado = (float) $campanha['valorArrecadado'];
            $meta = (float) $campanha['metaFinanceira'];
            $titulo = (string) $campanha['titulo'];

            if ($arrecadado >= $meta) {
                $mensagem = 'A campanha "' . $titulo . '" terminou e foi encerrada automaticamente. '
                    . 'Meta atingida: ' . number_format($arrecadado, 2, ',', '.') . ' MT de '
                    . number_format($meta, 2, ',', '.') . ' MT arrecadados.';
            } else {
                $mensagem = 'A campanha "' . $titulo . '" terminou e foi encerrada automaticamente. '
                    . 'Meta não atingida: ' . number_format($arrecadado, 2, ',', '.') . ' MT de '
                    . number_format($meta, 2, ',', '.') . ' MT. '
                    . 'O valor arrecadado fica com o criador e as doações não são reembolsadas.';
            }

            $notificacoes->enviar((int) $campanha['idCriador'], 'campanha', $mensagem);
        }

        return count($fechadas);
    }
}
