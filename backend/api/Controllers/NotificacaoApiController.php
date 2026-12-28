<?php
class NotificacaoApiController {
    public function listar($dados) {
        exigirLoginApi();
        $u = utilizadorApi();
        $service = new NotificacaoService();
        $todas = $service->listarPorUtilizador((int) $u["id"]);
        $limite = inteiro($dados, "limite", 20);
        if ($limite <= 0 || $limite > 100) {
            $limite = 20;
        }

        return [
            "notificacoes" => array_map("notificacaoApi", array_slice($todas, 0, $limite)),
            "naoLidas" => $service->contarNaoLidas((int) $u["id"]),
        ];
    }

    public function marcarLida($dados) {
        exigirLoginApi();
        $u = utilizadorApi();
        $id = inteiro($dados, "id", 0);
        if ($id <= 0) {
            falha("Notificação inválida.", 422);
        }
        (new NotificacaoService())->marcarComoLida($id, (int) $u["id"]);
        return ["id" => $id];
    }

    public function marcarTodas() {
        exigirLoginApi();
        $u = utilizadorApi();
        (new NotificacaoService())->marcarTodasComoLidas((int) $u["id"]);
        return null;
    }
}
