<?php
/* Conversão dos objectos do domínio para arrays JSON. */

function categoriaApi($id) {
    static $cache = [];
    $id = (int) $id;
    if ($id <= 0) {
        return null;
    }
    if (!array_key_exists($id, $cache)) {
        $categoria = (new CategoriaDAO())->buscarPorId($id);
        $cache[$id] = $categoria === null ? null : [
            "id" => (int) $categoria->getIdCategoria(),
            "nome" => $categoria->getNome(),
            "documentos" => documentosCategoriaApi($categoria->getNome()),
            "palavrasChave" => palavrasCategoriaApi($categoria->getNome()),
        ];
    }
    return $cache[$id];
}

function criadorApi($id) {
    static $cache = [];
    $id = (int) $id;
    if ($id <= 0) {
        return null;
    }
    if (!array_key_exists($id, $cache)) {
        $cache[$id] = (new UtilizadorDAO())->buscarPorId($id);
    }
    return $cache[$id];
}

function apoiadoresApi($idCampanha) {
    static $cache = [];
    $id = (int) $idCampanha;
    if (!array_key_exists($id, $cache)) {
        $cache[$id] = (new DoacaoDAO())->contarApoiadoresPorCampanha($id);
    }
    return $cache[$id];
}

function metodoApi($id) {
    static $cache = [];
    $id = (int) $id;
    if ($id <= 0) {
        return null;
    }
    if (!array_key_exists($id, $cache)) {
        $metodo = (new MetodoPagamentoDAO())->buscarPorId($id);
        $cache[$id] = $metodo === null ? null : metodoPagamentoApi($metodo);
    }
    return $cache[$id];
}

function pagamentoApi(Pagamento $pagamento) {
    return [
        "id" => (int) $pagamento->getIdPagamento(),
        "idDoacao" => (int) $pagamento->getIdDoacao(),
        "provedor" => $pagamento->getProvedor(),
        "estado" => $pagamento->getEstado(),
        "metodo" => $pagamento->getMetodo(),
        "metodoNome" => pagamentoNomeMetodo($pagamento->getMetodo()),
        "telefone" => $pagamento->getTelefone(),
        "telefoneFormatado" => $pagamento->getTelefone() === null ? null : pagamentoFormatarTelefone($pagamento->getTelefone()),
        "url" => $pagamento->getPaymentUrl(),
        "codigoFalha" => $pagamento->getCodigoFalha(),
        "mensagemFalha" => $pagamento->getMensagemFalha(),
        "criadoEm" => $pagamento->getCriadoEm(),
        "actualizadoEm" => $pagamento->getActualizadoEm(),
        "pagoEm" => $pagamento->getPagoEm(),
        "simulado" => $pagamento->getProvedor() === "simulado",
    ];
}

function fotoUrlApi($idCampanha) {
    $pasta = dirname(__DIR__) . "/uploads/campanhas";
    foreach (["jpg", "png", "webp"] as $ext) {
        $ficheiro = $pasta . "/" . (int) $idCampanha . "." . $ext;
        if (is_file($ficheiro)) {
            return "backend/uploads/campanhas/" . (int) $idCampanha . "." . $ext . "?v=" . filemtime($ficheiro);
        }
    }
    return null;
}

function pctApi($arrecadado, $meta) {
    if ((float) $meta <= 0) {
        return 0;
    }
    return (int) min(100, round(((float) $arrecadado / (float) $meta) * 100));
}

function prazoApi($dataLimite, $estado) {
    if ($estado === "suspensa") {
        return "Campanha suspensa";
    }
    if ($estado === "encerrada") {
        return "Campanha encerrada";
    }
    if (!$dataLimite) {
        return "—";
    }
    $fim = strtotime(substr((string) $dataLimite, 0, 10) . " 23:59:59");
    $dias = (int) ceil(($fim - time()) / 86400);
    if ($dias < 0) {
        return "Prazo terminado";
    }
    if ($dias === 0) {
        return "Último dia";
    }
    if ($dias === 1) {
        return "Termina amanhã";
    }
    return "Termina em " . $dias . " dias";
}

function resumoApi($texto, $limite = 160) {
    $texto = trim(preg_replace('/\s+/', ' ', (string) $texto));
    if (mb_strlen($texto) <= $limite) {
        return $texto;
    }
    return rtrim(mb_substr($texto, 0, $limite - 1)) . "…";
}

function aceitaDoacoesApi(Campanha $campanha) {
    return $campanha->getEstado() === "aprovada"
        && substr((string) $campanha->getDataLimite(), 0, 10) >= date("Y-m-d");
}

function utilizadorApiArray(Utilizador $utilizador) {
    if ($utilizador instanceof Administrador) {
        $tipo = "administrador";
        $idPapel = $utilizador->getIdAdministrador();
    } elseif ($utilizador instanceof Criador) {
        $tipo = "criador";
        $idPapel = $utilizador->getIdCriador();
    } else {
        $tipo = "apoiador";
        $idPapel = $utilizador->getIdApoiador();
    }

    return [
        "id" => (int) $utilizador->getIdUtilizador(),
        "idPapel" => (int) $idPapel,
        "nome" => $utilizador->getNome(),
        "email" => $utilizador->getEmail(),
        "tipo" => $tipo,
        "iniciais" => iniciaisApi($utilizador->getNome()),
        "estado" => $utilizador->getEstado(),
        "dataRegisto" => $utilizador->getDataRegisto(),
    ];
}

function campanhaApi(Campanha $campanha, array $opcoes = []) {
    $id = (int) $campanha->getIdCampanha();
    $idCategoria = (new CampanhaDAO())->idCategoria($id);
    $categoria = $idCategoria === null ? null : categoriaApi($idCategoria);
    $criador = criadorApi($campanha->getIdCriador());

    $percentagem = pctApi($campanha->getValorArrecadado(), $campanha->getMetaFinanceira());
    $falta = max(0, (float) $campanha->getMetaFinanceira() - (float) $campanha->getValorArrecadado());

    $dados = [
        "id" => $id,
        "idCriador" => (int) $campanha->getIdCriador(),
        "titulo" => $campanha->getTitulo(),
        "descricao" => $campanha->getDescricao(),
        "resumo" => resumoApi($campanha->getDescricao(), 160),
        "metaFinanceira" => (float) $campanha->getMetaFinanceira(),
        "valorArrecadado" => (float) $campanha->getValorArrecadado(),
        "percentagem" => $percentagem,
        "falta" => $falta,
        "metaAtingida" => (float) $campanha->getValorArrecadado() >= (float) $campanha->getMetaFinanceira(),
        "dataInicio" => $campanha->getDataInicio(),
        "dataLimite" => $campanha->getDataLimite(),
        "estado" => $campanha->getEstado(),
        "provincia" => $campanha->getProvincia(),
        "categoria" => $categoria,
        "criador" => $criador === null ? null : array_merge([
            "id" => (int) $criador->getIdUtilizador(),
            "nome" => $criador->getNome(),
            "iniciais" => iniciaisApi($criador->getNome()),
        ], !empty($opcoes["comEmailCriador"]) ? ["email" => $criador->getEmail()] : []),
        "apoiadores" => apoiadoresApi($id),
        "foto" => fotoUrlApi($id),
        "thumb" => (($id - 1) % 8) + 1,
        "prazo" => prazoApi($campanha->getDataLimite(), $campanha->getEstado()),
        "aceitaDoacoes" => aceitaDoacoesApi($campanha),
    ];

    if (!empty($opcoes["comHistorico"])) {
        $dados["historico"] = array_map("validacaoApi", (new ValidacaoService())->listarPorCampanha($id));
    }

    return $dados;
}

/* Checklist preenchida automaticamente a partir dos dados da campanha.
   O administrador apenas confirma se as informações e o conteúdo estão de acordo. */
function checklistCampanhaApi(Campanha $campanha, array $anexos = []) {
    $id = (int) $campanha->getIdCampanha();
    $titulo = trim((string) $campanha->getTitulo());
    $descricao = trim((string) $campanha->getDescricao());
    $idCategoria = (new CampanhaDAO())->idCategoria($id);
    $categoria = $idCategoria === null ? null : (new CategoriaDAO())->buscarPorId($idCategoria);
    $nomeCategoria = $categoria === null ? "" : $categoria->getNome();
    $provincia = trim((string) $campanha->getProvincia());
    $provinciaValida = $provincia !== "" && in_array($provincia, provinciasApi(), true);
    $meta = (float) $campanha->getMetaFinanceira();
    $inicio = strtotime((string) $campanha->getDataInicio());
    $limite = strtotime((string) $campanha->getDataLimite());
    $totalDocs = count($anexos);

    $itensTituloOk = $titulo !== "" && mb_strlen($titulo) >= 5 && textoSignificativo($titulo, 1);
    $itensDescricaoOk = $descricao !== "" && mb_strlen($descricao) >= 30 && textoSignificativo($descricao, 5);
    $conteudoCoerente = $itensTituloOk && $itensDescricaoOk && $idCategoria !== null
        && categoriaCorrespondeConteudo($nomeCategoria, $titulo, $descricao);
    $item1Ok = $itensTituloOk && $itensDescricaoOk && $idCategoria !== null
        && $provinciaValida && $conteudoCoerente;

    $item2Ok = $meta > 0;
    $item3Ok = $inicio !== false && $limite !== false
        && $limite > $inicio && $limite > strtotime(date("Y-m-d"));
    $item4Ok = $totalDocs > 0;

    $tituloDuplicado = tituloCampanhaDuplicado($titulo, $id);
    $conteudoSuspeito = conteudoSuspeito($titulo . ' ' . $descricao);
    $item5Ok = $titulo !== "" && $descricao !== "" && !$tituloDuplicado && !$conteudoSuspeito;

    $itens = [
        1 => [
            "item" => "Título, descrição, categoria e província preenchidos e coerentes",
            "ok" => $item1Ok,
            "detalhe" => $item1Ok
                ? "Título, descrição, categoria e província coerentes."
                : (!$itensTituloOk
                    ? "Título demasiado curto ou sem conteúdo válido."
                    : (!$itensDescricaoOk
                        ? "Descrição demasiado curta ou sem conteúdo válido."
                        : ($idCategoria === null
                            ? "Categoria não associada à campanha."
                            : (!$provinciaValida
                                ? "Escolha a província onde o projecto será realizado."
                                : "O título, a descrição e a categoria parecem não estar de acordo.")))),
        ],
        2 => [
            "item" => "Meta financeira definida",
            "ok" => $item2Ok,
            "detalhe" => $item2Ok
                ? "Meta definida: " . number_format($meta, 2, ",", ".") . " MT."
                : "Meta financeira inválida ou em falta.",
        ],
        3 => [
            "item" => "Data limite definida",
            "ok" => $item3Ok,
            "detalhe" => $item3Ok
                ? "Data limite definida para " . date("d/m/Y", $limite) . "."
                : "Data limite inválida ou já ultrapassada.",
        ],
        4 => [
            "item" => "Documento de suporte anexado",
            "ok" => $item4Ok,
            "detalhe" => $item4Ok
                ? $totalDocs . (($totalDocs === 1 ? " documento anexado." : " documentos anexados."))
                : "Sem documentos anexados.",
        ],
        5 => [
            "item" => "Sem título duplicado nem elementos suspeitos detectados",
            "ok" => $item5Ok,
            "detalhe" => $item5Ok
                ? "Sem títulos duplicados nem conteúdo suspeito detectado."
                : ($tituloDuplicado
                    ? "Existe outra campanha com o mesmo título."
                    : ($conteudoSuspeito
                        ? "Conteúdo com elementos potencialmente proibidos."
                        : "Conteúdo insuficiente para confirmação automática.")),
        ],
    ];

    $resultado = [];
    foreach ($itens as $numero => $item) {
        $resultado[] = [
            "numero" => $numero,
            "item" => $item["item"],
            "ok" => (bool) $item["ok"],
            "estado" => $item["ok"] ? "conforme" : "atencao",
            "detalhe" => $item["detalhe"],
        ];
    }
    return $resultado;
}

function anexoApi(Anexo $anexo) {
    return [
        "id" => (int) $anexo->getIdAnexo(),
        "idCampanha" => (int) $anexo->getIdCampanha(),
        "idPrestacaoContas" => $anexo->getIdPrestacaoContas() === null ? null : (int) $anexo->getIdPrestacaoContas(),
        "tipo" => $anexo->getTipo(),
        "nomeFicheiro" => $anexo->getNomeFicheiro(),
        "caminho" => "backend/" . ltrim((string) $anexo->getCaminho(), "/"),
        "dataUpload" => $anexo->getDataUpload(),
    ];
}

function doacaoApi(Doacao $doacao, array $opcoes = []) {
    $doador = null;
    $nomeDoador = "Apoiador anónimo";
    if (!$doacao->getAnonima()) {
        $doador = criadorApi($doacao->getIdApoiador());
        if ($doador !== null) {
            $nomeDoador = $doador->getNome();
        }
    }

    return [
        "id" => (int) $doacao->getIdDoacao(),
        "idCampanha" => (int) $doacao->getIdCampanha(),
        "idMetodoPagamento" => (int) $doacao->getIdMetodoPagamento(),
        "valor" => (float) $doacao->getValor(),
        "data" => $doacao->getData(),
        "anonima" => (bool) $doacao->getAnonima(),
        "estado" => $doacao->getEstado(),
        "doador" => [
            "nome" => $nomeDoador,
            "iniciais" => $doacao->getAnonima() ? "?" : iniciaisApi($nomeDoador),
            "anonima" => (bool) $doacao->getAnonima(),
        ],
        "metodo" => metodoApi($doacao->getIdMetodoPagamento()),
    ];
}

function prestacaoApi(PrestacaoContas $prestacao, $comAnexos = true) {
    $dados = [
        "id" => (int) $prestacao->getIdPrestacaoContas(),
        "idCampanha" => (int) $prestacao->getIdCampanha(),
        "descricao" => $prestacao->getDescricao(),
        "valorUtilizado" => (float) $prestacao->getValorUtilizado(),
        "data" => $prestacao->getData(),
        "anexos" => [],
    ];

    if ($comAnexos) {
        $anexos = (new AnexoDAO())->porPrestacao((int) $prestacao->getIdPrestacaoContas());
        $dados["anexos"] = array_map("anexoApi", $anexos);
    }

    return $dados;
}

function validacaoApi(Validacao $validacao) {
    $administrador = criadorApi($validacao->getIdAdministrador());
    return [
        "id" => (int) $validacao->getIdValidacao(),
        "idAdministrador" => (int) $validacao->getIdAdministrador(),
        "idCampanha" => (int) $validacao->getIdCampanha(),
        "data" => $validacao->getData(),
        "decisao" => $validacao->getDecisao(),
        "motivoRejeicao" => $validacao->getMotivoRejeicao(),
        "administrador" => $administrador === null ? null : $administrador->getNome(),
    ];
}

function notificacaoApi(Notificacao $notificacao) {
    return [
        "id" => (int) $notificacao->getIdNotificacao(),
        "idUtilizador" => (int) $notificacao->getIdUtilizador(),
        "tipo" => $notificacao->getTipo(),
        "mensagem" => $notificacao->getMensagem(),
        "data" => $notificacao->getData(),
        "lida" => (bool) $notificacao->getLida(),
    ];
}
