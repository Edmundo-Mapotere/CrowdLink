<?php
class AnexoApiController {
    public function listar($dados) {
        $idCampanha = inteiro($dados, "idCampanha", 0);
        $campanha = $idCampanha > 0 ? (new CampanhaService())->buscarPorId($idCampanha) : null;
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
            falha("Sem permissão para consultar os documentos.", 403);
        }

        return array_map("anexoApi", (new AnexoService())->listarPorCampanha($idCampanha));
    }
}
