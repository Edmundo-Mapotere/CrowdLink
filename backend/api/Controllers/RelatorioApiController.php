<?php
class RelatorioApiController {
    private function periodo($dados) {
        $periodo = (string) valor($dados, "periodo", "6m");
        if (!in_array($periodo, ["6m", "ano", "tudo"], true)) {
            $periodo = "6m";
        }

        $desde = null;
        if ($periodo === "6m") {
            $desde = date("Y-m-01", strtotime("-5 months"));
        } elseif ($periodo === "ano") {
            $desde = date("Y-01-01");
        }
        return [$periodo, $desde];
    }

    public function resumo($dados) {
        exigirTipoApi(["administrador"]);
        exigirFuncionalidadeApi(PerfilService::FUNC_RELATORIOS);
        list($periodo, $desde) = $this->periodo($dados);

        $campanhasService = new CampanhaService();
        $doacoesService = new DoacaoService();
        $campanhas = $campanhasService->listar();

        $total = $doacoesService->totalGeralDesde($desde);
        $contribuicoes = $doacoesService->contarGeralDesde($desde);
        $media = $contribuicoes > 0 ? $total / $contribuicoes : 0;

        $publicadas = 0;
        $comMeta = 0;
        foreach ($campanhas as $campanha) {
            if (in_array($campanha->getEstado(), ["aprovada", "encerrada"], true)) {
                $publicadas++;
                if ($campanha->getValorArrecadado() >= $campanha->getMetaFinanceira() && $campanha->getMetaFinanceira() > 0) {
                    $comMeta++;
                }
            }
        }
        $taxaConclusao = $publicadas > 0 ? (int) round(($comMeta / $publicadas) * 100) : 0;

        $mensal = array_reverse($doacoesService->porMesDesde($desde, 12));

        $porCategoria = $campanhasService->totalPorCategoria();
        $totalCategorias = 0;
        foreach ($porCategoria as $linha) {
            $totalCategorias += (float) $linha["total"];
        }

        $topCategorias = [];
        $outras = 0;
        foreach ($porCategoria as $linha) {
            if ((float) $linha["total"] <= 0) {
                continue;
            }
            if (count($topCategorias) < 3) {
                $topCategorias[] = [
                    "nome" => $linha["nome"],
                    "total" => (float) $linha["total"],
                    "percentagem" => $totalCategorias > 0 ? round(((float) $linha["total"] / $totalCategorias) * 100, 1) : 0,
                ];
            } else {
                $outras += (float) $linha["total"];
            }
        }
        if ($outras > 0) {
            $topCategorias[] = [
                "nome" => "Outras",
                "total" => $outras,
                "percentagem" => $totalCategorias > 0 ? round(($outras / $totalCategorias) * 100, 1) : 0,
            ];
        }

        $topCampanhas = array_values(array_filter($campanhas, function ($c) {
            return $c->getValorArrecadado() > 0;
        }));
        usort($topCampanhas, function ($a, $b) {
            return $b->getValorArrecadado() <=> $a->getValorArrecadado();
        });
        $topCampanhas = array_map("campanhaApi", array_slice($topCampanhas, 0, 5));

        return [
            "periodo" => $periodo,
            "estatisticas" => [
                "total" => $total,
                "contribuicoes" => $contribuicoes,
                "taxaConclusao" => $taxaConclusao,
                "comMeta" => $comMeta,
                "publicadas" => $publicadas,
                "media" => $media,
            ],
            "mensal" => array_map(function ($mes) {
                return ["mes" => $mes["mes"], "valor" => (float) $mes["valor"]];
            }, $mensal),
            "categorias" => $topCategorias,
            "topCampanhas" => $topCampanhas,
        ];
    }

    private function celulaCsv($valor) {
        $texto = (string) $valor;
        if ($texto !== "" && in_array($texto[0], ["=", "+", "-", "@", "\t", "\r"], true)) {
            return "'" . $texto;
        }
        return $texto;
    }

    public function csv($dados) {
        exigirTipoApi(["administrador"]);
        exigirFuncionalidadeApi(PerfilService::FUNC_RELATORIOS);
        list($periodo, $desde) = $this->periodo($dados);

        $campanhasService = new CampanhaService();
        $doacoesService = new DoacaoService();
        $campanhas = $campanhasService->listar();

        header("Content-Type: text/csv; charset=UTF-8");
        header("Content-Disposition: attachment; filename=apoia-relatorio-" . date("Y-m-d") . ".csv");
        header("Cache-Control: no-store");

        $saida = fopen("php://output", "w");
        fwrite($saida, "\xEF\xBB\xBF");
        fputcsv($saida, ["Campanha", "Categoria", "Criador", "Meta (MT)", "Arrecadado (MT)", "Estado", "Apoiadores"], ";");

        $nomesEstado = [
            "aprovada" => "Aprovada",
            "pendente" => "Pendente",
            "rejeitada" => "Rejeitada",
            "encerrada" => "Encerrada",
            "suspensa" => "Suspensa",
        ];

        foreach ($campanhas as $campanha) {
            $idCat = $campanhasService->idCategoria($campanha->getIdCampanha());
            $categoria = $idCat === null ? null : categoriaApi($idCat);
            $criador = criadorApi($campanha->getIdCriador());
            fputcsv($saida, array_map([$this, "celulaCsv"], [
                $campanha->getTitulo(),
                $categoria === null ? "" : $categoria["nome"],
                $criador === null ? "" : $criador->getNome(),
                number_format($campanha->getMetaFinanceira(), 2, ",", ""),
                number_format($campanha->getValorArrecadado(), 2, ",", ""),
                $nomesEstado[$campanha->getEstado()] ?? ucfirst($campanha->getEstado()),
                $doacoesService->contarApoiadoresPorCampanha($campanha->getIdCampanha()),
            ]), ";");
        }
        fclose($saida);
        exit;
    }
}
