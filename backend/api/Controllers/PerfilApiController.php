<?php
class PerfilApiController {
    private function funcionalidadesApi(array $funcionalidades) {
        return array_map(function ($f) {
            return [
                "id" => (int) $f->getIdFuncionalidade(),
                "nome" => $f->getNome(),
                "descricao" => $f->getDescricao(),
            ];
        }, $funcionalidades);
    }

    public function listar() {
        exigirTipoApi(["administrador"]);
        $service = new PerfilService();

        $perfis = [];
        foreach ($service->listar() as $item) {
            $perfil = $item["perfil"];
            $perfis[] = [
                "id" => (int) $perfil->getIdPerfil(),
                "nome" => $perfil->getNome(),
                "descricao" => $perfil->getDescricao(),
                "funcionalidades" => $this->funcionalidadesApi($item["funcionalidades"]),
            ];
        }

        return [
            "perfis" => $perfis,
            "funcionalidades" => $this->funcionalidadesApi($service->listarFuncionalidades()),
        ];
    }

    public function criar($dados) {
        exigirTipoApi(["administrador"]);

        $nome = exigirTexto($dados, "nome", "Nome do perfil", 80);
        $descricao = trim((string) valor($dados, "descricao", ""));
        if (mb_strlen($descricao) > 255) {
            falha("A descrição não pode exceder 255 caracteres.", 422, ["descricao" => "Máximo de 255 caracteres."]);
        }
        $funcionalidades = valor($dados, "funcionalidades", []);
        if (!is_array($funcionalidades)) {
            $funcionalidades = [];
        }

        try {
            (new PerfilService())->criar($nome, $descricao, $funcionalidades);
        } catch (Exception $ex) {
            falha($ex->getMessage(), 422, ["nome" => $ex->getMessage()]);
        }
        PerfilService::limparCache();

        return $this->listar();
    }

    public function adicionarFuncionalidade($dados) {
        exigirTipoApi(["administrador"]);

        $idPerfil = inteiro($dados, "idPerfil", 0);
        if ($idPerfil <= 0) {
            falha("Perfil inválido.", 422, ["idPerfil" => "Perfil inválido."]);
        }

        $idFuncionalidade = inteiro($dados, "idFuncionalidade", 0);
        $nomeNova = trim((string) valor($dados, "nomeFuncionalidade", ""));
        $descricaoNova = trim((string) valor($dados, "descricaoFuncionalidade", ""));

        if ($nomeNova === "" && $idFuncionalidade <= 0) {
            falha(
                "Escolha uma funcionalidade existente ou indique o nome de uma nova.",
                422,
                ["idFuncionalidade" => "Escolha uma existente ou crie uma nova."]
            );
        }
        if (mb_strlen($nomeNova) > 100) {
            falha("O nome da funcionalidade não pode exceder 100 caracteres.", 422, ["nomeFuncionalidade" => "Máximo de 100 caracteres."]);
        }
        if (mb_strlen($descricaoNova) > 255) {
            falha("A descrição não pode exceder 255 caracteres.", 422, ["descricaoFuncionalidade" => "Máximo de 255 caracteres."]);
        }

        try {
            (new PerfilService())->adicionarFuncionalidade((int) $idPerfil, (int) $idFuncionalidade, $nomeNova, $descricaoNova);
        } catch (Exception $ex) {
            $campo = $nomeNova !== "" ? "nomeFuncionalidade" : "idFuncionalidade";
            falha($ex->getMessage(), 422, [$campo => $ex->getMessage()]);
        }
        PerfilService::limparCache();

        return $this->listar();
    }

    public function removerFuncionalidade($dados) {
        exigirTipoApi(["administrador"]);

        $idPerfil = inteiro($dados, "idPerfil", 0);
        $idFuncionalidade = inteiro($dados, "idFuncionalidade", 0);
        if ($idPerfil <= 0) {
            falha("Perfil inválido.", 422, ["idPerfil" => "Perfil inválido."]);
        }
        if ($idFuncionalidade <= 0) {
            falha("Funcionalidade inválida.", 422, ["idFuncionalidade" => "Funcionalidade inválida."]);
        }

        try {
            (new PerfilService())->removerFuncionalidade((int) $idPerfil, (int) $idFuncionalidade);
        } catch (Exception $ex) {
            falha($ex->getMessage(), 422);
        }
        PerfilService::limparCache();

        return $this->listar();
    }
}
