<?php
/* Composição e envio do recibo de doação por e-mail (transporte configurado). */

function reciboEmailEsc($valor) {
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
}

function reciboEmailData($valor) {
    $valor = trim((string) $valor);
    if ($valor === "") {
        return "—";
    }
    $ts = strtotime($valor);
    return $ts === false ? $valor : date("d/m/Y", $ts) . " às " . date("H:i", $ts);
}

/* Prepara assunto, corpo texto e corpo HTML a partir do recibo devolvido pela API. */
function reciboEmailMontar(array $recibo) {
    $id = (int) ($recibo["id"] ?? 0);
    $data = (string) ($recibo["data"] ?? "");
    $ano = preg_match('/^(\d{4})/', $data, $m) ? $m[1] : date("Y");
    $codigo = "REC-" . $ano . "-" . str_pad((string) $id, 6, "0", STR_PAD_LEFT);

    $doador = trim((string) ($recibo["doadorNome"] ?? ""));
    if ($doador === "") {
        $doador = "Apoiador";
    }
    $anonima = !empty($recibo["anonima"]);

    $metodo = trim((string) ($recibo["metodoNome"] ?? ""));
    if ($metodo === "" && is_array($recibo["metodo"] ?? null)) {
        $metodo = trim((string) ($recibo["metodo"]["nome"] ?? ""));
    }
    if ($metodo === "") {
        $metodo = "—";
    }

    $campanha = $recibo["campanha"] ?? null;
    $campanhaTitulo = is_array($campanha) ? trim((string) ($campanha["titulo"] ?? "")) : "";
    if ($campanhaTitulo === "") {
        $campanhaTitulo = "Campanha #" . (int) ($recibo["idCampanha"] ?? 0);
    }

    $estado = (string) ($recibo["estado"] ?? "confirmada");
    $estados = [
        "confirmada" => "Confirmada",
        "pendente" => "Pendente",
        "falhada" => "Falhada",
    ];
    $estadoNome = $estados[$estado] ?? ucfirst($estado);
    $valor = number_format((float) ($recibo["valor"] ?? 0), 2, ",", " ") . " MT";
    $dataTexto = reciboEmailData($data);

    $pagamento = is_array($recibo["pagamento"] ?? null) ? $recibo["pagamento"] : [];
    $telefone = trim((string) ($pagamento["telefoneFormatado"] ?? ""));
    $pagoEm = trim((string) ($pagamento["pagoEm"] ?? ""));
    $mensagemFalha = trim((string) ($pagamento["mensagemFalha"] ?? ""));

    $link = rtrim(urlBaseRecuperacao(), "/") . "/frontend/recibo.html?id=" . $id;

    $aviso = null;
    if ($estado === "falhada") {
        $aviso = [
            "titulo" => "Pagamento não concluído",
            "texto" => $mensagemFalha !== "" ? $mensagemFalha : "O pagamento não foi confirmado e o valor não foi contabilizado.",
        ];
    } elseif ($estado === "pendente") {
        $aviso = [
            "titulo" => "Pagamento em confirmação",
            "texto" => "O pagamento ainda está a ser confirmado no telemóvel. Este recibo será actualizado quando o pagamento for concluído.",
        ];
    }

    $assunto = "Apoia — Recibo de doação " . $codigo;

    $linhas = [];
    $linhas[] = ["Doador", $doador . ($anonima ? " (doação anónima)" : "")];
    $linhas[] = ["Método de pagamento", $metodo];
    $linhas[] = ["Campanha", $campanhaTitulo];
    $linhas[] = ["Data da doação", $dataTexto];
    if ($telefone !== "") {
        $linhas[] = ["Telefone", $telefone];
    }
    if ($pagoEm !== "") {
        $linhas[] = ["Pagamento confirmado em", reciboEmailData($pagoEm)];
    }
    $linhas[] = ["Estado", $estadoNome];

    $texto = "Apoia — Recibo de doação\n\n";
    $texto .= "Código: " . $codigo . "\n\n";
    foreach ($linhas as $linha) {
        $texto .= $linha[0] . ": " . $linha[1] . "\n";
    }
    $texto .= "Valor: " . $valor . "\n";
    if ($aviso !== null) {
        $texto .= "\n" . $aviso["titulo"] . ": " . $aviso["texto"] . "\n";
    }
    $texto .= "\nConsulte o recibo na plataforma:\n" . $link . "\n\n";
    $texto .= "Comprovativo interno gerado electronicamente pela plataforma Apoia. "
        . "Não constitui comprovativo fiscal de pagamento.\n";

    $linhasHtml = "";
    foreach ($linhas as $linha) {
        $linhasHtml .= '<tr>'
            . '<td style="padding:8px 0;color:#64748b;font-size:13px;vertical-align:top;width:45%;">' . reciboEmailEsc($linha[0]) . '</td>'
            . '<td style="padding:8px 0;color:#0f172a;font-size:14px;font-weight:600;text-align:right;vertical-align:top;">' . reciboEmailEsc($linha[1]) . '</td>'
            . '</tr>';
    }

    $avisoHtml = "";
    if ($aviso !== null) {
        $fundo = $estado === "falhada" ? "#fee2e2" : "#fef3c7";
        $cor = $estado === "falhada" ? "#991b1b" : "#92400e";
        $avisoHtml = '<div style="margin:18px 0 0;padding:12px 14px;border-radius:10px;background:' . $fundo . ';color:' . $cor . ';font-size:13px;line-height:1.5;">'
            . '<strong style="display:block;margin-bottom:3px;">' . reciboEmailEsc($aviso["titulo"]) . '</strong>'
            . reciboEmailEsc($aviso["texto"]) . '</div>';
    }

    $html = '<!doctype html><html lang="pt"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>' . reciboEmailEsc($assunto) . '</title></head>'
        . '<body style="margin:0;padding:24px 12px;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;"><tr><td align="center">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;border-collapse:collapse;background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #e2e8f0;">'
        . '<tr><td style="padding:24px 28px;background:#f0fdfa;border-bottom:1px solid #e2e8f0;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;"><tr>'
        . '<td style="vertical-align:top;"><div style="font-size:16px;font-weight:800;color:#0f766e;letter-spacing:.04em;">APOIA</div>'
        . '<div style="margin-top:3px;font-size:12px;color:#64748b;">Plataforma de Financiamento Colectivo</div></td>'
        . '<td align="right" style="vertical-align:top;"><div style="font-size:11px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:#0f766e;">Recibo de doação</div>'
        . '<div style="margin-top:4px;font-size:13px;color:#64748b;font-family:Consolas,Menlo,monospace;">' . reciboEmailEsc($codigo) . '</div></td>'
        . '</tr></table></td></tr>'
        . '<tr><td style="padding:24px 28px;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">' . $linhasHtml . '</table>'
        . '<div style="margin-top:20px;padding:18px 20px;border-radius:12px;background:#f0fdfa;border:1px solid #ccfbf1;">'
        . '<div style="font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#64748b;">Valor da contribuição</div>'
        . '<div style="margin-top:6px;font-size:28px;font-weight:800;color:#0b5f59;">' . reciboEmailEsc($valor) . '</div>'
        . '<div style="margin-top:6px;font-size:13px;color:#334155;">Estado: <strong>' . reciboEmailEsc($estadoNome) . '</strong></div>'
        . '</div>'
        . $avisoHtml
        . '<div style="margin-top:24px;text-align:center;">'
        . '<a href="' . reciboEmailEsc($link) . '" style="display:inline-block;padding:12px 22px;border-radius:9px;background:#0f766e;color:#ffffff;font-size:14px;font-weight:700;text-decoration:none;">Ver recibo na plataforma</a>'
        . '</div>'
        . '<p style="margin:22px 0 0;padding-top:16px;border-top:1px dashed #e2e8f0;font-size:12px;line-height:1.55;color:#64748b;">'
        . 'Documento gerado electronicamente pela plataforma Apoia para fins de comprovativo interno. Não constitui comprovativo fiscal de pagamento.'
        . '</p>'
        . '</td></tr></table>'
        . '</td></tr></table></body></html>';

    return [
        "assunto" => $assunto,
        "texto" => $texto,
        "html" => $html,
    ];
}

/* Envia o recibo para o endereço indicado. Devolve o resultado de enviarEmail(). */
function enviarEmailRecibo(array $recibo, $para) {
    $partes = reciboEmailMontar($recibo);
    $resultado = enviarEmail($para, $partes["assunto"], $partes["texto"], $partes["html"]);
    if (empty($resultado["enviado"])) {
        error_log("Recibo #" . (int) ($recibo["id"] ?? 0) . ": falha no envio Resend — "
            . ($resultado["erro"] ?? "erro desconhecido"));
    }
    return $resultado;
}
