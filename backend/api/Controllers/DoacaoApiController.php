<?php
class DoacaoApiController {
    public function criar($dados) {
        exigirLoginApi();
        exigirFuncionalidadeApi(PerfilService::FUNC_CONTRIBUIR);
        $u = utilizadorApi();
        $idDoador = (int) $u["id"];

        /* Criadores e administradores com a funcionalidade «Contribuir para campanhas»
           também podem doar; é criado o registo de apoiador com o mesmo idUtilizador. */
        (new UtilizadorDAO())->garantirApoiador($idDoador);

        $idCampanha = inteiro($dados, "idCampanha", 0);
        $idMetodo = inteiro($dados, "idMetodoPagamento", 0);
        $valor = decimal($dados, "valor", 0);
        $anonima = booleano($dados, "anonima", false);
        $telefone = trim((string) valor($dados, "telefone", ""));

        if ($idCampanha <= 0) {
            falha("Campanha inválida.", 422, ["idCampanha" => "Campanha inválida."]);
        }
        if ($valor < 50) {
            falha("O valor mínimo da doação é 50 MT.", 422, ["valor" => "Mínimo de 50 MT."]);
        }
        $metodo = $idMetodo > 0 ? metodoApi($idMetodo) : null;
        if ($idMetodo <= 0 || $metodo === null) {
            falha("Escolha um método de pagamento válido.", 422, ["idMetodoPagamento" => "Método inválido."]);
        }

        $metodoCodigo = pagamentoMetodoCodigo($metodo["nome"]);
        if ($metodoCodigo !== null) {
            try {
                return (new PagamentoService())->iniciarDoacaoMobile(
                    $idDoador,
                    $idCampanha,
                    $idMetodo,
                    $valor,
                    $anonima,
                    $metodoCodigo,
                    $telefone,
                    (string) ($u["nome"] ?? ""),
                    (string) ($u["email"] ?? "")
                );
            } catch (ApiException $ex) {
                throw $ex;
            } catch (Exception $ex) {
                falha($ex->getMessage(), 422);
            }
        }

        try {
            $resultado = (new DoacaoService())->criarPendente(
                $idDoador,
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

        return [
            "id" => (int) $resultado,
            "estado" => "pendente",
            "mensagem" => "Doação registada como pendente. Aguarda confirmação do pagamento por transferência bancária.",
        ];
    }

    public function estadoPagamento($dados) {
        exigirLoginApi();
        $u = utilizadorApi();
        $idDoacao = inteiro($dados, "idDoacao", inteiro($dados, "id", 0));

        if ($idDoacao <= 0) {
            falha("Doação inválida.", 422, ["idDoacao" => "Doação inválida."]);
        }
        $doacao = (new DoacaoService())->buscarPorId($idDoacao);
        if ($doacao === null) {
            falha("Doação não encontrada.", 404);
        }
        if ((int) $doacao->getIdApoiador() !== (int) $u["id"]) {
            falha("Sem permissão para consultar este pagamento.", 403);
        }

        $estado = (new PagamentoService())->estadoDoacao($idDoacao);
        if ($estado === null) {
            return [
                "id" => $idDoacao,
                "estado" => $doacao->getEstado(),
                "pagamento" => null,
                "restanteSegundos" => null,
                "intervaloSegundos" => (int) configPagamentos("intervaloPollingSegundos", 5),
                "aviso" => null,
            ];
        }

        $pagamento = $estado["pagamento"];
        $doacaoActual = $estado["doacao"] !== null ? $estado["doacao"] : $doacao;
        return [
            "id" => $idDoacao,
            "estado" => $doacaoActual->getEstado(),
            "pagamento" => $pagamento === null ? null : pagamentoApi($pagamento),
            "restanteSegundos" => $estado["restanteSegundos"],
            "intervaloSegundos" => $estado["intervaloSegundos"],
            "aviso" => $estado["aviso"],
        ];
    }

    public function minhas() {
        exigirLoginApi();
        exigirFuncionalidadeApi(PerfilService::FUNC_DOACOES_RECIBOS);
        $u = utilizadorApi();
        $idApoiador = (int) $u["id"];

        $doacoes = (new DoacaoService())->listarPorApoiador($idApoiador);
        $total = 0;
        $confirmadas = 0;
        $pendentes = 0;
        $campanhas = [];
        foreach ($doacoes as $doacao) {
            if ($doacao->getEstado() === "confirmada") {
                $confirmadas++;
                $total += (float) $doacao->getValor();
                $campanhas[(int) $doacao->getIdCampanha()] = true;
            } elseif ($doacao->getEstado() === "pendente") {
                $pendentes++;
            }
        }

        $titulos = [];
        foreach ((new CampanhaService())->listar() as $campanha) {
            $titulos[(int) $campanha->getIdCampanha()] = $campanha->getTitulo();
        }

        $pagamentoDao = new PagamentoDAO();
        $linhas = [];
        foreach ($doacoes as $doacao) {
            $linha = doacaoApi($doacao);
            $linha["campanha"] = [
                "id" => (int) $doacao->getIdCampanha(),
                "titulo" => $titulos[(int) $doacao->getIdCampanha()] ?? ("Campanha #" . (int) $doacao->getIdCampanha()),
            ];
            $pagamento = $pagamentoDao->buscarPorDoacao($doacao->getIdDoacao());
            $linha["pagamento"] = $pagamento === null ? null : pagamentoApi($pagamento);
            $linhas[] = $linha;
        }

        return [
            "doacoes" => $linhas,
            "estatisticas" => [
                "total" => $total,
                "quantidade" => $confirmadas,
                "media" => $confirmadas > 0 ? $total / $confirmadas : 0,
                "campanhas" => count($campanhas),
                "pendentes" => $pendentes,
            ],
            "metodos" => array_map("metodoPagamentoApi", (new MetodoPagamentoDAO())->getAll()),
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
        if ((int) $doacao->getIdApoiador() === (int) $u["id"]) {
            $autorizado = true;
        } elseif ($u["tipo"] === "administrador") {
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
        $pagamento = (new PagamentoDAO())->buscarPorDoacao($doacao->getIdDoacao());
        $linha["pagamento"] = $pagamento === null ? null : pagamentoApi($pagamento);

        return $linha;
    }

    public function emailRecibo($dados) {
        limitarApi("email-recibo", 5, 600);
        $linha = $this->recibo($dados);

        $u = utilizadorApi();
        $para = trim((string) valor($dados, "email", ""));
        if ($para === "") {
            $para = trim((string) ($u["email"] ?? ""));
        }
        if ($para === "" || filter_var($para, FILTER_VALIDATE_EMAIL) === false) {
            falha("Indique um endereço de e-mail válido.", 422, [
                "email" => "Indique um e-mail válido.",
            ]);
        }

        $resultado = enviarEmailRecibo($linha, $para);
        if (empty($resultado["enviado"])) {
            $detalhe = strtolower((string) ($resultado["detalhe"] ?? ""));
            $http = (int) ($resultado["http"] ?? 0);
            if ($http === 403 && (strpos($detalhe, "not verified") !== false || strpos($detalhe, "testing emails") !== false)) {
                falha("O serviço de e-mail recusou o envio para este endereço. Enquanto o domínio do remetente não estiver verificado, só é possível enviar para o e-mail da conta.", 502);
            }
            falha("Não foi possível enviar o recibo para o e-mail indicado. Tente novamente mais tarde.", 502);
        }

        return [
            "mensagem" => "Recibo enviado para " . $para . ".",
            "email" => $para,
        ];
    }
}
