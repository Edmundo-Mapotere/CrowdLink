<?php
class UtilizadorApiController {
    public function perfil() {
        exigirLoginApi();
        $u = utilizadorApi();
        $service = new UtilizadorService();
        $conta = $service->buscarPorId((int) $u["id"]);

        if ($conta === null) {
            falha("Conta não encontrada.", 404);
        }

        $campanhas = 0;
        $doacoes = 0;
        if ($u["tipo"] === "criador" && utilizadorTemFuncionalidadeApi(PerfilService::FUNC_CAMPANHAS)) {
            $campanhas = count((new CampanhaService())->porCriador((int) $u["idPapel"]));
        }
        if (utilizadorTemFuncionalidadeApi(PerfilService::FUNC_DOACOES_RECIBOS)) {
            $doacoes = count((new DoacaoService())->listarPorApoiador((int) $u["id"]));
        }

        $notificacoesService = new NotificacaoService();
        $notificacoes = array_slice($notificacoesService->listarPorUtilizador((int) $u["id"]), 0, 5);

        return [
            "utilizador" => utilizadorApiArray($conta),
            "estatisticas" => [
                "campanhas" => $campanhas,
                "doacoes" => $doacoes,
            ],
            "notificacoes" => array_map("notificacaoApi", $notificacoes),
            "naoLidas" => $notificacoesService->contarNaoLidas((int) $u["id"]),
        ];
    }

    public function actualizarPerfil($dados) {
        exigirLoginApi();
        $u = utilizadorApi();
        $nome = exigirTexto($dados, "nome", "Nome", 100);
        $email = exigirEmail($dados, "email");

        try {
            $resultado = (new UtilizadorService())->editarPerfil((int) $u["id"], $nome, $email);
        } catch (Exception $ex) {
            falha($ex->getMessage(), 422);
        }

        if ($resultado === false) {
            falha("Verifique o nome e o e-mail indicados.", 422);
        }

        $conta = (new UtilizadorService())->buscarPorId((int) $u["id"]);
        if ($conta !== null) {
            actualizarSessaoApi($conta);
        }

        return ["utilizador" => utilizadorApi()];
    }

    public function alterarPassword($dados) {
        exigirLoginApi();
        $u = utilizadorApi();
        $actual = (string) valor($dados, "passwordActual", "");
        $nova = (string) valor($dados, "passwordNova", "");
        $confirma = (string) valor($dados, "passwordConfirma", "");

        if ($actual === "") {
            falha("Indique a password actual.", 422, ["passwordActual" => "Obrigatória."]);
        }
        if ($nova !== $confirma) {
            falha("A nova password e a confirmação não coincidem.", 422, ["passwordConfirma" => "Não coincide."]);
        }
        if (strlen($nova) < 8) {
            falha("A nova password deve ter pelo menos 8 caracteres.", 422, ["passwordNova" => "Mínimo de 8 caracteres."]);
        }

        try {
            $resultado = (new UtilizadorService())->alterarPassword((int) $u["id"], $actual, $nova);
        } catch (Exception $ex) {
            falha($ex->getMessage(), 422, ["passwordActual" => $ex->getMessage()]);
        }

        if ($resultado === false) {
            falha("Não foi possível alterar a password.", 422);
        }

        $conta = (new UtilizadorService())->buscarPorId((int) $u["id"]);
        if ($conta !== null) {
            actualizarSessaoApi($conta);
        }

        return null;
    }

    public function listar($dados) {
        exigirTipoApi(["administrador"]);
        exigirFuncionalidadeApi(PerfilService::FUNC_UTILIZADORES);
        $u = utilizadorApi();
        $q = trim((string) valor($dados, "q", ""));
        $utilizadores = (new UtilizadorService())->listar($q === "" ? null : $q);

        $criadores = 0;
        $apoiadores = 0;
        $bloqueados = 0;
        $linhas = [];
        foreach ($utilizadores as $conta) {
            $linha = utilizadorApiArray($conta);
            $linha["proprio"] = (int) $conta->getIdUtilizador() === (int) $u["id"];
            if ($linha["tipo"] === "criador") {
                $criadores++;
            } elseif ($linha["tipo"] === "apoiador") {
                $apoiadores++;
            }
            if ($linha["estado"] !== "activo") {
                $bloqueados++;
            }
            $linhas[] = $linha;
        }

        return [
            "utilizadores" => $linhas,
            "estatisticas" => [
                "total" => count($utilizadores),
                "criadores" => $criadores,
                "apoiadores" => $apoiadores,
                "bloqueados" => $bloqueados,
            ],
        ];
    }

    public function bloquear($dados) {
        return $this->alterarEstado($dados, "bloqueado");
    }

    public function activar($dados) {
        return $this->alterarEstado($dados, "activo");
    }

    private function alterarEstado($dados, $estado) {
        exigirTipoApi(["administrador"]);
        exigirFuncionalidadeApi(PerfilService::FUNC_UTILIZADORES);
        $u = utilizadorApi();
        $id = inteiro($dados, "id", 0);
        if ($id <= 0) {
            falha("Utilizador inválido.", 422);
        }
        if ($id === (int) $u["id"]) {
            falha("Não pode alterar a sua própria conta por esta via.", 422);
        }

        $service = new UtilizadorService();
        $resultado = $estado === "activo" ? $service->activar($id) : $service->bloquear($id);
        if (!$resultado) {
            falha("Não foi possível actualizar a conta.", 500);
        }
        return ["id" => $id, "estado" => $estado];
    }

    public function apagar($dados) {
        exigirTipoApi(["administrador"]);
        exigirFuncionalidadeApi(PerfilService::FUNC_UTILIZADORES);
        $u = utilizadorApi();
        $id = inteiro($dados, "id", 0);
        if ($id <= 0) {
            falha("Utilizador inválido.", 422);
        }
        if ($id === (int) $u["id"]) {
            falha("Não pode remover a sua própria conta.", 422);
        }

        try {
            $resultado = (new UtilizadorService())->apagarUtilizador($id);
        } catch (Exception $ex) {
            falha($ex->getMessage(), 422);
        }

        if (!$resultado) {
            falha("Não foi possível remover a conta.", 500);
        }
        return ["id" => $id];
    }
}
