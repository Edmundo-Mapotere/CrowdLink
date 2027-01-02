<?php
require_once dirname(__DIR__, 2) . '/dao/PerfilDAO.php';
require_once dirname(__DIR__, 2) . '/model/Perfil.php';
require_once dirname(__DIR__, 2) . '/model/Funcionalidade.php';
require_once __DIR__ . '/../helpers/ValidarDados.php';

class PerfilService {
    use ValidarDados;

    const FUNC_ACEDER = "Aceder à plataforma";
    const FUNC_EXPLORAR = "Explorar campanhas";
    const FUNC_CONTRIBUIR = "Contribuir para campanhas";
    const FUNC_DOACOES_RECIBOS = "Consultar doações e recibos";
    const FUNC_CAMPANHAS = "Criar e gerir campanhas";
    const FUNC_PRESTACAO = "Submeter prestação de contas";
    const FUNC_VALIDAR = "Validar campanhas";
    const FUNC_UTILIZADORES = "Gerir utilizadores";
    const FUNC_RELATORIOS = "Consultar relatórios";
    const FUNC_PERFIS = "Gerir perfis e funcionalidades";

    private $dao;
    private static $cache = [];

    public function __construct() {
        $this->dao = new PerfilDAO();
    }

    /* Nome do perfil base associado ao tipo de conta autenticado. */
    public static function perfilPorTipo($tipo) {
        if ($tipo === "administrador") {
            return "Administrador";
        }
        if ($tipo === "criador") {
            return "Criador";
        }
        if ($tipo === "apoiador") {
            return "Apoiador";
        }
        return null;
    }

    /* Nomes das funcionalidades activas para o tipo de conta. */
    public function funcionalidadesDoTipo($tipo) {
        $tipo = (string) $tipo;
        if (isset(self::$cache[$tipo])) {
            return self::$cache[$tipo];
        }
        $nomePerfil = self::perfilPorTipo($tipo);
        $perfil = $nomePerfil === null ? null : $this->dao->buscarPorNome($nomePerfil);
        $nomes = [];
        if ($perfil !== null) {
            foreach ($this->dao->funcionalidadesPorPerfil($perfil->getIdPerfil()) as $funcionalidade) {
                $nomes[] = $funcionalidade->getNome();
            }
        }
        self::$cache[$tipo] = $nomes;
        return $nomes;
    }

    public function tipoTemFuncionalidade($tipo, $nome) {
        return in_array((string) $nome, $this->funcionalidadesDoTipo($tipo), true);
    }

    /* Limpa a cache em memória (útil após alterações no mesmo pedido). */
    public static function limparCache() {
        self::$cache = [];
    }

    /* Lista os perfis com as respectivas funcionalidades. */
    public function listar() {
        $resultado = [];
        foreach ($this->dao->getAll() as $perfil) {
            $resultado[] = [
                "perfil" => $perfil,
                "funcionalidades" => $this->dao->funcionalidadesPorPerfil($perfil->getIdPerfil()),
            ];
        }
        return $resultado;
    }

    public function listarFuncionalidades() {
        return $this->dao->getFuncionalidades();
    }

    private function validarDescricao($descricao, $max) {
        $descricao = trim((string) $descricao);
        if ($descricao !== "" && mb_strlen($descricao) > $max) {
            throw new Exception("A descrição não pode exceder " . (int) $max . " caracteres.");
        }
        return $descricao === "" ? null : $descricao;
    }

    public function criar($nome, $descricao = "", array $idsFuncionalidades = []) {
        $nome = trim((string) $nome);
        if (!$this->texto($nome, 80)) {
            throw new Exception("Indique o nome do perfil (máximo 80 caracteres).");
        }
        if ($this->dao->buscarPorNome($nome) !== null) {
            throw new Exception("Já existe um perfil com esse nome.");
        }
        $descricao = $this->validarDescricao($descricao, 255);

        $idPerfil = $this->dao->criar($nome, $descricao);
        if (!$idPerfil) {
            throw new Exception("Não foi possível criar o perfil.");
        }

        $ids = [];
        foreach ($idsFuncionalidades as $id) {
            $id = (int) $id;
            if ($id > 0 && !isset($ids[$id]) && $this->dao->buscarFuncionalidadePorId($id) !== null) {
                $ids[$id] = $id;
            }
        }
        foreach ($ids as $idFuncionalidade) {
            $this->dao->associar($idPerfil, $idFuncionalidade);
        }

        return $idPerfil;
    }

    public function adicionarFuncionalidade($idPerfil, $idFuncionalidade, $nomeNova, $descricaoNova) {
        $perfil = $this->dao->buscarPorId((int) $idPerfil);
        if ($perfil === null) {
            throw new Exception("Perfil não encontrado.");
        }

        $nomeNova = trim((string) $nomeNova);
        $funcionalidade = null;

        if ($nomeNova !== "") {
            if (!$this->texto($nomeNova, 100)) {
                throw new Exception("Indique o nome da funcionalidade (máximo 100 caracteres).");
            }
            $descricaoNova = $this->validarDescricao($descricaoNova, 255);

            $funcionalidade = $this->dao->buscarFuncionalidadePorNome($nomeNova);
            if ($funcionalidade === null) {
                $idNova = $this->dao->criarFuncionalidade($nomeNova, $descricaoNova);
                if (!$idNova) {
                    throw new Exception("Não foi possível criar a funcionalidade.");
                }
                $funcionalidade = $this->dao->buscarFuncionalidadePorId($idNova);
            }
        } else {
            $funcionalidade = $this->dao->buscarFuncionalidadePorId((int) $idFuncionalidade);
        }

        if ($funcionalidade === null) {
            throw new Exception("Escolha uma funcionalidade existente ou indique o nome de uma nova.");
        }

        $idFunc = (int) $funcionalidade->getIdFuncionalidade();
        if ($this->dao->existeAssociacao((int) $perfil->getIdPerfil(), $idFunc)) {
            throw new Exception("Esta funcionalidade já está associada ao perfil.");
        }
        if (!$this->dao->associar((int) $perfil->getIdPerfil(), $idFunc)) {
            throw new Exception("Não foi possível associar a funcionalidade ao perfil.");
        }

        return $idFunc;
    }

    public function removerFuncionalidade($idPerfil, $idFuncionalidade) {
        $perfil = $this->dao->buscarPorId((int) $idPerfil);
        if ($perfil === null) {
            throw new Exception("Perfil não encontrado.");
        }
        $funcionalidade = $this->dao->buscarFuncionalidadePorId((int) $idFuncionalidade);
        if ($funcionalidade === null) {
            throw new Exception("Funcionalidade não encontrada.");
        }
        if (!$this->dao->existeAssociacao((int) $perfil->getIdPerfil(), (int) $funcionalidade->getIdFuncionalidade())) {
            throw new Exception("A funcionalidade não está associada a este perfil.");
        }
        if (!$this->dao->dissociar((int) $perfil->getIdPerfil(), (int) $funcionalidade->getIdFuncionalidade())) {
            throw new Exception("Não foi possível remover a funcionalidade do perfil.");
        }
        return true;
    }
}
