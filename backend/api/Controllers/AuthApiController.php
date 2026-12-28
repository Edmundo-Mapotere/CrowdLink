<?php
class AuthApiController {
    public function me() {
        $u = utilizadorApi();
        if ($u !== null) {
            $conta = (new UtilizadorService())->buscarPorId((int) $u["id"]);
            if ($conta === null) {
                limparSessaoApi();
                $u = null;
            } else {
                $_SESSION["utilizador"] = dadosSessaoApi($conta);
                $u = $_SESSION["utilizador"];
            }
        }
        return ["utilizador" => $u, "csrf" => csrfApi()];
    }

    public function entrar($dados) {
        $email = trim((string) valor($dados, "email", ""));
        $password = (string) valor($dados, "password", "");

        if ($email === "" || $password === "") {
            falha("Indique o e-mail e a password.", 422, [
                "email" => $email === "" ? "O e-mail é obrigatório." : null,
                "password" => $password === "" ? "A password é obrigatória." : null,
            ]);
        }

        try {
            $conta = (new UtilizadorService())->login($email, $password);
        } catch (Exception $ex) {
            falha($ex->getMessage(), 401);
        }

        iniciarSessaoApi($conta);
        return ["utilizador" => utilizadorApi(), "csrf" => csrfApi()];
    }

    public function registo($dados) {
        $nome = exigirTexto($dados, "nome", "Nome", 100);
        $email = exigirEmail($dados, "email");
        $password = (string) valor($dados, "password", "");
        $tipo = (string) valor($dados, "tipo", "");
        $termos = booleano($dados, "termos", false);

        if (!$termos) {
            falha("Tem de aceitar os termos de utilização.", 422, ["termos" => "Aceite os termos para continuar."]);
        }
        if (!in_array($tipo, ["criador", "apoiador"], true)) {
            falha("Escolha o tipo de conta.", 422, ["tipo" => "Escolha criador ou apoiador."]);
        }
        if (strlen($password) < 6) {
            falha("A password deve ter pelo menos 6 caracteres.", 422, ["password" => "Mínimo de 6 caracteres."]);
        }

        try {
            $resultado = (new UtilizadorService())->registar($nome, $email, $password, $tipo);
            if ($resultado === false) {
                falha("Não foi possível criar a conta. Verifique os dados.", 422);
            }
            $conta = (new UtilizadorService())->login($email, $password);
        } catch (Exception $ex) {
            falha($ex->getMessage(), 422);
        }

        iniciarSessaoApi($conta);
        return ["utilizador" => utilizadorApi(), "csrf" => csrfApi()];
    }

    public function recuperarPassword($dados) {
        exigirPostApi();
        $email = exigirEmail($dados, "email");

        try {
            $resultado = (new UtilizadorService())->solicitarRecuperacaoPassword($email, urlBaseRecuperacao());
        } catch (Throwable $ex) {
            error_log("Recuperação de password: " . $ex->getMessage());
            $resultado = ["link" => null, "enviado" => false, "expiraEmMinutos" => null];
        }

        return [
            "mensagem" => "Se existir uma conta activa com este e-mail, foi gerado um link para redefinir a password. Verifique a caixa de entrada.",
            "linkRecuperacao" => $resultado["link"],
            "expiraEmMinutos" => $resultado["expiraEmMinutos"],
        ];
    }

    public function validarToken($dados) {
        $token = (string) valor($dados, "token", "");
        return ["valido" => (new UtilizadorService())->validarTokenRecuperacao($token)];
    }

    public function redefinirPassword($dados) {
        exigirPostApi();
        $token = trim((string) valor($dados, "token", ""));
        $passwordNova = (string) valor($dados, "passwordNova", "");
        $passwordConfirma = (string) valor($dados, "passwordConfirma", "");
        $service = new UtilizadorService();

        if (!$service->validarTokenRecuperacao($token)) {
            falha("O link de recuperação é inválido ou expirou. Peça um novo link.", 422, [
                "token" => "Link inválido ou expirado.",
            ]);
        }
        if (strlen($passwordNova) < 6) {
            falha("A nova password deve ter pelo menos 6 caracteres.", 422, [
                "passwordNova" => "Mínimo de 6 caracteres.",
            ]);
        }
        if ($passwordNova !== $passwordConfirma) {
            falha("A nova password e a confirmação não coincidem.", 422, [
                "passwordConfirma" => "Não coincide.",
            ]);
        }

        if (!$service->redefinirPasswordComToken($token, $passwordNova)) {
            falha("O link de recuperação é inválido ou expirou. Peça um novo link.", 422, [
                "token" => "Link inválido ou expirado.",
            ]);
        }

        limparSessaoApi();
        return ["mensagem" => "Password redefinida com sucesso."];
    }

    public function sair() {
        limparSessaoApi();
        return null;
    }
}
