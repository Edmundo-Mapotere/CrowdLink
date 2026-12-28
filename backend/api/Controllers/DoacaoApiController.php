<?php
class DoacaoApiController {
    public function criar($dados) {
        exigirTipoApi(["apoiador"]);
        $u = utilizadorApi();

        $idCampanha = inteiro($dados, "idCampanha", 0);
        $idMetodo = inteiro($dados, "idMetodoPagamento", 0);
        $valor = decimal($dados, "valor", 0);
        $anonima = booleano($dados, "anonima", false);

        if ($idCampanha <= 0) {
            falha("Campanha inválida.", 422, ["idCampanha" => "Campanha inválida."]);
        }
        if ($valor < 50) {
            falha("O valor mínimo da doação é 50 MT.", 422, ["valor" => "Mínimo de 50 MT."]);
        }
        if ($idMetodo <= 0 || metodoApi($idMetodo) === null) {
            falha("Escolha um método de pagamento válido.", 422, ["idMetodoPagamento" => "Método inválido."]);
        }

        try {
            $resultado = (new DoacaoService())->registar(
                (int) $u["idPapel"],
                $idCampanha,
                $idMetodo,
                $valor,
                $anonima
            );
        } catch (Exception $ex) {
            falha($ex->getMessage(), 422);
        }

        if ($resultado === false) {
            falha("Não foi possível registar a doação. Verifique os dados indicados.", 422);
        }

        return ["id" => (int) $resultado];
    }

    public function minhas() {
        exigirTipoApi(["apoiador"]);
        $u = utilizadorApi();
        $idApoiador = (int) $u["idPapel"];

        $doacoes = (new DoacaoService())->listarPorApoiador($idApoiador);
        $total = 0;
        $campanhas = [];
        foreach ($doacoes as $doacao) {
            $total += (float) $doacao->getValor();
            $campanhas[(int) $doacao->getIdCampanha()] = true;
        }

        $titulos = [];
        foreach ((new CampanhaService())->listar() as $campanha) {
            $titulos[(int) $campanha->getIdCampanha()] = $campanha->getTitulo();
        }

        $linhas = [];
        foreach ($doacoes as $doacao) {
            $linha = doacaoApi($doacao);
            $linha["campanha"] = [
                "id" => (int) $doacao->getIdCampanha(),
                "titulo" => $titulos[(int) $doacao->getIdCampanha()] ?? ("Campanha #" . (int) $doacao->getIdCampanha()),
            ];
            $linhas[] = $linha;
        }

        return [
            "doacoes" => $linhas,
            "estatisticas" => [
                "total" => $total,
                "quantidade" => count($doacoes),
                "media" => count($doacoes) > 0 ? $total / count($doacoes) : 0,
                "campanhas" => count($campanhas),
            ],
            "metodos" => array_map(function ($metodo) {
                return [
                    "id" => (int) $metodo->getIdMetodoPagamento(),
                    "nome" => $metodo->getNome(),
                ];
            }, (new MetodoPagamentoDAO())->getAll()),
        ];
    }

    public function recibo($dados) {
        exigirLoginApi();
        $u = utilizadorApi();
        $id = inteiro($dados, "id", 0);
        $doacao = $id > 0 ? (new DoacaoService())->buscarPorId($id) : null;

        if ($doacao === null) {
            falha("Recibo não encontrado.", 404);
        }

        $campanha = (new CampanhaService())->buscarPorId($doacao->getIdCampanha());
        $autorizado = false;
        if ($u["tipo"] === "administrador") {
            $autorizado = true;
        } elseif ($u["tipo"] === "apoiador" && (int) $doacao->getIdApoiador() === (int) $u["idPapel"]) {
            $autorizado = true;
        } elseif ($u["tipo"] === "criador" && $campanha !== null) {
            $autorizado = (int) $campanha->getIdCriador() === (int) $u["idPapel"];
        }

        if (!$autorizado) {
            falha("Sem permissão para consultar este recibo.", 403);
        }

        $doador = (new UtilizadorDAO())->buscarPorId($doacao->getIdApoiador());
        $linha = doacaoApi($doacao);
        $linha["doadorNome"] = $doador === null ? "Apoiador" : $doador->getNome();
        $linha["campanha"] = $campanha === null ? null : [
            "id" => (int) $campanha->getIdCampanha(),
            "titulo" => $campanha->getTitulo(),
        ];
        $linha["metodoNome"] = $linha["metodo"]["nome"] ?? "—";

        return $linha;
    }
}
