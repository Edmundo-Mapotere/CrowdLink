<?php
class PrestacaoApiController {
    public function listar($dados) {
        exigirTipoApi(["criador"]);
        exigirFuncionalidadeApi(PerfilService::FUNC_PRESTACAO);
        $u = utilizadorApi();
        $idCriador = (int) $u["idPapel"];

        $campanhas = array_values(array_filter(
            (new CampanhaService())->porCriador($idCriador),
            function ($item) {
                return in_array($item->getEstado(), ["aprovada", "encerrada"], true);
            }
        ));
        $porId = [];
        foreach ($campanhas as $item) {
            $porId[(int) $item->getIdCampanha()] = $item;
        }

        $idSeleccionada = inteiro($dados, "campanha", 0);
        if (!isset($porId[$idSeleccionada])) {
            $idSeleccionada = count($campanhas) > 0 ? (int) $campanhas[0]->getIdCampanha() : 0;
        }

        $campanha = $idSeleccionada > 0 ? $porId[$idSeleccionada] : null;
        $prestacoes = [];
        $gasto = 0;
        $recebido = 0;
        $execucao = 0;

        if ($campanha !== null) {
            $service = new PrestacaoContasService();
            $prestacoes = array_map(function ($prestacao) {
                return prestacaoApi($prestacao);
            }, $service->listarPorCampanha($idSeleccionada));
            $gasto = $service->totalUtilizado($idSeleccionada);
            $recebido = (float) $campanha->getValorArrecadado();
            $execucao = $recebido > 0 ? (int) round(($gasto / $recebido) * 100) : 0;
        }

        return [
            "campanhas" => array_map(function ($item) {
                return ["id" => (int) $item->getIdCampanha(), "titulo" => $item->getTitulo()];
            }, $campanhas),
            "seleccionada" => $campanha === null ? null : campanhaApi($campanha),
            "prestacoes" => $prestacoes,
            "totais" => [
                "recebido" => $recebido,
                "gasto" => $gasto,
                "saldo" => $recebido - $gasto,
                "execucao" => $execucao,
            ],
        ];
    }

    public function criar($dados) {
        exigirTipoApi(["criador"]);
        exigirFuncionalidadeApi(PerfilService::FUNC_PRESTACAO);
        $u = utilizadorApi();
        $idCampanha = inteiro($dados, "idCampanha", 0);
        $campanha = $idCampanha > 0 ? (new CampanhaService())->buscarPorId($idCampanha) : null;

        if ($campanha === null || (int) $campanha->getIdCriador() !== (int) $u["idPapel"]) {
            falha("Campanha inválida ou sem permissão.", 403);
        }
        if (!in_array($campanha->getEstado(), ["aprovada", "encerrada"], true)) {
            falha("Só é possível prestar contas de campanhas aprovadas ou encerradas.", 422);
        }

        $descricao = exigirTexto($dados, "descricao", "Descrição", 5000);
        $valor = exigirNumeroPositivo($dados, "valor", "Valor");
        $data = exigirData($dados, "data", "Data");

        if ($data > date("Y-m-d")) {
            falha("A data da despesa não pode ser futura.", 422, ["data" => "Data futura não permitida."]);
        }

        $ficheiros = normalizarFicheiros("comprovativo");
        if (count($ficheiros) > ANEXO_MAX_POR_PEDIDO) {
            falha("Pode enviar no máximo " . ANEXO_MAX_POR_PEDIDO . " comprovativos por pedido.", 422, [
                "comprovativo" => "Máximo de " . ANEXO_MAX_POR_PEDIDO . " ficheiros.",
            ]);
        }

        try {
            $idPrestacao = (new PrestacaoContasService())->registar($idCampanha, $descricao, $valor, $data);
        } catch (Exception $ex) {
            falha($ex->getMessage(), 422);
        }

        if ($idPrestacao === false) {
            falha("Não foi possível registar a despesa. Verifique os dados.", 422);
        }

        $avisos = [];
        foreach ($ficheiros as $ficheiro) {
            $erro = guardarAnexo($ficheiro, $idCampanha, $idPrestacao, "comprovativo");
            if ($erro !== null) {
                $avisos[] = $erro;
            }
        }

        return ["id" => (int) $idPrestacao, "avisos" => $avisos];
    }

    public function apagar($dados) {
        exigirTipoApi(["criador"]);
        exigirFuncionalidadeApi(PerfilService::FUNC_PRESTACAO);
        $u = utilizadorApi();
        $id = inteiro($dados, "id", 0);
        $prestacao = $id > 0 ? (new PrestacaoContasService())->buscarPorId($id) : null;

        if ($prestacao === null) {
            falha("Despesa inválida.", 404);
        }

        $campanha = (new CampanhaService())->buscarPorId($prestacao->getIdCampanha());
        if ($campanha === null || (int) $campanha->getIdCriador() !== (int) $u["idPapel"]) {
            falha("Sem permissão para remover esta despesa.", 403);
        }
        if (!in_array($campanha->getEstado(), ["aprovada", "encerrada"], true)) {
            falha("Só é possível prestar contas de campanhas aprovadas ou encerradas.", 422);
        }

        foreach ((new AnexoService())->listarPorPrestacao($id) as $anexo) {
            $caminho = dirname(__DIR__, 2) . "/" . $anexo->getCaminho();
            if (is_file($caminho)) {
                @unlink($caminho);
            }
        }

        if (!(new PrestacaoContasService())->apagar($id)) {
            falha("Não foi possível remover a despesa.", 500);
        }

        return ["id" => $id];
    }
}
