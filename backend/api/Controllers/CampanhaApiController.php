<?php
class CampanhaApiController {
    private $campanhas;
    private $validacoes;
    private $notificacoes;
    private $anexos;
    private $doacoes;

    public function __construct() {
        $this->campanhas = new CampanhaService();
        $this->validacoes = new ValidacaoService();
        $this->notificacoes = new NotificacaoService();
        $this->anexos = new AnexoService();
        $this->doacoes = new DoacaoService();
    }

    public function home() {
        $todas = $this->campanhas->listar();
        $aprovadas = array_values(array_filter($todas, function ($c) {
            return $c->getEstado() === "aprovada";
        }));

        $totalArrecadado = 0;
        foreach ($aprovadas as $campanha) {
            $totalArrecadado += (float) $campanha->getValorArrecadado();
        }

        $destaques = $aprovadas;
        usort($destaques, function ($a, $b) {
            $diferenca = strtotime($a->getDataLimite()) - strtotime($b->getDataLimite());
            if ($diferenca !== 0) {
                return $diferenca;
            }
            return strtotime($b->getDataInicio()) - strtotime($a->getDataInicio());
        });
        $destaques = array_slice($destaques, 0, 3);

        $idsDestaques = array_map(function ($c) {
            return (int) $c->getIdCampanha();
        }, $destaques);

        $recentes = array_values(array_filter($aprovadas, function ($c) use ($idsDestaques) {
            return !in_array((int) $c->getIdCampanha(), $idsDestaques, true);
        }));
        usort($recentes, function ($a, $b) {
            return strtotime($b->getDataInicio()) - strtotime($a->getDataInicio());
        });
        $recentes = array_slice($recentes, 0, 3);

        $hero = count($aprovadas) > 0 ? $aprovadas[0] : null;

        return [
            "estatisticas" => [
                "totalArrecadado" => $totalArrecadado,
                "campanhas" => count($aprovadas),
                "apoiadores" => $this->doacoes->contarApoiadores(),
            ],
            "hero" => $hero === null ? null : campanhaApi($hero),
            "destaques" => array_map("campanhaApi", $destaques),
            "recentes" => array_map("campanhaApi", $recentes),
            "categorias" => array_map(function ($categoria) {
                return [
                    "id" => (int) $categoria->getIdCategoria(),
                    "nome" => $categoria->getNome(),
                ];
            }, (new CategoriaService())->listar()),
        ];
    }

    public function listar($dados) {
        $q = trim((string) valor($dados, "q", ""));
        $cat = inteiro($dados, "cat", 0);
        $ordem = (string) valor($dados, "ordem", "recentes");
        if (!in_array($ordem, ["recentes", "financiadas", "prazo", "meta"], true)) {
            $ordem = "recentes";
        }

        $campanhas = $cat > 0 ? $this->campanhas->porCategoria($cat) : $this->campanhas->listar($q);
        $campanhas = array_values(array_filter($campanhas, function ($c) {
            return $c->getEstado() === "aprovada";
        }));

        if ($cat > 0 && $q !== "") {
            $campanhas = array_values(array_filter($campanhas, function ($c) use ($q) {
                return mb_stripos($c->getTitulo(), $q) !== false
                    || mb_stripos($c->getDescricao(), $q) !== false;
            }));
        }

        usort($campanhas, function ($a, $b) use ($ordem) {
            if ($ordem === "financiadas") {
                return pctApi($b->getValorArrecadado(), $b->getMetaFinanceira())
                    - pctApi($a->getValorArrecadado(), $a->getMetaFinanceira());
            }
            if ($ordem === "prazo") {
                return strtotime($a->getDataLimite()) - strtotime($b->getDataLimite());
            }
            if ($ordem === "meta") {
                return $b->getMetaFinanceira() <=> $a->getMetaFinanceira();
            }
            return strtotime($b->getDataInicio()) - strtotime($a->getDataInicio());
        });

        return [
            "total" => count($campanhas),
            "campanhas" => array_map("campanhaApi", $campanhas),
            "categorias" => array_map(function ($categoria) {
                return [
                    "id" => (int) $categoria->getIdCategoria(),
                    "nome" => $categoria->getNome(),
                ];
            }, (new CategoriaService())->listar()),
        ];
    }

    public function ver($dados) {
        $id = inteiro($dados, "id", 0);
        $campanha = $id > 0 ? $this->campanhas->buscarPorId($id) : null;
        if ($campanha === null) {
            falha("Campanha não encontrada.", 404);
        }

        $u = utilizadorApi();
        $publica = in_array($campanha->getEstado(), ["aprovada", "encerrada"], true);
        $admin = $u !== null && $u["tipo"] === "administrador";
        $proprietario = $u !== null
            && $u["tipo"] === "criador"
            && (int) $u["idPapel"] === (int) $campanha->getIdCriador();

        if (!$publica && !$admin && !$proprietario) {
            falha("Esta campanha não está disponível publicamente.", 403);
        }

        $base = campanhaApi($campanha, [
            "comHistorico" => $admin || $proprietario,
            "comEmailCriador" => $admin,
        ]);
        $base["anexos"] = array_map("anexoApi", $this->anexos->listarPorCampanha($id));
        $base["doacoes"] = array_map("doacaoApi", $this->doacoes->listarPorCampanha($id));
        $base["prestacoes"] = array_map(function ($prestacao) {
            return prestacaoApi($prestacao);
        }, (new PrestacaoContasService())->listarPorCampanha($id));
        $base["totalUtilizado"] = (new PrestacaoContasService())->totalUtilizado($id);
        $base["metodos"] = array_map("metodoPagamentoApi", (new MetodoPagamentoDAO())->getAll());
        $modoPagamento = pagamentoModoPublico();
        $base["pagamentos"] = [
            "modo" => $modoPagamento,
            "simulado" => $modoPagamento === "simulado",
            "onlineDisponivel" => $modoPagamento !== "indisponivel",
        ];

        $relacionadas = [];
        foreach ($this->campanhas->listar() as $outra) {
            if ((int) $outra->getIdCampanha() !== $id && $outra->getEstado() === "aprovada") {
                $relacionadas[] = $outra;
            }
        }
        $idCategoria = (new CampanhaDAO())->idCategoria($id);
        usort($relacionadas, function ($a, $b) use ($idCategoria) {
            $catA = (new CampanhaDAO())->idCategoria($a->getIdCampanha());
            $catB = (new CampanhaDAO())->idCategoria($b->getIdCampanha());
            $prioA = $catA === $idCategoria ? 0 : 1;
            $prioB = $catB === $idCategoria ? 0 : 1;
            if ($prioA !== $prioB) {
                return $prioA - $prioB;
            }
            return strtotime($b->getDataInicio()) - strtotime($a->getDataInicio());
        });
        $base["relacionadas"] = array_map("campanhaApi", array_slice($relacionadas, 0, 3));

        $funcContribuir = $u !== null && utilizadorTemFuncionalidadeApi(PerfilService::FUNC_CONTRIBUIR);
        $funcCampanhas = $u !== null && utilizadorTemFuncionalidadeApi(PerfilService::FUNC_CAMPANHAS);
        $funcPrestacao = $u !== null && utilizadorTemFuncionalidadeApi(PerfilService::FUNC_PRESTACAO);
        $funcValidar = $u !== null && utilizadorTemFuncionalidadeApi(PerfilService::FUNC_VALIDAR);

        $base["permissoes"] = [
            "podeDoar" => $funcContribuir && aceitaDoacoesApi($campanha),
            "podeEditar" => $proprietario && $funcCampanhas && in_array($campanha->getEstado(), ["pendente", "rejeitada"], true),
            "podeValidar" => $admin && $funcValidar && $campanha->getEstado() === "pendente",
            "podeSuspender" => $admin && $funcValidar && in_array($campanha->getEstado(), ["aprovada", "encerrada"], true),
            "podeEncerrar" => ($admin || $proprietario) && $funcCampanhas && $campanha->getEstado() === "aprovada",
            "podeGerirContas" => $proprietario && $funcPrestacao && in_array($campanha->getEstado(), ["aprovada", "encerrada"], true),
        ];

        $base["provincias"] = provinciasApi();
        if ($admin) {
            $base["checklist"] = checklistCampanhaApi($campanha, $base["anexos"]);
        }
        return $base;
    }

    public function minhas() {
        exigirTipoApi(["criador"]);
        exigirFuncionalidadeApi(PerfilService::FUNC_CAMPANHAS);
        $u = utilizadorApi();
        $idCriador = (int) $u["idPapel"];
        $campanhas = $this->campanhas->porCriador($idCriador);

        $activas = 0;
        $pendentes = 0;
        foreach ($campanhas as $campanha) {
            if ($campanha->getEstado() === "aprovada") {
                $activas++;
            }
            if ($campanha->getEstado() === "pendente") {
                $pendentes++;
            }
        }

        return [
            "campanhas" => array_map("campanhaApi", $campanhas),
            "estatisticas" => [
                "totalArrecadado" => $this->doacoes->totalPorCriador($idCriador),
                "total" => count($campanhas),
                "activas" => $activas,
                "pendentes" => $pendentes,
                "apoiadores" => $this->doacoes->contarApoiadoresPorCriador($idCriador),
            ],
        ];
    }

    public function verificarTitulo($dados) {
        exigirTipoApi(["criador"]);
        exigirFuncionalidadeApi(PerfilService::FUNC_CAMPANHAS);
        $titulo = trim((string) valor($dados, "titulo", ""));
        $excluir = inteiro($dados, "excluir", 0);
        $duplicado = $titulo !== "" && tituloCampanhaDuplicado($titulo, $excluir > 0 ? $excluir : null);

        return [
            "titulo" => $titulo,
            "duplicado" => $duplicado,
            "disponivel" => $titulo !== "" && !$duplicado,
        ];
    }

    public function criar($dados) {
        exigirTipoApi(["criador"]);
        exigirFuncionalidadeApi(PerfilService::FUNC_CAMPANHAS);
        $u = utilizadorApi();
        $campos = $this->validarCampos($dados);
        $ficheiros = normalizarFicheiros("ficheiros");
        $this->validarDocumentos($ficheiros, 0);

        $id = $this->campanhas->criar(
            (int) $u["idPapel"],
            $campos["titulo"],
            $campos["descricao"],
            $campos["meta"],
            date("Y-m-d"),
            $campos["prazo"],
            $campos["categoria"],
            $campos["provincia"]
        );

        if ($id === false) {
            falha("Não foi possível gravar a campanha. Verifique os dados indicados.", 422);
        }

        $avisos = [];
        $documentosGuardados = 0;
        foreach ($ficheiros as $ficheiro) {
            $erro = guardarAnexo($ficheiro, $id, null, "documento");
            if ($erro !== null) {
                $avisos[] = $erro;
            } else {
                $documentosGuardados++;
            }
        }
        if ($documentosGuardados === 0) {
            $this->campanhas->eliminar($id);
            falha(
                "Não foi possível guardar o documento de suporte. A campanha não foi submetida.",
                500,
                ["ficheiros" => implode(" ", $avisos)]
            );
        }

        $erroFoto = guardarFotoCampanha($_FILES["foto"] ?? null, $id);
        if ($erroFoto !== null) {
            $avisos[] = $erroFoto;
        }

        $this->notificacoes->enviarParaAdministradores(
            "campanha",
            "Nova campanha submetida para validação: «" . $campos["titulo"] . "»."
        );

        return ["id" => (int) $id, "avisos" => $avisos];
    }

    public function editar($dados) {
        exigirTipoApi(["criador"]);
        exigirFuncionalidadeApi(PerfilService::FUNC_CAMPANHAS);
        $u = utilizadorApi();
        $id = inteiro($dados, "id", 0);
        $campanha = $id > 0 ? $this->campanhas->buscarPorId($id) : null;

        if ($campanha === null || (int) $campanha->getIdCriador() !== (int) $u["idPapel"]) {
            falha("Campanha não encontrada ou sem permissão para a editar.", 403);
        }
        if (!in_array($campanha->getEstado(), ["pendente", "rejeitada"], true)) {
            falha("Campanhas aprovadas, suspensas ou encerradas já não podem ser editadas.", 422);
        }

        $estadoAnterior = $campanha->getEstado();
        $campos = $this->validarCampos($dados, $id);
        $existentes = count($this->anexos->listarPorCampanha($id));
        $ficheiros = normalizarFicheiros("ficheiros");
        $this->validarDocumentos($ficheiros, $existentes);

        $avisos = [];
        $documentosGuardados = 0;
        if ($existentes === 0) {
            foreach ($ficheiros as $ficheiro) {
                $erro = guardarAnexo($ficheiro, $id, null, "documento");
                if ($erro !== null) {
                    $avisos[] = $erro;
                } else {
                    $documentosGuardados++;
                }
            }
            if ($documentosGuardados === 0) {
                falha(
                    "Não foi possível guardar o documento de suporte. A campanha não foi guardada.",
                    500,
                    ["ficheiros" => implode(" ", $avisos)]
                );
            }
        }

        $resultado = $this->campanhas->editar(
            $id,
            (int) $u["idPapel"],
            $campos["titulo"],
            $campos["descricao"],
            $campos["meta"],
            $campos["prazo"],
            $campos["categoria"],
            $campos["provincia"]
        );

        if ($resultado === false) {
            falha("Não foi possível guardar as alterações. Verifique os dados.", 422);
        }

        if ($existentes > 0) {
            foreach ($ficheiros as $ficheiro) {
                $erro = guardarAnexo($ficheiro, $id, null, "documento");
                if ($erro !== null) {
                    $avisos[] = $erro;
                }
            }
        }

        $erroFoto = guardarFotoCampanha($_FILES["foto"] ?? null, $id);
        if ($erroFoto !== null) {
            $avisos[] = $erroFoto;
        }

        if ($estadoAnterior === "rejeitada") {
            $this->notificacoes->enviarParaAdministradores(
                "campanha",
                "Campanha corrigida e reenviada para validação: «" . $campos["titulo"] . "»."
            );
        }

        return ["id" => $id, "avisos" => $avisos];
    }

    public function encerrar($dados) {
        exigirLoginApi();
        exigirFuncionalidadeApi(PerfilService::FUNC_CAMPANHAS);
        $u = utilizadorApi();
        $id = inteiro($dados, "id", 0);
        $campanha = $id > 0 ? $this->campanhas->buscarPorId($id) : null;

        if ($campanha === null) {
            falha("Campanha não encontrada.", 404);
        }

        $proprietario = $u["tipo"] === "criador" && (int) $u["idPapel"] === (int) $campanha->getIdCriador();
        if ($u["tipo"] !== "administrador" && !$proprietario) {
            falha("Sem permissão para encerrar esta campanha.", 403);
        }
        if ($campanha->getEstado() !== "aprovada") {
            falha("Só campanhas aprovadas podem ser encerradas.", 422);
        }

        if (!$this->campanhas->encerrar($id)) {
            falha("Não foi possível encerrar a campanha.", 500);
        }

        return ["id" => $id, "estado" => "encerrada"];
    }

    public function pendentes() {
        exigirTipoApi(["administrador"]);
        exigirFuncionalidadeApi(PerfilService::FUNC_VALIDAR);
        $pendentes = $this->campanhas->porEstado("pendente");
        $validacoes = $this->validacoes->listar();
        $todas = $this->campanhas->listar();

        $totalAprovadas = 0;
        $totalRejeitadas = 0;
        foreach ($validacoes as $validacao) {
            if ($validacao->getDecisao() === "aprovada") {
                $totalAprovadas++;
            } elseif ($validacao->getDecisao() === "rejeitada") {
                $totalRejeitadas++;
            }
        }

        $publicadas = 0;
        $listaPublicadas = [];
        foreach ($todas as $campanha) {
            if (in_array($campanha->getEstado(), ["aprovada", "encerrada"], true)) {
                $publicadas++;
                $listaPublicadas[] = $campanha;
            }
        }

        $recentes = [];
        foreach (array_slice($validacoes, 0, 8) as $validacao) {
            $campanha = $this->campanhas->buscarPorId($validacao->getIdCampanha());
            $linha = validacaoApi($validacao);
            $linha["campanha"] = $campanha === null ? null : [
                "id" => (int) $campanha->getIdCampanha(),
                "titulo" => $campanha->getTitulo(),
                "criador" => campanhaApi($campanha)["criador"],
            ];
            $recentes[] = $linha;
        }

        return [
            "pendentes" => array_map("campanhaApi", $pendentes),
            "publicadas" => array_map("campanhaApi", $listaPublicadas),
            "estatisticas" => [
                "pendentes" => count($pendentes),
                "aprovadas" => $totalAprovadas,
                "rejeitadas" => $totalRejeitadas,
                "publicadas" => $publicadas,
            ],
            "recentes" => $recentes,
        ];
    }

    public function publicadas() {
        exigirTipoApi(["administrador"]);
        exigirFuncionalidadeApi(PerfilService::FUNC_VALIDAR);
        $lista = [];
        $aprovadas = 0;
        $encerradas = 0;
        $arrecadado = 0;

        foreach ($this->campanhas->listar() as $campanha) {
            $estado = $campanha->getEstado();
            if (!in_array($estado, ["aprovada", "encerrada"], true)) {
                continue;
            }
            $lista[] = $campanha;
            $arrecadado += (float) $campanha->getValorArrecadado();
            if ($estado === "aprovada") {
                $aprovadas++;
            } else {
                $encerradas++;
            }
        }

        return [
            "campanhas" => array_map("campanhaApi", $lista),
            "estatisticas" => [
                "total" => count($lista),
                "aprovadas" => $aprovadas,
                "encerradas" => $encerradas,
                "arrecadado" => $arrecadado,
            ],
        ];
    }

    public function aprovar($dados) {
        exigirTipoApi(["administrador"]);
        exigirFuncionalidadeApi(PerfilService::FUNC_VALIDAR);
        $u = utilizadorApi();
        $id = inteiro($dados, "id", 0);
        $campanha = $id > 0 ? $this->campanhas->buscarPorId($id) : null;

        if ($campanha === null) {
            falha("Campanha não encontrada.", 404);
        }
        if ($campanha->getEstado() !== "pendente") {
            falha("Esta campanha já foi analisada e não está pendente.", 422);
        }

        /* A checklist é preenchida automaticamente a partir dos dados da campanha;
           o administrador confirma a aprovação depois de verificar a informação.
           Nenhuma campanha é publicada enquanto algum dos 5 itens não estiver conforme. */
        $checklist = checklistCampanhaApi($campanha, $this->anexos->listarPorCampanha($id));
        $pendentes = array_values(array_filter($checklist, function ($item) {
            return empty($item["ok"]);
        }));
        if (count($pendentes) > 0) {
            $detalhes = array_map(function ($item) {
                return $item["numero"] . ") " . $item["item"] . ": " . $item["detalhe"];
            }, $pendentes);
            falha(
                "A campanha não pode ser aprovada enquanto todos os itens da checklist não estiverem conformes. " . implode(" ", $detalhes),
                422
            );
        }

        if (!$this->validacoes->aprovar((int) $u["idPapel"], $id)) {
            falha("Não foi possível aprovar a campanha.", 500);
        }

        $this->notificacoes->enviar(
            (int) $campanha->getIdCriador(),
            "validacao",
            'A campanha "' . $campanha->getTitulo() . '" foi aprovada e está publicada na plataforma.'
        );

        return ["id" => $id, "estado" => "aprovada"];
    }

    public function rejeitar($dados) {
        exigirTipoApi(["administrador"]);
        exigirFuncionalidadeApi(PerfilService::FUNC_VALIDAR);
        $u = utilizadorApi();
        $id = inteiro($dados, "id", 0);
        $motivo = trim((string) valor($dados, "motivo", ""));
        $campanha = $id > 0 ? $this->campanhas->buscarPorId($id) : null;

        if ($campanha === null) {
            falha("Campanha não encontrada.", 404);
        }
        if ($campanha->getEstado() !== "pendente") {
            falha("Esta campanha já foi analisada e não está pendente.", 422);
        }
        if (mb_strlen($motivo) < 15) {
            falha("Indique um motivo de rejeição com pelo menos 15 caracteres.", 422, [
                "motivo" => "Mínimo de 15 caracteres.",
            ]);
        }

        if (!$this->validacoes->rejeitar((int) $u["idPapel"], $id, $motivo)) {
            falha("Não foi possível rejeitar a campanha.", 500);
        }

        $this->notificacoes->enviar(
            (int) $campanha->getIdCriador(),
            "validacao",
            'A campanha "' . $campanha->getTitulo() . '" foi rejeitada. Motivo: ' . $motivo
        );

        return ["id" => $id, "estado" => "rejeitada"];
    }

    public function suspender($dados) {
        exigirTipoApi(["administrador"]);
        exigirFuncionalidadeApi(PerfilService::FUNC_VALIDAR);
        $u = utilizadorApi();
        $id = inteiro($dados, "id", 0);
        $motivo = trim((string) valor($dados, "motivo", ""));
        $campanha = $id > 0 ? $this->campanhas->buscarPorId($id) : null;

        if ($campanha === null) {
            falha("Campanha não encontrada.", 404);
        }
        if (!in_array($campanha->getEstado(), ["aprovada", "encerrada"], true)) {
            falha("Só campanhas publicadas (aprovadas ou encerradas) podem ser suspensas.", 422);
        }
        if (mb_strlen($motivo) < 15 || mb_strlen($motivo) > 500) {
            falha("Indique um motivo de suspensão entre 15 e 500 caracteres.", 422, [
                "motivo" => "Mínimo de 15 caracteres.",
            ]);
        }

        if (!$this->validacoes->suspender((int) $u["idPapel"], $id, $motivo)) {
            falha("Não foi possível suspender a campanha. Actualize a página e tente novamente.", 500);
        }

        $this->notificacoes->enviar(
            (int) $campanha->getIdCriador(),
            "validacao",
            'A campanha "' . $campanha->getTitulo() . '" foi suspensa pela administração. Motivo: ' . $motivo
        );

        return ["id" => $id, "estado" => "suspensa"];
    }

    private function validarCampos($dados, $idExcluir = null) {
        $titulo = exigirTexto($dados, "titulo", "Título", 150);
        $descricao = exigirTexto($dados, "descricao", "Descrição", 5000);
        $meta = exigirNumeroPositivo($dados, "meta", "Meta financeira");
        $prazo = exigirData($dados, "prazo", "Data limite");
        $categoria = inteiro($dados, "categoria", 0);

        if (mb_strlen(trim($titulo)) < 5 || !textoSignificativo($titulo, 1)) {
            falha("Indique um título claro para a campanha.", 422, [
                "titulo" => "Use pelo menos 5 caracteres com palavras legíveis.",
            ]);
        }
        if (mb_strlen(trim($descricao)) < 30 || !textoSignificativo($descricao, 5)) {
            falha("Descreva o projecto com um texto claro e legível.", 422, [
                "descricao" => "Use pelo menos 30 caracteres, com frases compreensíveis.",
            ]);
        }

        $tituloSuspeito = conteudoSuspeito($titulo);
        $descricaoSuspeita = conteudoSuspeito($descricao);
        if ($tituloSuspeito || $descricaoSuspeita) {
            $campos = [];
            if ($tituloSuspeito) {
                $campos["titulo"] = "Remova os elementos potencialmente proibidos.";
            }
            if ($descricaoSuspeita) {
                $campos["descricao"] = "Remova os elementos potencialmente proibidos.";
            }
            falha("O conteúdo contém elementos potencialmente proibidos.", 422, $campos);
        }
        if (tituloCampanhaDuplicado($titulo, $idExcluir)) {
            falha("Já existe uma campanha com este título.", 422, [
                "titulo" => "Escolha um título diferente.",
            ]);
        }

        if (strtotime($prazo) <= strtotime(date("Y-m-d"))) {
            falha("A data limite tem de ser futura.", 422, ["prazo" => "Escolha uma data futura."]);
        }
        if ($categoria <= 0) {
            falha("Escolha uma categoria.", 422, ["categoria" => "Categoria obrigatória."]);
        }
        $categoriaObj = (new CategoriaDAO())->buscarPorId($categoria);
        if ($categoriaObj === null) {
            falha("Escolha uma categoria válida.", 422, ["categoria" => "Categoria inválida."]);
        }
        if (!categoriaCorrespondeConteudo($categoriaObj->getNome(), $titulo, $descricao)) {
            falha("O título e a descrição não parecem corresponder à categoria escolhida.", 422, [
                "categoria" => "Relacione o título e a descrição com a categoria seleccionada.",
            ]);
        }

        $provincia = trim((string) valor($dados, "provincia", ""));
        if ($provincia === "") {
            falha("Escolha a província onde o projecto será realizado.", 422, [
                "provincia" => "Escolha uma província.",
            ]);
        }
        if (!in_array($provincia, provinciasApi(), true)) {
            falha("Província inválida.", 422, ["provincia" => "Província inválida."]);
        }

        return [
            "titulo" => $titulo,
            "descricao" => $descricao,
            "meta" => $meta,
            "prazo" => $prazo,
            "categoria" => $categoria,
            "provincia" => $provincia,
        ];
    }

    private function validarDocumentos(array $ficheiros, $totalExistentes = 0) {
        if (count($ficheiros) + (int) $totalExistentes <= 0) {
            falha("Anexe pelo menos um documento de suporte.", 422, [
                "ficheiros" => "Anexe pelo menos um documento de suporte (PDF, JPG ou PNG até 10 MB).",
            ]);
        }
        if (count($ficheiros) > ANEXO_MAX_POR_PEDIDO) {
            falha("Pode enviar no máximo " . ANEXO_MAX_POR_PEDIDO . " ficheiros por pedido.", 422, [
                "ficheiros" => "Máximo de " . ANEXO_MAX_POR_PEDIDO . " ficheiros.",
            ]);
        }
        if (count($ficheiros) + (int) $totalExistentes > ANEXO_MAX_POR_CAMPANHA) {
            falha("Esta campanha já atingiu o limite de " . ANEXO_MAX_POR_CAMPANHA . " documentos.", 422, [
                "ficheiros" => "Limite de " . ANEXO_MAX_POR_CAMPANHA . " documentos por campanha.",
            ]);
        }

        foreach ($ficheiros as $ficheiro) {
            $erro = ficheiroValido($ficheiro);
            if ($erro !== null) {
                falha($erro, 422, [
                    "ficheiros" => "Use apenas documentos PDF, JPG ou PNG, com no máximo 10 MB cada.",
                ]);
            }
        }
    }
}
