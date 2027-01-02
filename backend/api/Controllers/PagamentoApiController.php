<?php
class PagamentoApiController {
    public function webhook() {
        $chave = trim((string) configPagamentos("chaveApi", ""));
        if ($chave === "") {
            error_log("Webhook ePay recebido sem chave configurada.");
            falha("Webhook não configurado.", 503);
        }

        $corpo = file_get_contents("php://input");
        if (!is_string($corpo) || trim($corpo) === "") {
            falha("Corpo do webhook vazio.", 400);
        }

        $assinatura = (string) ($_SERVER["HTTP_X_EDUCAVELPAY_SIGNATURE"] ?? "");
        $esperada = hash_hmac("sha256", $corpo, $chave);
        if ($assinatura === "" || !hash_equals($esperada, strtolower(trim($assinatura)))) {
            error_log("Webhook ePay: assinatura inválida.");
            falha("Assinatura inválida.", 401);
        }

        $dados = json_decode($corpo, true);
        if (!is_array($dados)) {
            falha("Corpo do webhook inválido.", 400);
        }

        $processado = (new PagamentoService())->processarWebhook($dados);
        return [
            "recebido" => true,
            "processado" => (bool) $processado,
        ];
    }
}
